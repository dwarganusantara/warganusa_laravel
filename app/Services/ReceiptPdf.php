<?php
namespace App\Services;



/** One-page receipt using PDF's built-in Helvetica fonts; no external renderer required on hosting. */
class ReceiptPdf {
    public function render(array $fields): string {
        $body="0.02 0.30 0.22 rg 0 698 595 144 re f\n";
        $body.=$this->text('Digital Warga Nusantara',48,795,14,'F2','1 1 1');
        $body.=$this->text('Kuitansi Pembayaran',48,743,32,'F2','1 1 1');
        $body.=$this->text('STATUS: LUNAS',48,662,13,'F2','0.02 0.34 0.23');
        $rows=[];
        $lineCount=0;
        foreach($fields as $label=>$value) {
            $line=trim(preg_replace('/\s+/u',' ',(string)$value));
            $line=mb_convert_encoding($line,'Windows-1252','UTF-8');
            $rows[$label]=explode("\n",wordwrap($line,36,"\n",TRUE));
            $lineCount+=count($rows[$label]);
        }
        $rowGap=$lineCount>22?8:21;
        $lineHeight=$lineCount>22?13:17;
        $y=620;
        foreach($rows as $label=>$parts) {
            $body.="0.86 0.91 0.88 RG 48 ".($y+15)." m 547 ".($y+15)." l S\n";
            $body.=$this->text($label,48,$y,12,'F2');
            foreach($parts as $part) {
                $body.=$this->text(mb_convert_encoding($part,'UTF-8','Windows-1252'),164,$y,11);
                $y-=$lineHeight;
            }
            $y-=$rowGap;
        }
        $body.=$this->text('Pembayaran telah diterima dan diverifikasi oleh Digital Warga Nusantara.',48,86,11);
        $body.=$this->text('warganusa.com',48,63,11,'F2');

        $objects=[
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            '<< /Length '.strlen($body)." >>\nstream\n".$body.'endstream',
        ];
        $pdf="%PDF-1.4\n";
        $offsets=[];
        foreach($objects as $index=>$object) {
            $offsets[]=strlen($pdf);
            $pdf.=($index+1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref=strlen($pdf);
        $count=count($objects)+1;
        $pdf.="xref\n0 $count\n0000000000 65535 f \n";
        foreach($offsets as $offset) $pdf.=sprintf("%010d 00000 n \n",$offset);
        return $pdf."trailer\n<< /Size $count /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }

    private function text(string $value,int $x,int $y,int $size,string $font='F1',string $color='0.08 0.20 0.16'): string {
        $encoded=mb_convert_encoding($value,'Windows-1252','UTF-8');
        $escaped=addcslashes($encoded,"\\()\000..\037");
        return "$color rg BT /$font $size Tf $x $y Td ($escaped) Tj ET\n";
    }
}
