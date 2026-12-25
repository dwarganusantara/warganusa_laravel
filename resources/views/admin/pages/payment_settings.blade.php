<?php
$svg=static function(string $d): string { return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>'; };
$ic=[
    'bank'=>$svg('<path d="m3 9 9-6 9 6M4 9h16M5 9v9M9.5 9v9M14.5 9v9M19 9v9M3 21h18M3 18h18"/>'),
    'wallet'=>$svg('<path d="M4 7a2 2 0 0 1 2-2h12v3"/><rect x="3" y="7" width="18" height="13" rx="2.5"/><path d="M21 11h-4a2 2 0 0 0 0 4h4"/>'),
    'user'=>$svg('<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>'),
    'card'=>$svg('<rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19M6.5 15h4"/>'),
    'save'=>$svg('<path d="M5 3h11l3 3v15H5z"/><path d="M8 3v5h7V3M8 21v-7h8v7"/>'),
    'check'=>$svg('<path d="m5 12.5 4.5 4.5L19 7"/>'),
];
$bankField=static function(string $name,string $label,string $icon,string $value,array $attrs=[]): string {
    $extra=''; foreach($attrs as $k=>$v) $extra.=' '.$k.'="'.e($v).'"';
    return '<label class="ap-field"><span>'.$label.'</span><span class="ap-input">'.$icon.'<input name="'.$name.'" value="'.e($value).'" required'.$extra.'></span></label>';
};
$hasBank=!empty($bank);
?>
<section class="ap-hero">
    <div class="ap-hero-banner">
        <div class="ap-hero-heading">
            <span class="ap-hero-icon"><?=$ic['wallet']?></span>
            <div class="ap-hero-text">
                <span class="ap-eyebrow">Pembayaran Manual</span>
                <h1>Rekening Pembayaran</h1>
                <p>Pengaturan rekening untuk pembayaran manual (transfer bank).</p>
                <i class="ap-hero-line" aria-hidden="true"></i>
            </div>
        </div>
        <div class="ap-hero-art" aria-hidden="true">
            <span class="ap-art-leaf ap-art-leaf-left"></span>
            <span class="ap-art-leaf ap-art-leaf-right"></span>
            <span class="ap-art-bank"><i></i><i></i><i></i><i></i></span>
            <span class="ap-art-card"></span>
            <span class="ap-art-check"><?=$ic['check']?></span>
        </div>
    </div>
    <div class="ap-stats">
        <div class="ap-stat"><span class="ap-stat-ic"><?=$ic['bank']?></span><div><small>Rekening Aktif</small><b><?=e($hasBank?$bank->bank_name.' · '.$bank->account_no:'Belum diatur')?></b></div><?php if($hasBank): ?><em class="ap-stat-ok" aria-label="Aktif"><?=$ic['check']?></em><?php endif; ?></div>
    </div>
</section>

<form class="ap-panel ap-panel-deco" method="post" action="<?=e(app_url('admin/payment-settings'))?>" data-bank-form>
    <?=csrf_field()?>
    <header class="ap-panel-head"><span class="ap-head-ic"><?=$ic['bank']?></span><div><h2>Pengaturan Rekening Pembayaran</h2><p>Kelola informasi rekening bank yang digunakan untuk menerima pembayaran manual.</p></div></header>
    <div class="ap-bank-grid">
        <?=$bankField('bank_name','Nama bank',$ic['bank'],(string)old('bank_name',$bank->bank_name??''),['maxlength'=>'100','placeholder'=>'Contoh: BCA','autocomplete'=>'organization'])?>
        <?=$bankField('account_holder','Nama pemilik rekening',$ic['user'],(string)old('account_holder',$bank->account_holder??''),['maxlength'=>'150','placeholder'=>'Nama sesuai buku tabungan','autocomplete'=>'name'])?>
        <?=$bankField('account_no','Nomor rekening',$ic['card'],(string)old('account_no',$bank->account_no??''),['maxlength'=>'40','inputmode'=>'numeric','placeholder'=>'Contoh: 8800664447','autocomplete'=>'off','data-account-no'=>''])?>
    </div>
    <button class="ap-btn" type="submit"><?=$ic['save']?>Simpan Rekening Aktif</button>
</form>

<script>
(function(){
var form=document.querySelector('[data-bank-form]'),account=form&&form.querySelector('[data-account-no]');if(!form||!account)return;
function validateAccount(){var digits=account.value.replace(/\D/g,'');account.setCustomValidity(digits.length>=5&&digits.length<=40?'':'Nomor rekening harus berisi 5–40 digit.');return account.checkValidity()}
account.addEventListener('input',validateAccount);
form.addEventListener('submit',function(e){if(!validateAccount()){e.preventDefault();account.reportValidity();return}account.value=account.value.replace(/\D/g,'');var b=form.querySelector('.ap-btn');b.disabled=true;b.classList.add('is-saving');b.lastChild.nodeValue=' Menyimpan…'});
})();
</script>
