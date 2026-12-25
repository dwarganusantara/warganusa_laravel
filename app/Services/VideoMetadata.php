<?php

namespace App\Services;

final class VideoMetadata {
    public const STATUSES = ['draft' => 'Draft', 'published' => 'Tayang', 'inactive' => 'Nonaktif'];
    public static function state($video): array {
        if($video->publication_status==='draft') return ['draft','Draft'];
        if($video->publication_status==='inactive') return ['inactive','Nonaktif'];
        $now=date('Y-m-d H:i:s');
        if($video->published_from&&$video->published_from>$now) return ['scheduled','Terjadwal'];
        if($video->published_until&&$video->published_until<$now) return ['ended','Berakhir'];
        return ['live','Tayang'];
    }

    public static function youtube_id(string $url): ?string {
        $parts=parse_url(trim($url));
        if(!$parts||!in_array(strtolower($parts['scheme']??''),['http','https'],TRUE)) return NULL;
        $host=preg_replace('/^(www\.|m\.)/','',strtolower($parts['host']??''));
        $path=$parts['path']??'';
        $id=NULL;
        if($host==='youtu.be') $id=explode('/',ltrim($path,'/'))[0]??NULL;
        elseif($host==='youtube.com') {
            if($path==='/watch') { parse_str($parts['query']??'',$query); $id=$query['v']??NULL; }
            elseif(preg_match('~^/(shorts|embed|live)/([^/]+)~',$path,$m)) $id=$m[2];
        }
        return is_string($id)&&preg_match('/^[A-Za-z0-9_-]{11}$/',$id)?$id:NULL;
    }

    /** Durasi (detik) dari atom moov/mvhd MP4. NULL bila tidak terbaca: durasi tidak ditampilkan. */
    public static function mp4_duration(string $file): ?int {
        $handle=@fopen($file,'rb');
        if(!$handle) return NULL;
        $size=(int)filesize($file);
        $find=static function(int $start,int $end,string $type) use($handle): ?array {
            $pos=$start;
            while($pos+8<=$end) {
                fseek($handle,$pos);
                $head=fread($handle,8);
                if(strlen($head)<8) return NULL;
                $length=unpack('N',substr($head,0,4))[1];
                $header=8;
                if($length===1) { $ext=fread($handle,8); if(strlen($ext)<8) return NULL; $length=unpack('J',$ext)[1]; $header=16; }
                elseif($length===0) $length=$end-$pos;
                if($length<$header) return NULL;
                if(substr($head,4,4)===$type) return [$pos+$header,min($end,$pos+$length)];
                $pos+=$length;
            }
            return NULL;
        };
        $duration=NULL;
        $moov=$find(0,$size,'moov');
        $mvhd=$moov?$find($moov[0],$moov[1],'mvhd'):NULL;
        if($mvhd && $mvhd[1]-$mvhd[0]>=20) {
            fseek($handle,$mvhd[0]);
            $version=ord(fread($handle,1));
            fread($handle,3);
            if($version===1 && $mvhd[1]-$mvhd[0]<32) { fclose($handle); return NULL; }
            if($version===1) { fread($handle,16); $scale=unpack('N',fread($handle,4))[1]; $length=unpack('J',fread($handle,8))[1]; }
            else { fread($handle,8); $scale=unpack('N',fread($handle,4))[1]; $length=unpack('N',fread($handle,4))[1]; }
            if($scale>0) { $seconds=(int)round($length/$scale); if($seconds>0&&$seconds<65535) $duration=$seconds; }
        }
        fclose($handle);
        return $duration;
    }
}
