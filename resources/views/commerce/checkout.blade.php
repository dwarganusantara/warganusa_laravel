<?php
$isPromo=isset($package->promo_months);
$title='Checkout'; $bodyClass='checkout-page'.($isPromo?' promo-checkout':''); $customHead=TRUE;
echo view('commerce._header', compact('title','settings','bodyClass','customHead'))->render();
$rp=static function($value): string { return 'Rp'.number_format((float)$value,0,',','.'); };
$svg=static function(string $d): string { return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>'; };
$ic=[
    'user'=>'<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="7.5" r="4.5" fill="currentColor"/><path d="M3 21.5a9 9 0 0 1 18 0Z" fill="currentColor"/></svg>',
    'mail'=>'<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 6a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2Zm2.4.2L12 12l7.6-5.8" fill="currentColor" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/></svg>',
    'wa'=>'<svg class="icon" viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3Zm0 23.6a10.6 10.6 0 0 1-5.4-1.5l-.4-.2-3.9 1 1-3.8-.2-.4A10.6 10.6 0 1 1 16 26.6Zm5.8-7.9c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7 0a8.7 8.7 0 0 1-4.3-3.8c-.3-.6.3-.5.9-1.7.1-.2 0-.4 0-.5l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.6 3.6 0 0 0-1.1 2.7 6.3 6.3 0 0 0 1.3 3.3 14.4 14.4 0 0 0 5.5 4.9c2 .9 2.9 1 3.9.8a3.4 3.4 0 0 0 2.2-1.6 2.8 2.8 0 0 0 .2-1.6c-.1-.2-.3-.3-.6-.4Z" fill="currentColor"/></svg>',
    'org'=>'<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21V9l6-3V3h6v3l6 3v12h-7v-5h-4v5Z" fill="currentColor"/><path d="M7 11h2M15 11h2M7 15h2M15 15h2M11 8h2" stroke="#fff" stroke-width="1.6"/></svg>',
    'pin'=>'<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a8 8 0 0 1 8 8c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 8-8Z" fill="currentColor"/><circle cx="12" cy="10" r="3" fill="#fff"/></svg>',
    'note'=>'<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="3.5" width="16" height="18" rx="2.5" fill="currentColor"/><path d="M9 3.5V2h6v1.5M8 10h8M8 14h8M8 18h5" stroke="#fff" stroke-width="1.7" stroke-linecap="round"/></svg>',
    'cart'=>'<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M1.5 3h3.2l2.6 12.2a2 2 0 0 0 2 1.6h8.4a2 2 0 0 0 1.9-1.5L22 7H6" fill="currentColor" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><circle cx="9.5" cy="20.5" r="1.8" fill="currentColor"/><circle cx="18" cy="20.5" r="1.8" fill="currentColor"/></svg>',
    'doc'=>'<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 2h9.5L20 7.5V22H5Z" fill="currentColor"/><path d="M14 2v6h6M8.5 12h7M8.5 16h7" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/></svg>',
    'tag'=>'<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 11.5V3.5a1 1 0 0 1 1-1h8l10 10-9 9Z" fill="currentColor"/><circle cx="7.5" cy="7.5" r="1.8" fill="#fff"/></svg>',
    'gift'=>'<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 8h18v4H3ZM4.5 12h15v9h-15Z" fill="currentColor"/><path d="M12 8v13M12 8C10 4 6.5 4 6.5 6.2S10 8 12 8Zm0 0c2-4 5.5-4 5.5-1.8S14 8 12 8Z" stroke="#fff" stroke-width="1.5" fill="none"/></svg>',
    'wallet'=>'<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7.5A2.5 2.5 0 0 1 5.5 5H18l-2-2.5L5 5" fill="none" stroke="currentColor" stroke-width="1.8"/><rect x="2.5" y="6" width="19" height="15" rx="2.5" fill="currentColor"/><rect x="14.5" y="11" width="7" height="5" rx="1.5" fill="#fff"/><circle cx="17" cy="13.5" r="1" fill="currentColor"/></svg>',
    'send'=>'<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 2 2 10.5l7 2.5 2.5 7.5L22 2Z" fill="currentColor"/><path d="m9 13 6.5-6" stroke="#f47b20" stroke-width="1.6"/></svg>',
    'info'=>$svg('<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5h.01"/>'),
    'check'=>$svg('<path d="m5 12.5 4.5 4.5L19 7"/>'),
    'globe'=>$svg('<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18"/>'),
    'school'=>'<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 1.5 8.5 12 14l10.5-5.5Z" fill="currentColor"/><path d="M5.5 11v5c0 1.8 3 3.5 6.5 3.5s6.5-1.7 6.5-3.5v-5L12 14.5Z" fill="currentColor" opacity=".75"/><path d="M21 9v6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>',
    'gate'=>'<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V9a8 8 0 0 1 16 0v12h-4v-8a4 4 0 0 0-8 0v8Z" fill="currentColor"/><path d="M12 4.5v3M10.5 6h3" stroke="#fff" stroke-width="1.5" stroke-linecap="round"/></svg>',
];
// Strip "Produk Unggulan"; kartu sisi kiri/kanan ada di commerce/_showcase. Produk tanpa halaman detail tidak diberi tautan.
$featured=[
    ['rt-rw','RT Digital','green',icon('home')],['tpu','TPU Digital','green',$ic['gate']],['digital-warung','Warung Digital','orange',$ic['cart']],
    ['klinik-hewan','My Vets','purple',icon('paw')],[NULL,'Sekolah Nusa','blue',$ic['school']],['aplikasi-pajak-ku','Pajak Ku','teal',$ic['doc']],
];
$productIcon=['rt-rw'=>icon('home'),'tpu'=>$ic['gate'],'digital-warung'=>icon('store'),'klinik-hewan'=>icon('paw'),'kalkulator-pajak'=>icon('calculator'),'aplikasi-pajak-ku'=>$ic['doc']][$product->slug]??icon('grid');
$field=static function(string $label,string $icon,string $input,bool $required=FALSE,string $class='',string $hint=''): string {
    return '<label class="co-field '.$class.'"><span class="co-label">'.$icon.'<span>'.$label.($hint!==''?' <small>'.$hint.'</small>':'').($required?'<i>*</i>':'').'</span></span>'.$input.'</label>';
};
// Label & contoh isian field organisasi/catatan menyesuaikan produk yang dipesan.
$orgCopy=[
    'rt-rw'=>['Nama RT / RW / Perumahan','Contoh: RT 009 RW 008 Griya Asri','Contoh: Jumlah warga ±250 KK, butuh instalasi & pelatihan.'],
    'tpu'=>['Nama TPU / Pengelola Makam','Contoh: TPU Sirnaraga','Contoh: ±1.200 makam, butuh migrasi data & pelatihan petugas.'],
    'digital-warung'=>['Nama Warung / Toko','Contoh: Warung Bu Sri','Contoh: 2 kasir, ±300 jenis barang, butuh printer struk.'],
    'klinik-hewan'=>['Nama Klinik / Pet Shop','Contoh: Klinik Hewan Sehat Satwa','Contoh: 2 dokter, ada grooming & penitipan hewan.'],
    'sekolah-nusa'=>['Nama Sekolah / Yayasan','Contoh: SD Negeri 1 Bandung','Contoh: ±400 siswa, butuh modul absensi & SPP.'],
    'aplikasi-pajak-ku'=>['Nama Usaha / Perusahaan','Opsional, kosongkan jika perorangan','Contoh: Lapor SPT tahunan pribadi & usaha.'],
    'kalkulator-pajak'=>['Nama Usaha / Perusahaan','Opsional, kosongkan jika perorangan','Contoh: Hitung PPh 21 untuk 15 karyawan.'],
];
$orgDefault=['Nama Instansi / Usaha','Opsional, contoh: Toko Maju Jaya / RT 009 / SDN 1','Contoh: Jumlah pengguna, kebutuhan instalasi & pelatihan.'];
[$orgLabel,$orgHint,$notesHint]=$orgCopy[$product->slug]??$orgDefault;

$cities=config('dwn.indonesia_cities')?:[];
?>
<div class="co-shell">
<header class="co-top">
    <a class="co-brand" href="<?=e(app_url())?>"><img src="<?=e(asset_url('assets/dwn-emblem.png'))?>" width="110" height="88" alt=""><span><b>Digital Warga<br>Nusantara</b><small><?=e($settings['tagline']??'Teknologi untuk Masyarakat yang Lebih Baik')?></small></span></a>
    <div class="co-hero">
        <span class="co-ribbon">Paket Promo Digitalisasi Masyarakat</span>
        <div class="co-hero-row">
            <span class="co-clip" aria-hidden="true"><i></i><i></i><i></i><em><?=$ic['check']?></em></span>
            <div>
                <h1>Pesan Sekarang,<span>Aktifkan Solusi Digital Anda!</span></h1>
                <p>Lengkapi data pemesanan, dapatkan invoice, dan aktivasi layanan dengan cepat, aman, dan mudah.</p>
            </div>
        </div>
    </div>
    <a class="co-site" href="<?=e(app_url())?>"><?=$ic['globe']?>warganusa.com</a>
</header>

<div class="co-stage">
    <?php echo view('commerce._showcase', ['side'=>'left','slots'=>['rt-rw','aplikasi-pajak-ku','sekolah-nusa']])->render(); ?>

    <form class="co-board" method="post" action="<?=e(app_url('checkout/create'))?>" data-submit-once>
        <span class="co-step">Langkah 1 dari 2</span>
        <?php if(form_errors()): ?><div class="commerce-alert error" role="alert"><b>Periksa kembali isian:</b><ul><?php foreach(form_error_list() as $message): ?><li><?=e($message)?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <?=csrf_field()?><input type="hidden" name="idempotency_key" value="<?=e($idempotency_key)?>">
        <section class="co-panel co-form">
            <h2><span class="co-h-ic"><?=$ic['user']?></span>Data Pemesan</h2>
            <div class="co-fields">
                <?=$field('Nama Penanggung Jawab',$ic['user'],'<input name="name" value="'.e(old('name')).'" required maxlength="150" autocomplete="name" placeholder="Contoh: Budi Santoso">',TRUE)?>
                <?=$field('Email Aktif',$ic['mail'],'<input type="email" name="email" value="'.e(old('email')).'" required maxlength="190" autocomplete="email" placeholder="contoh@email.com">',TRUE)?>
                <?=$field('Nomor WhatsApp',$ic['wa'],'<input name="wa_number" value="'.e(old('wa_number')).'" required placeholder="08xxxxxxxxxx" inputmode="tel" autocomplete="tel">',TRUE,'co-wa')?>
                <?=$field(e($orgLabel),$ic['org'],'<input name="organization" value="'.e(old('organization')).'" maxlength="190" placeholder="'.e($orgHint).'" autocomplete="organization">',FALSE,'co-org')?>
                <?=$field('Kota / Wilayah',$ic['pin'],'<span class="co-select"><input name="city" value="'.e(old('city')).'" required maxlength="120" placeholder="Pilih atau ketik Kota / Wilayah" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="co-cities" aria-autocomplete="list">'.icon('chevron').'<ul class="co-dd" id="co-cities" role="listbox" hidden>'.implode('',array_map(static function($city){ return '<li role="option" data-value="'.e($city[0]).'">'.e($city[0]).'<small>'.e($city[1]).'</small></li>'; },$cities)).'</ul></span>',TRUE,'co-city')?>
                <?php if(isset($package->promo_slug)): ?>
                <input type="hidden" name="product" value="<?=e($product->slug)?>">
                <?php else: ?>
                <?=$field('Produk',icon('layers'),'<span class="co-select"><select name="product" required>'.implode('',array_map(static function($item) use($product){ return '<option value="'.e($item->slug).'"'.($item->id===$product->id?' selected':'').'>'.e($item->name).'</option>'; },$products)).'</select>'.icon('chevron').'</span>',TRUE)?>
                <?php endif; ?>
                <input type="hidden" name="package" value="<?=e($package->slug)?>">
                <?=$field('Catatan Kebutuhan',$ic['note'],'<textarea name="notes" rows="3" maxlength="1000" placeholder="'.e($notesHint).'">'.e(old('notes')).'</textarea>',FALSE,'co-wide','(Opsional)')?>
            </div>
            <label class="co-consent"><input type="checkbox" name="consent" value="1" required><span class="co-box" aria-hidden="true"><?=$ic['check']?></span><span>Saya menyetujui <b>syarat layanan</b>, <b>kebijakan privasi</b>, dan <b>ketentuan penggunaan</b> Digital Warga Nusantara.</span></label>
        </section>

        <aside class="co-panel co-summary">
            <h2><span class="co-h-ic"><?=$ic['cart']?></span>Ringkasan Pesanan</h2>
            <div class="co-prod"><span class="co-prod-ic"><?=$productIcon?></span><div><b><?=e($product->name)?></b><small>Paket: <?=e($package->name)?></small></div></div>
            <dl>
                <div><dt><?=$ic['doc']?>Metode</dt><dd><span class="co-pill">Transfer Bank Manual</span></dd></div>
                <?php if($isPromo): ?>
                <div><dt><?=$ic['tag']?>Harga Reguler</dt><dd><s><?=$rp($package->regular_price)?></s> / bulan</dd></div>
                <div><dt><?=$ic['gift']?>Harga Promo</dt><dd><span class="co-pill co-pill-gold"><b><?=$rp($package->price)?></b> / bulan</span></dd></div>
                <?php endif; ?>
            </dl>
            <div class="co-total"><span><?=$ic['wallet']?><?=$isPromo?'Tagihan Bulan Pertama':'Total Tagihan'?></span><strong><?=$rp($package->price)?></strong></div>
            <?php if($isPromo): ?><p class="co-note"><?=$ic['info']?><span>Tarif promo berlaku untuk <?=(int)$package->promo_months?> bulan pertama sejak aktivasi. Tagihan ini mencakup 1 bulan layanan.</span></p><?php endif; ?>
            <button class="co-submit" type="submit"><?=$ic['send']?><span>Buat Pesanan &amp; Kirim Invoice</span></button>
        </aside>
        <?php if($isPromo): ?>
        <div class="co-mobile-showcase" hidden>
            <span class="co-mobile-showcase-tag">Produk Unggulan Warganusa</span>
            <?php echo view('commerce._showcase', [
                'side'=>'mobile',
                'slots'=>['rt-rw','aplikasi-pajak-ku','sekolah-nusa','digital-warung','klinik-hewan','tpu'],
            ])->render(); ?>
        </div>
        <?php endif; ?>
    </form>

    <?php echo view('commerce._showcase', ['side'=>'right','slots'=>['klinik-hewan','digital-warung','tpu']])->render(); ?>
</div>

<section class="co-bottom">
    <ul class="co-trust">
        <li><span class="co-trust-ic co-g"><?=icon('shield')?></span><div><b>Checkout Aman</b><small>Data tersimpan &amp; terlindungi</small></div></li>
        <li><span class="co-trust-ic co-y"><?=icon('bolt')?></span><div><b>Proses Cepat</b><small>Invoice otomatis ke email</small></div></li>
        <li><span class="co-trust-ic co-o"><?=icon('support')?></span><div><b>Dukungan Tim</b><small>Siap membantu Anda</small></div></li>
    </ul>
    <div class="co-featured">
        <span class="co-featured-tag">Produk Unggulan Warganusa</span>
        <ul><?php foreach($featured as [$slug,$label,$tone,$iconSvg]): $tag=$slug?'a':'span'; ?><li><<?=$tag?> class="co-feat"<?=$slug?' href="'.e(app_url('produk/'.$slug)).'"':''?>><span class="co-feat-ic co-tone-<?=$tone?>"><?=$iconSvg?></span><b><?=e($label)?></b></<?=$tag?>></li><?php endforeach; ?></ul>
    </div>
</section>
</div>
<script type="application/json" id="co-org-copy"><?=json_encode(['map'=>$orgCopy,'default'=>$orgDefault],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE)?></script>
<script>(function(){var s=document.querySelector('select[name=product]');if(!s)return;var c=JSON.parse(document.getElementById('co-org-copy').textContent),l=document.querySelector('.co-org .co-label > span'),o=document.querySelector('[name=organization]'),n=document.querySelector('[name=notes]');s.addEventListener('change',function(){var t=c.map[s.value]||c.default;l.textContent=t[0];o.placeholder=t[1];n.placeholder=t[2];});})();</script>
<script>(function(){
var c=document.querySelector('[name=city]'),l=document.getElementById('co-cities');if(!c||!l)return;
var items=[].slice.call(l.children),act=-1,showAll=false;
items.forEach(function(li){li._s=(li.dataset.value+' '+li.lastChild.textContent).toLowerCase();});
function vis(){return items.filter(function(li){return !li.hidden;});}
function mark(i){var v=vis();items.forEach(function(li){li.classList.remove('is-active');});act=i;if(v[i]){v[i].classList.add('is-active');v[i].scrollIntoView({block:'nearest'});}}
function filter(){var w=showAll?[]:c.value.trim().toLowerCase().split(/\s+/).filter(Boolean),n=0;items.forEach(function(li){li.hidden=!w.every(function(x){return li._s.indexOf(x)>=0;});if(!li.hidden)n++;});return n;}
function open(all){showAll=all;if(!filter()){close();return;}l.hidden=false;c.setAttribute('aria-expanded','true');mark(-1);}
function close(){l.hidden=true;c.setAttribute('aria-expanded','false');act=-1;}
function pick(li){c.value=li.dataset.value;close();}
c.addEventListener('click',function(){l.hidden?open(true):close();});
c.addEventListener('input',function(){open(false);});
c.addEventListener('keydown',function(e){var v=vis();
 if(e.key==='ArrowDown'){e.preventDefault();if(l.hidden)open(true);else mark(Math.min(act+1,v.length-1));}
 else if(e.key==='ArrowUp'){e.preventDefault();mark(Math.max(act-1,0));}
 else if(e.key==='Enter'&&!l.hidden&&v[act]){e.preventDefault();pick(v[act]);}
 else if(e.key==='Escape'||e.key==='Tab'){close();}});
l.addEventListener('mousedown',function(e){e.preventDefault();var li=e.target.closest('li');if(li)pick(li);});
c.addEventListener('blur',close);
})();</script>
<script>document.querySelector('[data-submit-once]').addEventListener('submit',function(){var b=this.querySelector('button[type=submit]');b.disabled=true;b.querySelector('span').textContent='Menyimpan pesanan…'});</script>
<?php echo view('commerce._footer')->render(); ?>
