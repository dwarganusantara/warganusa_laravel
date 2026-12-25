<?php

namespace App\Services;

final class CommerceMailBody {
    public function body(string $template,array $p): string {
        $e=static function($v){ return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }; $name=$e($p['customer_name']??'Pelanggan');
        if($template==='INVOICE_CREATED') { $url=app_url('invoice/'.($p['secure_token']??'')); $content='Invoice <b>'.$e($p['invoice_no']??'').'</b> untuk '.$e($p['product_name']??'').' / '.$e($p['package_name']??'').' telah dibuat. Total <b>Rp '.number_format((float)($p['total']??0),0,',','.').'</b>. Batas pembayaran '.$e($p['due_at']??'').' WIB.<br><br><a href="'.$e($url).'">Buka invoice dan instruksi pembayaran</a>.'; }
        elseif($template==='PAYMENT_SUBMITTED') $content='Bukti pembayaran untuk <b>'.$e($p['invoice_no']??'').'</b> telah kami terima dan sedang menunggu verifikasi mutasi rekening.';
        elseif($template==='PAYMENT_APPROVED') {
            $name=$e(person_name((string)($p['customer_name']??'Pelanggan')));
            $content='<strong>✅ KONFIRMASI PEMBAYARAN LUNAS</strong><br><br>'
                .'Terima kasih, pembayaran Anda telah kami terima dan berhasil diverifikasi.<br><br>'
                .'🧾 <b>Invoice:</b> '.$e($p['invoice_no']??'').'<br>'
                .'📦 <b>Layanan:</b> '.$e($p['product_name']??'Layanan Digital').'<br>'
                .'💰 <b>Total:</b> Rp'.number_format((float)($p['total']??0),0,',','.').'<br>'
                .'✅ <b>Status:</b> LUNAS';
            if(preg_match('/^[a-f0-9]{64}$/',(string)($p['secure_token']??''))) {
                $url=app_url('invoice/'.$p['secure_token'].'/kuitansi');
                $content.='<br><br>📄 <a href="'.$e($url).'">Lihat Kuitansi</a> · <a href="'.$e($url.'?unduh=1').'">Unduh PDF</a>';
            }
            $content.='<br><br>Tim kami akan segera menghubungi Anda untuk proses aktivasi layanan.<br><br>'
                .'Terima kasih telah mempercayai <b>Digital Warga Nusantara</b>. 🙏<br><br>'
                .'🌐 <a href="https://warganusa.com">warganusa.com</a>';
        }
        elseif($template==='PAYMENT_REMINDER') { $url=app_url('invoice/'.($p['secure_token']??'')); $content='Ini pengingat untuk invoice <b>'.$e($p['invoice_no']??'').'</b>'.(!empty($p['product_name'])?' ('.$e($p['product_name']).')':'').' sebesar <b>Rp '.number_format((float)($p['total']??0),0,',','.').'</b> yang belum kami terima pembayarannya. Batas pembayaran '.$e($p['due_at']??'').' WIB.<br><br><a href="'.$e($url).'">Buka invoice, instruksi transfer, dan unggah bukti</a>.'; }
        elseif($template==='PAYMENT_REJECTED') $content='Bukti untuk invoice <b>'.$e($p['invoice_no']??'').'</b> perlu diperbaiki. Alasan: '.$e($p['reason']??'Silakan hubungi admin.');
        else $content='Ada pembaruan pada layanan Digital Warga Nusantara.';
        return '<!doctype html><html><body style="font:15px/1.6 Arial;color:#173d34"><div style="max-width:620px;margin:auto;padding:28px;border:1px solid #dbe7e1;border-radius:14px"><h2 style="color:#075f4f">Digital Warga Nusantara</h2><p>Halo '.$name.',</p><p>'.$content.'</p><p style="color:#71827d;font-size:12px">Pembayaran hanya dinyatakan lunas setelah verifikasi admin keuangan.</p></div></body></html>';
    }
}
