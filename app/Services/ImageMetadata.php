<?php
namespace App\Services;

use Throwable;



/**
 * Membuang metadata (EXIF berisi GPS/perangkat, XMP, IPTC, komentar, teks PNG) dari gambar unggahan
 * tanpa encode ulang piksel, jadi kualitas dan ukuran gambar tidak berubah dan tidak butuh GD.
 * Orientasi EXIF dipertahankan dalam EXIF minimal agar foto ponsel tidak tampil terputar.
 * Profil warna (ICC/APP2, iCCP, ICCP) dan data Adobe (APP14) tetap disimpan.
 * Bila hasil tidak lolos verifikasi, berkas asli dibiarkan apa adanya.
 */
class ImageMetadata {
    /** @return bool TRUE bila berkas ditulis ulang tanpa metadata. */
    public function strip_file(string $file,string $mime): bool {
        $original=@file_get_contents($file);
        if($original===FALSE||$original==='') return FALSE;
        try { $clean=$this->strip($original,$mime); }
        catch(Throwable $e) { \Illuminate\Support\Facades\Log::error('Image_metadata: '.$e->getMessage()); return FALSE; }
        if($clean===NULL||$clean===$original) return FALSE;
        $before=@getimagesizefromstring($original); $after=@getimagesizefromstring($clean);
        if(!$before||!$after||$before[0]!==$after[0]||$before[1]!==$after[1]||$before['mime']!==$after['mime']) {
            \Illuminate\Support\Facades\Log::error('Image_metadata: verifikasi gagal, berkas asli dipertahankan: '.basename($file));
            return FALSE;
        }
        return @file_put_contents($file,$clean,LOCK_EX)===strlen($clean);
    }

    /** @return string|null isi tanpa metadata, atau NULL bila format tidak dikenali/rusak. */
    public function strip(string $data,string $mime): ?string {
        switch($mime) {
            case 'image/jpeg': return $this->jpeg($data);
            case 'image/png': return $this->png($data);
            case 'image/webp': return $this->webp($data);
        }
        return NULL;
    }

    private function jpeg(string $d): ?string {
        $n=strlen($d);
        if($n<4||substr($d,0,2)!=="\xFF\xD8") return NULL;
        $out="\xFF\xD8"; $p=2;
        while($p<$n) {
            if($d[$p]!=="\xFF") return NULL;
            while($p<$n&&$d[$p]==="\xFF") $p++;
            if($p>=$n) return NULL;
            $m=ord($d[$p]); $p++;
            if($m===0xD9) { $out.="\xFF\xD9"; return $out; }
            if(($m>=0xD0&&$m<=0xD7)||$m===0x01) { $out.="\xFF".chr($m); continue; }
            if($p+2>$n) return NULL;
            $len=unpack('n',substr($d,$p,2))[1];
            if($len<2||$p+$len>$n) return NULL;
            $body=substr($d,$p+2,$len-2);
            if($m===0xDA) { $out.="\xFF\xDA".substr($d,$p); return $out; } // SOS: sisa berkas adalah data gambar
            if($m===0xE1) {
                // Exif diganti EXIF minimal berisi orientasi; XMP dan APP1 lain dibuang.
                if(strncmp($body,"Exif\0\0",6)===0) {
                    $orientation=$this->orientation(substr($body,6));
                    if($orientation>1) { $seg="Exif\0\0".$this->minimal_tiff($orientation); $out.="\xFF\xE1".pack('n',strlen($seg)+2).$seg; }
                }
            }
            elseif($m===0xED||$m===0xFE) { /* APP13 IPTC/Photoshop dan komentar: dibuang */ }
            else $out.="\xFF".chr($m).substr($d,$p,$len);
            $p+=$len;
        }
        return NULL;
    }

    private function png(string $d): ?string {
        $sig="\x89PNG\r\n\x1a\n";
        if(strncmp($d,$sig,8)!==0) return NULL;
        $out=$sig; $p=8; $n=strlen($d);
        while($p+12<=$n) {
            $len=unpack('N',substr($d,$p,4))[1]; $type=substr($d,$p+4,4);
            if($p+12+$len>$n) return NULL;
            $chunk=substr($d,$p,12+$len);
            if($type==='eXIf') {
                $orientation=$this->orientation(substr($d,$p+8,$len));
                if($orientation>1) { $tiff=$this->minimal_tiff($orientation); $out.=pack('N',strlen($tiff)).'eXIf'.$tiff.pack('N',crc32('eXIf'.$tiff)); }
            }
            elseif(!in_array($type,['tEXt','zTXt','iTXt','tIME'],TRUE)) $out.=$chunk;
            $p+=12+$len;
            if($type==='IEND') return $out;
        }
        return NULL;
    }

    private function webp(string $d): ?string {
        $n=strlen($d);
        if($n<12||substr($d,0,4)!=='RIFF'||substr($d,8,4)!=='WEBP') return NULL;
        $chunks=[]; $p=12; $has_exif=FALSE;
        while($p+8<=$n) {
            $type=substr($d,$p,4); $len=unpack('V',substr($d,$p+4,4))[1];
            if($p+8+$len>$n) return NULL;
            $body=substr($d,$p+8,$len);
            $p+=8+$len+($len&1);
            if($type==='XMP ') continue;
            if($type==='EXIF') {
                $orientation=$this->orientation(strncmp($body,"Exif\0\0",6)===0?substr($body,6):$body);
                if($orientation<=1) continue;
                $body=$this->minimal_tiff($orientation); $has_exif=TRUE;
            }
            $chunks[]=[$type,$body];
        }
        $out='';
        foreach($chunks as [$type,$body]) {
            if($type==='VP8X'&&strlen($body)>=1) $body[0]=chr((ord($body[0])&~0x0C)|($has_exif?0x08:0)); // bit XMP dimatikan, EXIF sesuai hasil
            $out.=$type.pack('V',strlen($body)).$body.(strlen($body)&1?"\0":'');
        }
        return 'RIFF'.pack('V',strlen($out)+4).'WEBP'.$out;
    }

    /** Nilai tag Orientation (0x0112) di IFD0 sebuah blok TIFF; 0 bila tidak ada atau rusak. */
    private function orientation(string $t): int {
        if(strlen($t)<8) return 0;
        $order=substr($t,0,2);
        if($order==='II') { $u16='v'; $u32='V'; } elseif($order==='MM') { $u16='n'; $u32='N'; } else return 0;
        $ifd=unpack($u32,substr($t,4,4))[1];
        if($ifd+2>strlen($t)) return 0;
        $count=unpack($u16,substr($t,$ifd,2))[1];
        for($i=0;$i<$count;$i++) {
            $e=$ifd+2+$i*12;
            if($e+12>strlen($t)) return 0;
            if(unpack($u16,substr($t,$e,2))[1]===0x0112&&unpack($u16,substr($t,$e+2,2))[1]===3) {
                $value=unpack($u16,substr($t,$e+8,2))[1];
                return $value>=1&&$value<=8?$value:0;
            }
        }
        return 0;
    }

    /** TIFF big-endian dengan satu entri: Orientation. */
    private function minimal_tiff(int $orientation): string {
        return "MM\x00\x2A".pack('N',8).pack('n',1).pack('nnN',0x0112,3,1).pack('n',$orientation)."\x00\x00".pack('N',0);
    }
}
