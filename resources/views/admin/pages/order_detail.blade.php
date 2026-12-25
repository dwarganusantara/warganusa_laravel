<?php
/* Admin > Pesanan & Pembayaran > Detail invoice (versi ringkas). Palet sama dengan menu admin lain; gaya di admin-order-detail.css. */
$rp=static function($v): string { return 'Rp '.number_format((float)$v,0,',','.'); };
$dt=static function(?string $v): string { return $v?id_date(date('Y-m-d',strtotime($v))).' '.date('H:i',strtotime($v)).' WIB':'-'; };
$pendingCount=count(array_filter($submissions,static function($s){ return $s->status==='pending'; }));
$isPaid=$invoice->status==='paid';
$canPay=!in_array($invoice->status,['paid','void'],TRUE);
if($isPaid) $state=['paid','Lunas','check'];
elseif($invoice->status==='void') $state=['void','Dibatalkan','x'];
elseif($pendingCount) $state=['review','Menunggu Verifikasi','clock'];
elseif(strtotime($invoice->due_at)<time()) $state=['overdue','Lewat Jatuh Tempo','clock'];
else $state=['issued','Menunggu Pembayaran','clock'];
// WhatsApp customer: 08xx -> 628xx, pesan berisi nomor invoice & status.
$wa=preg_replace('/\D+/','',(string)$invoice->wa_number);
if(strpos($wa,'0')===0) $wa='62'.substr($wa,1);
$waText='Halo '.person_name((string)$invoice->customer_name).', kami dari '.($settings['brand']??'Digital Warga Nusantara').' terkait invoice '.$invoice->invoice_no.' ('.($snapshot['product']['name']??'layanan').') sebesar '.$rp($invoice->total).'. '.($isPaid?'Pembayaran Anda sudah kami terima. Terima kasih!':'Status saat ini: '.$state[1].'.');
$waUrl=$wa!==''?'https://wa.me/'.$wa.'?text='.rawurlencode($waText):'';
$bankName=trim((string)($bank['bank_name']??'-'));
$bankTone=['bca'=>'bca','mandiri'=>'mandiri','bri'=>'bri','bni'=>'bni','bsi'=>'bsi'][strtolower(preg_replace('/^bank\s+/i','',$bankName))]??'other';
$submissionLabel=['pending'=>['review','Menunggu Verifikasi'],'approved'=>['paid','Disetujui'],'rejected'=>['void','Ditolak']];
$reopen=field_error('confirm')!==NULL||field_error('wa_number')!==NULL;
$waSvg='<svg class="icon" viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3Zm0 23.6a10.6 10.6 0 0 1-5.4-1.5l-.4-.2-3.9 1 1-3.8-.2-.4A10.6 10.6 0 1 1 16 26.6Zm5.8-7.9c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7 0a8.7 8.7 0 0 1-4.3-3.8c-.3-.6.3-.5.9-1.7.1-.2 0-.4 0-.5l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.6 3.6 0 0 0-1.1 2.7 6.3 6.3 0 0 0 1.3 3.3 14.4 14.4 0 0 0 5.5 4.9c2 .9 2.9 1 3.9.8a3.4 3.4 0 0 0 2.2-1.6 2.8 2.8 0 0 0 .2-1.6c-.1-.2-.3-.3-.6-.4Z" fill="currentColor"/></svg>';
$waDefault=(string)old('wa_number',(string)$invoice->wa_number);
$notifyOn=$reopen?old('notify_wa','0')==='1':TRUE;
?>
<?php
$reopenUpload=old('_upload','')==='1';
$tagSvg='<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="8" cy="8" r="1.6"/></svg>';
$bankSvg='<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9.5 12 4l9 5.5M4 20h16M5 10v8M9.5 10v8M14.5 10v8M19 10v8"/></svg>';
$cloudSvg='<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 18a5 5 0 0 1-.7-9.95A6.5 6.5 0 0 1 18.8 9.5 4.3 4.3 0 0 1 18 18"/><path d="M12 21v-9m-3.5 3.5L12 12l3.5 3.5"/></svg>';
$rejected=count(array_filter($submissions,static function($s){ return $s->status==='rejected'; }));
if($isPaid) $statusMsg=['paid','Lunas pada '.$dt($invoice->paid_at).($payment&&$payment->verifier_name?' · diverifikasi '.$payment->verifier_name:'')];
elseif($pendingCount) $statusMsg=['review',$pendingCount.' bukti menunggu verifikasi.'];
elseif($rejected) $statusMsg=['void','Bukti terakhir ditolak. Menunggu bukti baru.'];
else $statusMsg=['issued','Belum ada bukti pembayaran.'];
?>
<div class="od3 od4" data-od3>
<header class="od4-head">
    <h1><span class="od4-head-ic"><?=icon('file')?></span>Detail Invoice</h1>
    <span class="od4-no"><?=e($invoice->invoice_no)?></span>
    <span class="od3-pill od3-pill-<?=e($state[0])?>"><i aria-hidden="true"></i><?=e($state[1])?></span>
</header>
<?php $waNotify=session('wa_notify'); if(is_string($waNotify)&&strpos($waNotify,'https://wa.me/')===0): ?>
<section class="od4-card od3-wa-notify" role="status">
    <span class="od3-wa-ic"><?=$waSvg?></span>
    <div><b>Kirim konfirmasi lunas ke WhatsApp client</b><p>Bila tab WhatsApp tidak terbuka otomatis (diblokir browser), klik tombol ini. Pesan &amp; tautan kuitansi sudah terisi.</p></div>
    <a class="od3-btn od3-btn-wa" href="<?=e($waNotify)?>" target="_blank" rel="noopener"><?=$waSvg?>Buka WhatsApp</a>
</section>
<?php endif; ?>

<section class="od4-summary" aria-label="Ringkasan invoice">
    <span class="od4-swoosh" aria-hidden="true"></span>
    <span class="od4-tag"><?=$tagSvg?></span>
    <div class="od4-sum-total"><small>Total Pembayaran</small><strong><?=e($rp($invoice->total))?></strong></div>
    <div class="od4-sum-prod"><small>Produk / Layanan</small><b><?=e($snapshot['product']['name']??'-')?></b></div>
    <div class="od4-actions">
        <?php if($waUrl): ?><a class="od3-btn od3-btn-line od4-btn" href="<?=e($waUrl)?>" target="_blank" rel="noopener"><span class="od4-wa-mark"><?=$waSvg?></span>Hubungi Customer</a><?php endif; ?>
        <?php if($canPay): ?><button class="od3-btn od3-btn-primary od4-btn" type="button" data-od3-open><?=icon('check')?>Tandai Lunas</button>
        <?php elseif($isPaid): ?>
            <?php if($payment&&$payment->status==='verified'&&$waUrl): ?>
            <form method="post" action="<?=e(app_url('admin/orders/'.$invoice->id.'/share-receipt'))?>" target="_blank" rel="noopener">
                <?=csrf_field()?>
                <button class="od3-btn od3-btn-wa od4-btn" type="submit"><?=$waSvg?>Kirim Kuitansi via WhatsApp</button>
            </form>
            <?php endif; ?>
            <span class="od3-btn od3-btn-done od4-btn"><?=icon('check')?>Sudah Lunas</span>
        <?php endif; ?>
    </div>
</section>

<section class="od4-card od4-info">
    <div>
        <h2><?=icon('users')?>Data Customer</h2>
        <dl>
            <div><dt><?=icon('users')?>Nama</dt><dd><?=e($invoice->customer_name)?></dd></div>
            <div><dt><span class="od4-wa-mark od4-wa-mark-sm"><?=$waSvg?></span>WhatsApp</dt><dd><?=e($invoice->wa_number)?></dd></div>
            <div><dt><?=icon('mail')?>Email</dt><dd><?=e($invoice->email)?></dd></div>
        </dl>
    </div>
    <div>
        <h2><?=icon('layers')?>Detail Pesanan</h2>
        <dl>
            <div><dt><?=icon('calendar')?>Paket</dt><dd><?=e($snapshot['package']['name']??'-')?></dd></div>
            <div><dt><?=icon('calendar')?><?=$isPaid?'Lunas pada':'Jatuh Tempo'?></dt><dd><?=e($dt($isPaid?$invoice->paid_at:$invoice->due_at))?></dd></div>
            <div><dt><?=icon('store')?>No. Pesanan</dt><dd><?=e($invoice->order_no)?></dd></div>
        </dl>
    </div>
</section>

<section class="od4-card od4-bank">
    <h2><?=$bankSvg?>Rekening Pembayaran</h2>
    <div class="od4-bank-row">
        <span class="od3-bank-logo od3-bank-<?=e($bankTone)?>"><?=e(preg_replace('/^bank\s+/i','',$bankName))?></span>
        <div class="od4-bank-acc"><small>No. Rekening</small><span><b id="od3-account"><?=e($bank['account_no']??'-')?></b><button type="button" class="od4-copy" data-od3-copy="#od3-account" aria-label="Salin nomor rekening" title="Salin"><?=icon('clipboard')?><span class="sr-only">Salin</span></button></span></div>
        <div class="od4-bank-holder"><small>a.n. (Atas Nama)</small><b><?=e($bank['account_holder']??'-')?></b></div>
    </div>
</section>

<section class="od4-card od4-status">
    <div class="od4-status-main">
        <span class="od4-status-art" aria-hidden="true"><?=icon('file')?><i><?=icon($isPaid?'check':($pendingCount?'clock':'check'))?></i></span>
        <div class="od4-status-copy"><h2>Status Pembayaran</h2><span class="od4-msg od4-msg-<?=e($statusMsg[0])?>"><?=e($statusMsg[1])?></span><?php if($isPaid&&$payment&&$payment->bank_reference): ?><small>Ref. mutasi: <?=e($payment->bank_reference)?></small><?php endif; ?></div>
        <?php if($canPay): ?>
        <div class="od4-status-actions">
            <form method="post" action="<?=e(app_url('admin/orders/'.$invoice->id.'/reminder'))?>" data-od3-confirm="Kirim email pengingat pembayaran ke <?=e($invoice->email)?>?"><?=csrf_field()?><button class="od4-link" type="submit" title="<?=$lastReminder?'Terakhir dikirim '.e($dt($lastReminder)):'Belum pernah dikirim'?>"><?=icon('send')?>Kirim Reminder</button></form>
            <button class="od3-btn od3-btn-primary od4-btn" type="button" data-od4-upload-open><?=$cloudSvg?>Upload Bukti Pembayaran</button>
        </div>
        <?php endif; ?>
    </div>
    <?php foreach($submissions as $item): [$tone,$label]=$submissionLabel[$item->status]??['issued',$item->status]; ?>
    <article class="od3-proof">
        <div class="od3-proof-head">
            <div><b><?=e($rp($item->claimed_amount))?> · <?=e($item->sender_name)?></b><small>Transfer <?=e($dt($item->transfer_at))?><?=$item->sender_bank?' dari '.e($item->sender_bank):''?> · dikirim <?=e($dt($item->created_at))?></small></div>
            <span class="od3-pill od3-pill-<?=e($tone)?>"><i aria-hidden="true"></i><?=e($label)?></span>
            <a class="od3-btn od3-btn-line od3-btn-sm" target="_blank" rel="noopener" href="<?=e(app_url('admin/payment-submissions/'.$item->id.'/proof'))?>"><?=icon('eye')?>Lihat Bukti</a>
        </div>
        <?php if($item->status==='pending'): ?>
        <?php if(number_format((float)$item->claimed_amount,2,'.','')!==number_format((float)$invoice->total,2,'.','')): ?><p class="od3-warn"><?=icon('bolt')?>Nominal klaim berbeda dari total invoice (<?=e($rp($invoice->total))?>). Tangani sebagai kurang/lebih bayar.</p><?php endif; ?>
        <div class="od3-proof-forms">
            <form method="post" action="<?=e(app_url('admin/payment-submissions/'.$item->id.'/approve'))?>"><?=csrf_field()?>
                <label>Referensi mutasi <small>(opsional)</small><input name="bank_reference" maxlength="190" placeholder="Mis. kode/berita transfer"></label>
                <label class="od3-check"><input type="checkbox" name="confirm" value="1" required><span>Saya sudah mencocokkan mutasi rekening dan nominal.</span></label>
                <button class="od3-btn od3-btn-primary" type="submit"><?=icon('check')?>Verifikasi Lunas</button>
            </form>
            <form method="post" action="<?=e(app_url('admin/payment-submissions/'.$item->id.'/reject'))?>"><?=csrf_field()?>
                <label>Alasan penolakan<textarea name="reason" required maxlength="500" rows="3" placeholder="Mis. nominal tidak sesuai / bukti tidak terbaca"></textarea></label>
                <button class="od3-btn od3-btn-line" type="submit"><?=icon('x')?>Tolak / Minta Klarifikasi</button>
            </form>
        </div>
        <?php elseif($item->rejection_reason): ?><p class="od3-reason"><b>Alasan:</b> <?=e($item->rejection_reason)?></p><?php endif; ?>
    </article>
    <?php endforeach; ?>
</section>

<?php if($canPay): ?>
<dialog class="od3-dialog od4-upload" id="od4-upload" aria-labelledby="od4-upload-title">
    <form method="post" action="<?=e(app_url('admin/orders/'.$invoice->id.'/proof'))?>" enctype="multipart/form-data"><?=csrf_field()?>
        <div class="od3-dialog-head">
            <span class="od3-dialog-badge"><?=$cloudSvg?></span>
            <div><h2 id="od4-upload-title">Upload Bukti Pembayaran</h2><p>Unggah bukti transfer yang dikirim client (mis. lewat WhatsApp).</p></div>
            <button type="button" class="od3-close" data-od4-upload-close aria-label="Tutup"><?=icon('x')?></button>
        </div>
        <?php if($reopenUpload&&form_errors()): ?><div class="od3-dialog-errors" role="alert"><?php foreach(form_error_list() as $m): ?><p><?=e($m)?></p><?php endforeach; ?></div><?php endif; ?>
        <label class="od4-drop"><?=$cloudSvg?><span><b data-od4-file-name>Pilih file bukti transfer</b><small>JPG, PNG, atau PDF · maks. 5 MB</small></span><input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required data-od4-file></label>
        <div class="od4-upload-grid">
            <label>Nominal transfer<input type="number" name="claimed_amount" min="1" step="1" required value="<?=e((string)old('claimed_amount',(string)(int)$invoice->total))?>"></label>
            <label>Tanggal &amp; jam transfer<input type="datetime-local" name="transfer_at" required value="<?=e((string)old('transfer_at',date('Y-m-d\TH:i')))?>" max="<?=date('Y-m-d\T23:59')?>"></label>
            <label>Nama pengirim<input name="sender_name" maxlength="150" required value="<?=e((string)old('sender_name',(string)$invoice->customer_name))?>"></label>
            <label>Bank pengirim <small>(opsional)</small><input name="sender_bank" maxlength="100" value="<?=e((string)old('sender_bank',''))?>" placeholder="Mis. BCA, BRI, DANA"></label>
        </div>
        <p class="od3-note"><?=icon('clipboard')?>Bukti masuk daftar <b>&nbsp;menunggu verifikasi&nbsp;</b>; invoice belum lunas sampai diverifikasi.</p>
        <div class="od3-dialog-foot"><button type="button" class="od3-btn od3-btn-line od3-btn-lg" data-od4-upload-close>Batal</button><button type="submit" class="od3-btn od3-btn-primary od3-btn-lg"><?=$cloudSvg?>Unggah Bukti</button></div>
    </form>
</dialog>
<script>
(function(){
    var d=document.getElementById('od4-upload'),o=document.querySelector('[data-od4-upload-open]');if(!d||!o)return;
    o.addEventListener('click',function(){d.showModal();});
    d.querySelectorAll('[data-od4-upload-close]').forEach(function(b){b.addEventListener('click',function(){d.close();});});
    d.addEventListener('close',function(){o.focus();});
    var f=d.querySelector('[data-od4-file]'),n=d.querySelector('[data-od4-file-name]');f.addEventListener('change',function(){n.textContent=f.files.length?f.files[0].name:'Pilih file bukti transfer';});
    <?=$reopenUpload?'d.showModal();':''?>
})();
</script>
<?php endif; ?>

<?php if($canPay): ?>
<dialog class="od3-dialog od4-paid-dialog" id="od3-dialog" aria-labelledby="od3-dialog-title">
    <form method="post" action="<?=e(app_url('admin/orders/'.$invoice->id.'/mark-paid'))?>" data-od3-paid-form novalidate><?=csrf_field()?>
        <span class="od3-dialog-deco" aria-hidden="true"></span>
        <div class="od3-dialog-head">
            <span class="od3-dialog-badge"><?=icon('check')?></span>
            <h2 id="od3-dialog-title">Tandai Invoice Lunas</h2>
            <button type="button" class="od3-close" data-od3-close aria-label="Tutup"><?=icon('x')?></button>
        </div>
        <div class="od3-dialog-sum">
            <span class="od3-dialog-doc"><?=icon('file')?></span>
            <b class="od3-dialog-no"><?=e($invoice->invoice_no)?></b>
            <span class="od3-dialog-total"><small class="sr-only">Total pembayaran</small><strong><?=e($rp($invoice->total))?></strong></span>
        </div>
        <div class="od3-dialog-errors" data-od3-errors role="alert"<?=form_errors()?'':' hidden'?>><?php foreach(form_error_list() as $m): ?><p><?=e($m)?></p><?php endforeach; ?></div>
        <?php if($pendingCount): ?><p class="od3-note"><?=icon('clipboard')?><?=$pendingCount?> bukti pembayaran yang menunggu akan ikut disetujui.</p><?php endif; ?>
        <label class="od3-wa-toggle">
            <span class="od3-wa-ic"><?=$waSvg?></span>
            <span class="od3-wa-copy"><b>Kirim notifikasi WhatsApp ke pelanggan</b></span>
            <input type="hidden" name="notify_wa" value="0"><input type="checkbox" role="switch" name="notify_wa" value="1" class="od3-switch" data-od3-notify<?=$notifyOn?' checked':''?>>
        </label>
        <label class="od3-wa-number" data-od3-wa-row<?=$notifyOn?'':' hidden'?>>
            <span class="od3-wa-user" aria-hidden="true"><?=icon('phone')?></span>
            <span class="sr-only">Nomor WhatsApp pelanggan</span>
            <input type="tel" name="wa_number" value="<?=e($waDefault)?>" inputmode="tel" maxlength="25" data-od3-wa-input<?=$notifyOn?'':' disabled'?><?=field_error('wa_number')?' aria-invalid="true"':''?>>
        </label>

        <label class="od3-check od3-confirm"><input type="checkbox" name="confirm" value="1" required><span>Saya sudah mencocokkan mutasi pembayaran.</span></label>
        <details class="od4-paid-reference"<?=field_error('bank_reference')||old('bank_reference','')!==''?' open':''?>>
            <summary>Referensi mutasi (opsional)</summary>
            <label><span class="sr-only">Referensi mutasi</span><input name="bank_reference" maxlength="190" value="<?=e((string)old('bank_reference',''))?>" placeholder="Kode atau berita transfer"></label>
        </details>

        <div class="od3-dialog-foot">
            <button type="button" class="od3-btn od3-btn-line od3-btn-lg" data-od3-close>Batal</button>
            <button type="submit" class="od3-btn od3-btn-primary od3-btn-lg" data-od3-submit><span data-od3-submit-ic><?=$notifyOn?$waSvg:icon('check')?></span><span data-od3-submit-label><?=$notifyOn?'Tandai Lunas &amp; Kirim WhatsApp':'Tandai Lunas'?></span></button>
        </div>
    </form>
</dialog>
<?php endif; ?>
</div>
<script>
(function(){
    var root=document.querySelector('[data-od3]'); if(!root)return;
    root.querySelectorAll('form[data-od3-confirm]').forEach(function(f){f.addEventListener('submit',function(e){if(!confirm(f.getAttribute('data-od3-confirm')))e.preventDefault();});});
    root.querySelectorAll('[data-od3-copy]').forEach(function(b){b.addEventListener('click',function(){var t=root.querySelector(b.dataset.od3Copy).textContent.trim(),s=b.querySelector('span'),done=function(){s.textContent='Tersalin ✓';b.classList.add('is-copied');setTimeout(function(){s.textContent='Salin';b.classList.remove('is-copied');},2000);};if(navigator.clipboard)navigator.clipboard.writeText(t).then(done);});});
    var dlg=root.querySelector('#od3-dialog'),opener=root.querySelector('[data-od3-open]');
    if(!dlg||!opener)return;
    var form=dlg.querySelector('[data-od3-paid-form]'),notify=form.querySelector('[data-od3-notify]'),row=form.querySelector('[data-od3-wa-row]'),
        waInput=form.querySelector('[data-od3-wa-input]'),submit=form.querySelector('[data-od3-submit]'),
        label=form.querySelector('[data-od3-submit-label]'),ic=form.querySelector('[data-od3-submit-ic]'),errBox=form.querySelector('[data-od3-errors]'),
        waIcon=<?=json_encode($waSvg)?>,checkIcon=<?=json_encode(icon('check'))?>;
    function sync(){var on=notify.checked;row.hidden=!on;waInput.disabled=!on;label.textContent=on?'Tandai Lunas & Kirim WhatsApp':'Tandai Lunas';ic.innerHTML=on?waIcon:checkIcon;}
    notify.addEventListener('change',sync);
    function showErrors(list){errBox.innerHTML='';list.forEach(function(m){var p=document.createElement('p');p.textContent=m;errBox.appendChild(p);});errBox.hidden=!list.length;if(list.length)errBox.scrollIntoView({block:'nearest'});}
    function waValid(v){var d=v.replace(/\D+/g,'');if(d.charAt(0)==='0')d='62'+d.slice(1);else if(d.charAt(0)==='8')d='62'+d;return /^62[1-9][0-9]{7,12}$/.test(d);}
    opener.addEventListener('click',function(){dlg.showModal();});
    dlg.querySelectorAll('[data-od3-close]').forEach(function(b){b.addEventListener('click',function(){dlg.close();});});
    dlg.addEventListener('close',function(){opener.focus();});
    form.addEventListener('submit',function(e){
        e.preventDefault();
        var errs=[];
        if(!form.confirm.checked)errs.push('Centang konfirmasi bahwa mutasi rekening sudah dicocokkan sebelum menandai lunas.');
        if(notify.checked&&!waValid(waInput.value))errs.push('Nomor WhatsApp client tidak valid. Gunakan format 08xx atau 628xx (10–15 digit).');
        if(errs.length){showErrors(errs);return;}
        showErrors([]);
        // Tab WhatsApp dibuka saat klik (agar tidak diblokir), lalu diarahkan setelah server sukses.
        var tab=notify.checked?window.open('','_blank'):null;
        if(tab){try{tab.opener=null;tab.document.title='Membuka WhatsApp…';tab.document.body.innerHTML='<p style="font:16px system-ui;padding:24px;color:#05523d">Menandai invoice lunas dan menyiapkan pesan WhatsApp…</p>';}catch(x){}}
        submit.disabled=true;submit.setAttribute('aria-busy','true');label.textContent='Memproses…';
        fetch(form.action,{method:'POST',body:new FormData(form),credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}})
            .then(function(r){return r.json().catch(function(){return {ok:false,errors:{x:['Respons server tidak valid. Muat ulang halaman lalu coba lagi.']}};});})
            .then(function(res){
                if(res.ok){if(tab&&res.wa_url)tab.location.href=res.wa_url;else if(tab)tab.close();window.location.href=res.redirect;return;}
                if(tab)tab.close();
                var list=[];Object.keys(res.errors||{}).forEach(function(k){list=list.concat(res.errors[k]);});showErrors(list.length?list:['Gagal menandai lunas.']);
                submit.disabled=false;submit.removeAttribute('aria-busy');sync();
            })
            .catch(function(){if(tab)tab.close();showErrors(['Koneksi gagal. Coba lagi.']);submit.disabled=false;submit.removeAttribute('aria-busy');sync();});
    });
    <?=$reopen?'dlg.showModal();':''?>
})();
</script>
