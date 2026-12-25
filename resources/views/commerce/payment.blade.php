<?php
$title='Konfirmasi Pembayaran'; $bodyClass='checkout-page invoice-page payment-page'; $customHead=TRUE;
echo view('commerce._header', compact('title','settings','bodyClass','customHead'))->render();
$total='Rp '.number_format((float)$invoice->total,0,',','.');
$fill=static function(string $d,string $view='0 0 24 24'): string { return '<svg class="icon" viewBox="'.$view.'" aria-hidden="true">'.$d.'</svg>'; };
$line=static function(string $d): string { return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>'; };
$ic=[
    'shield'=>$fill('<path d="m12 2 8.5 3.5v6c0 5.3-3.6 9.3-8.5 10.5C7.1 20.8 3.5 16.8 3.5 11.5v-6Z" fill="currentColor"/><path d="m8 12 3 3 5-6" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>'),
    'lock'=>$fill('<path d="M7 10V7a5 5 0 0 1 10 0v3h1a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2Zm2 0h6V7a3 3 0 0 0-6 0Z" fill="currentColor"/>'),
    'doc'=>$line('<path d="M6 2.8h8.2L19 7.6v13.6H6Z"/><path d="M14 2.8v5h5M9.5 12.5h6M9.5 16.5h6"/>'),
    'coins'=>$fill('<ellipse cx="9" cy="6" rx="7" ry="3" fill="currentColor"/><path d="M2 6v4c0 1.7 3.1 3 7 3s7-1.3 7-3V6M2 10v4c0 1.7 3.1 3 7 3M8 18v1c0 1.7 3.1 3 7 3s7-1.3 7-3v-5" fill="none" stroke="currentColor" stroke-width="2"/><ellipse cx="15" cy="14" rx="7" ry="3" fill="currentColor"/>'),
    'calendar'=>$fill('<rect x="3" y="4.5" width="18" height="17" rx="3" fill="currentColor"/><path d="M8 2.5v4M16 2.5v4M3 9.5h18" stroke="#fff" stroke-width="1.8" stroke-linecap="round"/><path d="M7.5 13h2M11 13h2M14.5 13h2M7.5 17h2M11 17h2" stroke="#fff" stroke-width="1.8" stroke-linecap="round"/>'),
    'user'=>$fill('<circle cx="12" cy="7.5" r="4.5" fill="currentColor"/><path d="M3 21.5a9 9 0 0 1 18 0Z" fill="currentColor"/>'),
    'bank'=>$fill('<path d="M12 2 2 7.5V9h20V7.5Z" fill="currentColor"/><path d="M4 11h3v7H4ZM10.5 11h3v7h-3ZM17 11h3v7h-3ZM2 19.5h20V22H2Z" fill="currentColor"/>'),
    'cloud'=>$line('<path d="M7 18a5 5 0 0 1-.7-9.95A6.5 6.5 0 0 1 18.8 9.5 4.3 4.3 0 0 1 18 18"/><path d="M12 21v-9m-3.5 3.5L12 12l3.5 3.5"/>'),
    'image'=>$line('<rect x="3" y="4" width="18" height="16" rx="2.5"/><circle cx="9" cy="10" r="1.8"/><path d="m4 18 5.5-5 4 3.5L16 14l4 3.5"/>'),
    'copy'=>$line('<rect x="8" y="8" width="13" height="13" rx="2.5"/><path d="M16 8V5.5A2.5 2.5 0 0 0 13.5 3h-8A2.5 2.5 0 0 0 3 5.5v8A2.5 2.5 0 0 0 5.5 16H8"/>'),
    'info'=>$line('<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5h.01"/>'),
    'send'=>$line('<path d="M21.5 2.5 2.5 10l7.5 3 3 7.5Z"/><path d="m10 13 11.5-10.5"/>'),
    'check'=>$line('<path d="m5 12.5 4.5 4.5L19 7"/>'),
    'search'=>$line('<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>'),
    'bolt'=>$fill('<path d="M13.5 1.5 4 14h7l-1.5 8.5L19 10h-7Z" fill="currentColor"/>'),
    'headset'=>$line('<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="2.5" y="13" width="4.5" height="7" rx="2"/><rect x="17" y="13" width="4.5" height="7" rx="2"/><path d="M19 20a3 3 0 0 1-3 2.5h-2.5"/>'),
    'wallet'=>$fill('<rect x="2" y="5" width="20" height="16" rx="3" fill="#ffb21e"/><path d="M4 5 16 2l1.5 3" fill="#f59a0c"/><rect x="13.5" y="10" width="8.5" height="6" rx="2" fill="#fff4d6"/><circle cx="16.5" cy="13" r="1.2" fill="#f08a00"/>'),
    'wa'=>'<svg class="icon" viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3Zm0 23.6a10.6 10.6 0 0 1-5.4-1.5l-.4-.2-3.9 1 1-3.8-.2-.4A10.6 10.6 0 1 1 16 26.6Zm5.8-7.9c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7 0a8.7 8.7 0 0 1-4.3-3.8c-.3-.6.3-.5.9-1.7.1-.2 0-.4 0-.5l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.6 3.6 0 0 0-1.1 2.7 6.3 6.3 0 0 0 1.3 3.3 14.4 14.4 0 0 0 5.5 4.9c2 .9 2.9 1 3.9.8a3.4 3.4 0 0 0 2.2-1.6 2.8 2.8 0 0 0 .2-1.6c-.1-.2-.3-.3-.6-.4Z" fill="currentColor"/></svg>',
];
$err=static function(string $f): string { $m=field_error($f); return $m?'<small class="pm-err">'.e($m).'</small>':''; };
$field=static function(string $name,string $label,string $icon,string $input,bool $required=FALSE) use($err): string {
    return '<label class="pm-field"><span class="pm-label">'.$icon.'<span>'.$label.($required?'<i>*</i>':'').'</span></span>'.$input.$err($name).'</label>';
};
$amount=(string)old('claimed_amount',(string)(int)$invoice->total);
if(ctype_digit($amount)) $amount=number_format((float)$amount,0,',','.');
// WA petugas: nomor dari Admin → Pengaturan, teks baku di officer_wa_message().
$waLink=officer_wa_link($settings,$invoice,$snapshot);
$supportPhone=officer_wa_phone($settings);
$helpLink=$supportPhone?'https://wa.me/'.$supportPhone:page_url('kontak');
?>
<div class="co-shell pm-shell">
<header class="pm-top">
    <a class="pm-brand" href="<?=e(app_url())?>"><img src="<?=e(asset_url('assets/dwn-emblem.png'))?>" width="80" height="64" alt=""><b>Digital Warga<br>Nusantara</b></a>
    <span class="pm-secure"><?=$ic['lock']?>Aman (HTTPS)</span>
</header>

<div class="pm-stage">
    <form class="pm-card" method="post" enctype="multipart/form-data" action="<?=e(app_url('invoice/'.$token.'/payment-submit'))?>" data-pay-form>
        <?=csrf_field()?>
        <header class="pm-head"><span class="pm-head-ic"><?=$ic['wallet']?></span><div><h1>Konfirmasi Pembayaran</h1><p>Unggah bukti transfer dan kirim ke admin.</p></div></header>

        <div class="pm-sum">
            <span class="pm-sum-ic"><?=$ic['doc']?></span>
            <div class="pm-sum-id"><b><?=e($invoice->invoice_no)?></b><span>Total Pembayaran</span></div>
            <strong><?=e($total)?></strong>
        </div>

        <div class="pm-bank">
            <span class="pm-bank-name"><?=$ic['bank']?><b><?=e($bank['bank_name'])?></b></span>
            <div class="pm-bank-acc"><span>No. Rekening</span><strong id="account-number"><?=e($bank['account_no'])?></strong><small>a.n. <?=e($bank['account_holder'])?></small></div>
            <button type="button" class="pm-copy" data-copy="#account-number" aria-label="Salin nomor rekening"><?=$ic['copy']?><span>Salin</span></button>
        </div>

        <?php if(form_errors()): ?><div class="commerce-alert error pm-alert" role="alert"><b>Periksa kembali isian yang ditandai merah di bawah.</b></div><?php endif; ?>

        <div class="pm-fields">
            <?=$field('claimed_amount','Nominal Transfer',$ic['coins'],'<input name="claimed_amount" value="'.e($amount).'" required inputmode="numeric" autocomplete="off" data-amount>',TRUE)?>
            <?=$field('transfer_at','Tanggal Transfer',$ic['calendar'],'<input type="datetime-local" name="transfer_at" value="'.e(old('transfer_at')).'" required>',TRUE)?>
            <?=$field('sender_name','Nama Pengirim',$ic['user'],'<input name="sender_name" value="'.e(old('sender_name')).'" maxlength="150" required placeholder="Nama di rekening" autocomplete="name">',TRUE)?>
            <?=$field('sender_bank','Bank Pengirim',$ic['bank'],'<input name="sender_bank" value="'.e(old('sender_bank')).'" maxlength="100" placeholder="BCA, BRI, dll">')?>
        </div>

        <label class="pm-drop" data-drop>
            <input type="file" name="proof" accept="image/jpeg,image/png,application/pdf" required data-proof>
            <span class="pm-drop-ic"><?=$ic['cloud']?></span>
            <span class="pm-drop-text"><b data-proof-name>Unggah Bukti Transfer<i>*</i></b><small data-proof-meta>JPG, PNG, atau PDF (maks. 5 MB)</small></span>
            <span class="pm-drop-btn"><?=$ic['image']?>Pilih File</span>
        </label>
        <?=$err('proof')?>

        <p class="pm-notice"><?=$ic['info']?><span>Bukti akan berstatus <b>Menunggu Verifikasi.</b> Anda akan menerima konfirmasi setelah diverifikasi oleh admin.</span></p>

        <div class="pm-actions">
            <button class="pm-submit" type="submit"><?=$ic['send']?><span>Kirim Bukti Pembayaran</span></button>
            <?php if($waLink): ?><a class="pm-wa" href="<?=e($waLink)?>" target="_blank" rel="noopener" title="Membuka chat petugas dengan pesan konfirmasi terisi otomatis. Lampirkan bukti transfer di chat tersebut."><?=$ic['wa']?><span>Kirim ke WA Petugas</span></a><?php endif; ?>
        </div>

        <ul class="pm-trust">
            <li><span class="pm-t-g"><?=$ic['shield']?></span>Aman &amp; Terverifikasi</li>
            <li><span class="pm-t-y"><?=$ic['bolt']?></span>Proses Cepat</li>
            <li><a href="<?=e($helpLink)?>"<?=$supportPhone?' target="_blank" rel="noopener noreferrer"':''?>><span class="pm-t-g"><?=$ic['headset']?></span>Bantuan Admin</a></li>
        </ul>
    </form>

    <aside class="pm-side">
        <section class="pm-panel">
            <h2>Proses Setelah Kirim</h2>
            <ol class="pm-steps">
                <li><span class="pm-dot"><?=$ic['cloud']?></span><div><b>Kirim Bukti</b><small>Unggah data pembayaran</small></div></li>
                <li><span class="pm-dot pm-dot-y"><?=$ic['search']?></span><div><b>Verifikasi Admin</b><small>Pengecekan mutasi rekening</small></div></li>
                <li><span class="pm-dot"><?=$ic['check']?></span><div><b>Pembayaran Lunas</b><small>Konfirmasi dikirim melalui email</small></div></li>
            </ol>
        </section>
    </aside>
</div>
</div>
<script>
(function(){
var form=document.querySelector('[data-pay-form]'),proof=form.querySelector('[data-proof]'),drop=form.querySelector('[data-drop]');
var nameEl=form.querySelector('[data-proof-name]'),metaEl=form.querySelector('[data-proof-meta]'),defName=nameEl.innerHTML,defMeta=metaEl.textContent;
function showFile(){var f=proof.files&&proof.files[0];if(!f){nameEl.innerHTML=defName;metaEl.textContent=defMeta;drop.classList.remove('has-file');return}nameEl.textContent=f.name;metaEl.textContent=(f.size/1048576).toFixed(2)+' MB'+(f.size>5242880?' · melebihi 5 MB':'');drop.classList.add('has-file')}
proof.addEventListener('change',showFile);
['dragenter','dragover'].forEach(function(t){drop.addEventListener(t,function(e){e.preventDefault();drop.classList.add('is-drag')})});
['dragleave','drop'].forEach(function(t){drop.addEventListener(t,function(e){e.preventDefault();drop.classList.remove('is-drag')})});
drop.addEventListener('drop',function(e){if(e.dataTransfer.files.length){proof.files=e.dataTransfer.files;showFile()}});
// Nominal tampil 99.000; server membuang pemisah ribuan sebelum validasi.
var amount=form.querySelector('[data-amount]');
amount.addEventListener('input',function(){var d=amount.value.replace(/\D/g,'').replace(/^0+/,'');amount.value=d.replace(/\B(?=(\d{3})+(?!\d))/g,'.')});
var copy=form.querySelector('[data-copy]');
copy.addEventListener('click',async function(){
    var acc=document.querySelector(copy.dataset.copy),ok=false;
    try{await navigator.clipboard.writeText(acc.textContent.trim());ok=true}catch(e){var s=window.getSelection(),r=document.createRange();r.selectNodeContents(acc);s.removeAllRanges();s.addRange(r);try{ok=document.execCommand('copy')}catch(x){}if(ok)s.removeAllRanges()}
    copy.querySelector('span').textContent=ok?'Tersalin':'Salin manual';copy.classList.toggle('is-copied',ok);
    setTimeout(function(){copy.querySelector('span').textContent='Salin';copy.classList.remove('is-copied')},2500);
});
form.addEventListener('submit',function(){var b=form.querySelector('.pm-submit');b.disabled=true;b.querySelector('span').textContent='Mengirim bukti…'});
})();
</script>
<?php echo view('commerce._footer')->render(); ?>
