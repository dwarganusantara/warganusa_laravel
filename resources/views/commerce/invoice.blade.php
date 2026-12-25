<?php
$title=$invoice->invoice_no; $bodyClass='checkout-page invoice-page'; $customHead=TRUE;
echo view('commerce._header', compact('title','settings','bodyClass','customHead'))->render();
$statusLabel=['issued'=>'Menunggu Pembayaran','overdue'=>'Melewati Batas Bayar','paid'=>'Lunas','void'=>'Dibatalkan'][$invoice->status]??$invoice->status;
$customer=$snapshot['customer']??[];
$productSlug=(string)($snapshot['product']['slug']??'');
$fill=static function(string $d,string $view='0 0 24 24'): string { return '<svg class="icon" viewBox="'.$view.'" aria-hidden="true">'.$d.'</svg>'; };
$line=static function(string $d): string { return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>'; };
$ic=[
    'user'=>$fill('<circle cx="12" cy="7.5" r="4.5" fill="currentColor"/><path d="M3 21.5a9 9 0 0 1 18 0Z" fill="currentColor"/>'),
    'pin'=>$fill('<path d="M12 2a8 8 0 0 1 8 8c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 8-8Z" fill="currentColor"/><circle cx="12" cy="10" r="3" fill="#fff"/>'),
    'mail'=>$fill('<path d="M2 6a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2Zm2.4.2L12 12l7.6-5.8" fill="currentColor" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/>'),
    'layers'=>$fill('<path d="m12 2 10 5-10 5L2 7Z" fill="currentColor"/><path d="m2 12 10 5 10-5M2 17l10 5 10-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/>'),
    'cart'=>$fill('<path d="M1.5 3h3.2l2.6 12.2a2 2 0 0 0 2 1.6h8.4a2 2 0 0 0 1.9-1.5L22 7H6" fill="currentColor" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><circle cx="9.5" cy="20.5" r="1.8" fill="currentColor"/><circle cx="18" cy="20.5" r="1.8" fill="currentColor"/>'),
    'wallet'=>$fill('<rect x="2" y="5" width="20" height="16" rx="3" fill="#ffb21e"/><path d="M4 5 16 2l1.5 3" fill="#f59a0c"/><rect x="13.5" y="10" width="8.5" height="6" rx="2" fill="#fff4d6"/><circle cx="16.5" cy="13" r="1.2" fill="#f08a00"/>'),
    'clock'=>$line('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'),
    'check'=>$line('<path d="m5 12.5 4.5 4.5L19 7"/>'),
    'x'=>$line('<path d="M6 6l12 12M18 6 6 18"/>'),
    'info'=>$line('<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5h.01"/>'),
    'copy'=>$line('<rect x="8" y="8" width="13" height="13" rx="2.5"/><path d="M16 8V5.5A2.5 2.5 0 0 0 13.5 3h-8A2.5 2.5 0 0 0 3 5.5v8A2.5 2.5 0 0 0 5.5 16H8"/>'),
    'upload'=>$line('<path d="M7 18a5 5 0 0 1-.7-9.95A6.5 6.5 0 0 1 18.8 9.5 4.3 4.3 0 0 1 18 18"/><path d="M12 21v-9m-3.5 3.5L12 12l3.5 3.5"/>'),
    'print'=>$line('<path d="M6 9V3h12v6M6 17H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7" rx="1"/>'),
    'home'=>$line('<path d="m3 10.5 9-7.5 9 7.5V21h-6v-6H9v6H3Z"/>'),
    'bank'=>$fill('<path d="M12 2 2 7.5V9h20V7.5Z" fill="currentColor"/><path d="M4 11h3v7H4ZM10.5 11h3v7h-3ZM17 11h3v7h-3ZM2 19.5h20V22H2Z" fill="currentColor"/>'),
    'shield'=>$fill('<path d="m12 2 8.5 3.5v6c0 5.3-3.6 9.3-8.5 10.5C7.1 20.8 3.5 16.8 3.5 11.5v-6Z" fill="currentColor"/><path d="m8 12 3 3 5-6" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>'),
    'bolt'=>$fill('<path d="M13.5 1.5 4 14h7l-1.5 8.5L19 10h-7Z" fill="currentColor"/>'),
    'lock'=>$fill('<path d="M7 10V7a5 5 0 0 1 10 0v3h1a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2Zm2 0h6V7a3 3 0 0 0-6 0Z" fill="currentColor"/>'),
];
$gate='<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V9a8 8 0 0 1 16 0v12h-4v-8a4 4 0 0 0-8 0v8Z" fill="currentColor"/><path d="M12 4.5v3M10.5 6h3" stroke="#fff" stroke-width="1.5" stroke-linecap="round"/></svg>';
$doc='<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 2h9.5L20 7.5V22H5Z" fill="currentColor"/><path d="M14 2v6h6M8.5 12h7M8.5 16h7" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/></svg>';
$productIcon=['rt-rw'=>icon('home'),'tpu'=>$gate,'digital-warung'=>icon('store'),'klinik-hewan'=>icon('paw'),'kalkulator-pajak'=>icon('calculator'),'aplikasi-pajak-ku'=>$doc][$productSlug]??icon('grid');
$statusIcon=['paid'=>$ic['check'],'void'=>$ic['x']][$invoice->status]??$ic['clock'];
$canPay=!in_array($invoice->status,['paid','void'],TRUE);
// WA petugas: nomor & nama dari Admin → Pengaturan (WhatsApp, Nama penanggung jawab).
$waLink=$canPay?officer_wa_link($settings,$invoice,$snapshot):NULL;
$supportPhone=officer_wa_phone($settings);
$ic['wa']='<svg class="icon" viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3Zm0 23.6a10.6 10.6 0 0 1-5.4-1.5l-.4-.2-3.9 1 1-3.8-.2-.4A10.6 10.6 0 1 1 16 26.6Zm5.8-7.9c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7 0a8.7 8.7 0 0 1-4.3-3.8c-.3-.6.3-.5.9-1.7.1-.2 0-.4 0-.5l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.6 3.6 0 0 0-1.1 2.7 6.3 6.3 0 0 0 1.3 3.3 14.4 14.4 0 0 0 5.5 4.9c2 .9 2.9 1 3.9.8a3.4 3.4 0 0 0 2.2-1.6 2.8 2.8 0 0 0 .2-1.6c-.1-.2-.3-.3-.6-.4Z" fill="currentColor"/></svg>';
?>
<div class="co-shell inv-shell">
<header class="inv-top">
    <a class="inv-brand" href="<?=e(app_url())?>"><img src="<?=e(asset_url('assets/dwn-emblem.png'))?>" width="80" height="64" alt=""><span><b>Digital Warga Nusantara</b><small><?=e($settings['tagline']??'Teknologi untuk Masyarakat yang Lebih Baik')?></small></span></a>
    <span class="inv-feat"><i class="inv-feat-ic inv-g"><?=$ic['shield']?></i><span><b>Checkout Aman</b><small>Data terenkripsi (HTTPS)</small></span></span>
    <span class="inv-feat"><i class="inv-feat-ic inv-y"><?=$ic['bolt']?></i><span><b>Transfer Manual</b><small>Pembayaran via bank</small></span></span>
    <span class="inv-secure"><?=$ic['lock']?>Koneksi Aman</span>
    <a class="inv-mobile-help" href="<?=e($supportPhone?'https://wa.me/'.$supportPhone:page_url('kontak'))?>"<?=$supportPhone?' target="_blank" rel="noopener noreferrer"':''?> hidden><?=icon('support')?>Bantuan</a>
</header>

<div class="co-stage inv-stage">
    <?php echo view('commerce._showcase', ['side'=>'left','slots'=>['rt-rw','aplikasi-pajak-ku','sekolah-nusa']])->render(); ?>

    <section class="inv-card">
        <span class="inv-pdeco inv-pdeco-tr" aria-hidden="true"></span><span class="inv-pdeco inv-pdeco-bl" aria-hidden="true"></span>
        <div class="inv-print-head" aria-hidden="true">
            <svg class="inv-ph-ic" viewBox="0 0 48 48"><rect x="7" y="8" width="28" height="34" rx="5" fill="none" stroke="#0f6b35" stroke-width="3.5"/><rect x="14" y="4" width="14" height="8" rx="3" fill="#0f6b35"/><path d="M13 20h16M13 26h16M13 32h9" stroke="#0f6b35" stroke-width="3.2" stroke-linecap="round"/><circle cx="36" cy="37" r="9" fill="#0f6b35" stroke="#fff" stroke-width="2.5"/><path d="m32 37 3 3 5-6" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <b><?=e(mb_strtoupper($settings['brand']??'Digital Warga Nusantara'))?></b>
            <span>Invoice Digital</span>
        </div>
        <?php if($message=session('payment_success')): ?><div class="commerce-alert success inv-alert-wa" role="status"><span><?=e($message)?><?php if($waLink): ?> Kabari petugas lewat WhatsApp agar bukti segera diverifikasi.<?php endif; ?></span><?php if($waLink): ?><a class="inv-btn inv-btn-wa" href="<?=e($waLink)?>" target="_blank" rel="noopener"><?=$ic['wa']?>Kirim ke WA Petugas</a><?php endif; ?></div><?php endif; ?>
        <header class="inv-head">
            <span class="co-clip inv-clip" aria-hidden="true"><i></i><i></i><i></i><em><?=$ic['check']?></em></span>
            <div class="inv-id">
                <span>Invoice Digital Warga Nusantara</span>
                <h1><?=e($invoice->invoice_no)?></h1>
                <p><?=$ic['cart']?>Order: <?=e($invoice->order_no)?></p>
            </div>
            <b class="inv-status inv-status-<?=e($invoice->status)?>"><?=$statusIcon?><?=e($statusLabel)?></b>
        </header>

        <?php if($invoice->status==='paid'): ?>
        <div class="inv-paid" role="status">
            <span class="inv-paid-ic"><?=$ic['check']?></span>
            <div><b>Pembayaran Diterima — LUNAS</b><span>Lunas pada <?=e(id_date(date('Y-m-d',strtotime((string)($invoice->paid_at?:$invoice->updated_at)))))?>, <?=e(date('H:i',strtotime((string)($invoice->paid_at?:$invoice->updated_at))))?> WIB. Terima kasih! Tim kami akan menghubungi Anda untuk proses aktivasi layanan.</span></div>
            <em class="inv-paid-stamp" aria-hidden="true">LUNAS</em>
        </div>
        <?php endif; ?>

        <div class="inv-grid">
            <section class="inv-box">
                <h2><?=$ic['user']?>Ditagihkan Kepada</h2>
                <ul class="inv-bill">
                    <li><?=$ic['user']?><b><?=e(person_name((string)$invoice->customer_name))?></b></li>
                    <?php if(!empty($customer['organization'])): ?><li><?=$ic['pin']?><span><?=e($customer['organization'])?><?=!empty($customer['city'])?', '.e($customer['city']):''?></span></li><?php endif; ?>
                    <li><?=$ic['mail']?><span><?=e($invoice->email)?></span></li>
                </ul>
            </section>
            <section class="inv-box">
                <h2><?=$ic['layers']?>Detail Layanan</h2>
                <div class="inv-service"><span class="co-prod-ic"><?=$productIcon?></span><div><b><?=e($snapshot['product']['name']??'-')?></b><small>Paket: <?=e($snapshot['package']['name']??'-')?></small></div></div>
            </section>
        </div>

        <div class="inv-total">
            <span class="inv-wallet"><?=$ic['wallet']?><svg class="icon inv-wallet-print" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="16" rx="3" fill="#f4f7f5"/><path d="M4 5 16 2l1.5 3" fill="#dfe7e2"/><rect x="13.5" y="10" width="8.5" height="6" rx="2" fill="#e9b949"/><circle cx="16.5" cy="13" r="1.2" fill="#fff"/></svg></span>
            <?php if($invoice->status==='paid'): ?><div><b>Total Dibayar</b><small>Status: Lunas · diverifikasi admin</small></div>
            <?php else: ?><div><b>Total Pembayaran</b><small>Batas bayar: <?=e(id_date(date('Y-m-d',strtotime($invoice->due_at))))?>, <?=e(date('H:i',strtotime($invoice->due_at)))?> WIB</small></div><?php endif; ?>
            <strong>Rp <?=number_format((float)$invoice->total,0,',','.')?></strong>
        </div>

        <?php if(!empty($snapshot['package']['promo_months'])): ?><p class="inv-note"><?=$ic['info']?><span>Invoice ini mencakup bulan pertama. Tarif promo berlaku selama <?=(int)$snapshot['package']['promo_months']?> bulan pertama sejak aktivasi. Perpanjangan ditangani oleh admin.</span></p><?php endif; ?>

        <?php if($canPay): ?>
        <section class="inv-bank">
            <div class="inv-bank-name"><?=$ic['bank']?><b><?=e($bank['bank_name']??'-')?></b></div>
            <div class="inv-bank-acc"><span>Transfer ke Rekening Resmi</span><strong id="account-number"><?=e($bank['account_no']??'-')?></strong><b>a.n. <?=e($bank['account_holder']??'-')?></b></div>
            <button type="button" class="inv-copy" data-copy="#account-number" aria-label="Salin Nomor Rekening"><?=$ic['copy']?><span>Salin Nomor Rekening</span></button>
        </section>
        <?php endif; ?>

        <div class="inv-actions">
            <?php if($canPay): ?><a class="inv-btn inv-btn-pay" href="<?=e(app_url('invoice/'.$token.'/confirm-payment'))?>"><?=$ic['upload']?>Sudah Transfer? Unggah Bukti</a><?php endif; ?>
            <?php if($invoice->status==='paid'): ?><a class="inv-btn inv-btn-soft inv-btn-receipt" href="<?=e(app_url('invoice/'.$token.'/kuitansi').'?unduh=1')?>"><?=$ic['print']?>Unduh Kuitansi PDF</a><?php endif; ?>
            <button class="inv-btn inv-btn-soft" type="button" data-print><?=$ic['print']?>Cetak Invoice</button>
            <a class="inv-btn inv-btn-line" href="<?=e(app_url())?>"><?=$ic['home']?>Kembali ke Beranda</a>
        </div>

        <p class="inv-print-foot"><?=e($settings['brand']??'Digital Warga Nusantara')?> · <?=e($settings['email']??'')?><?php if(!empty($settings['phone'])): ?> · WA +<?=e(preg_replace('/\D+/','',$settings['phone']))?><?php endif; ?><br><?=$invoice->status==='paid'?'Invoice ini telah LUNAS dan diverifikasi admin pada '.e(date('d/m/Y H:i',strtotime((string)($invoice->paid_at?:$invoice->updated_at)))).' WIB.':'Pembayaran dinyatakan lunas hanya setelah verifikasi admin.'?></p>
        <?php if($submissions): ?><section class="history inv-history"><h2>Riwayat konfirmasi</h2><?php foreach($submissions as $item): ?><p><b><?=e(date('d M Y H:i',strtotime($item->created_at)))?> WIB</b><span class="status status-<?=e($item->status)?>"><?=e(['pending'=>'Menunggu verifikasi','approved'=>'Disetujui','rejected'=>'Ditolak'][$item->status]??$item->status)?></span><?php if($item->rejection_reason): ?><small><?=e($item->rejection_reason)?></small><?php endif; ?></p><?php endforeach; ?></section><?php endif; ?>
    </section>

    <?php echo view('commerce._showcase', ['side'=>'right','slots'=>['tpu','digital-warung','klinik-hewan']])->render(); ?>
</div>
</div>
<script>
document.querySelector('[data-print]').addEventListener('click',function(){window.print()});
const copyButton=document.querySelector('[data-copy]');
if(copyButton) copyButton.addEventListener('click',async function(){
    const account=document.querySelector(copyButton.dataset.copy);
    let copied=false;
    try {
        await navigator.clipboard.writeText(account.textContent.trim());
        copied=true;
    } catch(error) {
        const selection=window.getSelection();
        const range=document.createRange();
        range.selectNodeContents(account);
        selection.removeAllRanges();
        selection.addRange(range);
        try { copied=document.execCommand('copy'); } catch(copyError) {}
        if(copied) selection.removeAllRanges();
    }
    const label=copied?'Tersalin ✓':'Salin manual';
    copyButton.dataset.copyResult=label;
    copyButton.querySelector('span').textContent=label;
    copyButton.setAttribute('aria-label',copied?'Nomor rekening tersalin':'Nomor rekening dipilih. Salin secara manual');
});
</script>
<?php echo view('commerce._footer')->render(); ?>
