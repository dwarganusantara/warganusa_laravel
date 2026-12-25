<?php
$lines=config('dwn.title_lines')[$page->title]??NULL;
// Product pages must keep their own slug-specific visual. A generic image
// saved on the content record must not make RT/RW and TPU look identical.
// Produk baru tanpa ilustrasi bawaan memakai gambar unggahannya sendiri.
$heroSlot=config('dwn.hero_art')[$page->slug]??NULL;
$heroImage=$page->type==='product'&&$heroSlot ? NULL : $page->image;
$heroSetting=['tentang-kami'=>'about_hero','harga'=>'pricing_hero'][$page->slug]??NULL;
// "Aplikasi Pajak Ku" tidak menjadi "Aplikasi Aplikasi Pajak Ku".
$heroLabel=config('dwn.labels')[$page->slug]??($page->type==='product'?(stripos($page->title,'Aplikasi')===0?$page->title:'Aplikasi '.$page->title):'Digital Warga Nusantara');
$showcase=$page->type==='product'?(config('dwn.product_showcase')[$page->slug]??NULL):NULL;
?>
<section class="premium-hero <?=$page->slug==='beranda'?'hero-home':''?> <?=$page->slug==='tentang-kami'?'hero-about':''?> <?=$page->slug==='keunggulan'?'hero-benefits':''?> <?=$page->type==='product'?'hero-product':''?><?=$page->type==='product'&&!$heroSlot&&$page->image&&!$showcase?' hero-product-media':''?><?=$showcase?' hero-showcase':''?>">
    <?php if($showcase): ?>
    <?php $screen=$showcase['screen']??'dashboard'; $appMark=isset($showcase['app_icon'])?icon($showcase['app_icon']):brand_symbol(); ?>
    <div class="hero-art showcase-art showcase-<?=e($screen)?>" aria-hidden="true">
        <?php if(!empty($showcase['figure'])): ?><img class="showcase-figure" src="<?=e(asset_url($showcase['figure']))?>" alt="" decoding="async" fetchpriority="high">
        <?php elseif($page->image): ?><img class="showcase-people" src="<?=e(asset_url('storage/'.$page->image))?>" alt="" decoding="async" fetchpriority="high"><?php endif; ?>
        <div class="showcase-laptop">
            <div class="showcase-screen">
                <aside class="showcase-side"><b class="showcase-brand"><?=$appMark?><?=e($showcase['app'])?></b><?php foreach($showcase['menu'] as $i=>[$ic,$label]): ?><span class="<?=$i===0?'is-active':''?>"><?=icon($ic)?><?=e($label)?></span><?php endforeach; ?></aside>
                <?php if($screen==='stepper'): ?>
                <div class="showcase-main showcase-calc">
                    <strong class="showcase-calc-title"><?=e($showcase['title'])?></strong>
                    <ol class="showcase-numbered"><?php foreach($showcase['steps'] as $i=>$step): ?><li class="<?=$i===count($showcase['steps'])-1?'is-last':''?>"><span><?=$i+1?></span><?=e($step)?></li><?php endforeach; ?></ol>
                    <div class="showcase-calc-body">
                        <span class="showcase-tax"><b>TAX</b><i class="showcase-coins"></i><i class="showcase-calc-pad"><?=icon('calculator')?></i></span>
                        <span class="showcase-form"><i></i><i></i><i class="is-select"></i><i class="is-select"></i></span>
                    </div>
                </div>
                <?php else: ?>
                <div class="showcase-main">
                    <div class="showcase-welcome"><small><?=e($showcase['welcome'][0])?></small><strong><?=e($showcase['welcome'][1])?></strong><p><?=e($showcase['welcome'][2])?></p><span class="showcase-doc"><?=icon('file')?><b>SPT</b><i><?=icon('check')?></i></span></div>
                    <div class="showcase-status"><b><?=e($showcase['status'])?></b><ol><?php foreach($showcase['steps'] as $i=>$step): ?><li class="<?=$i<$showcase['done']?'is-done':($i===$showcase['done']?'is-current':'')?>"><span><?=$i<$showcase['done']?icon('check'):($i===$showcase['done']?'•••':icon('check'))?></span><?=e($step)?></li><?php endforeach; ?></ol></div>
                </div>
                <?php endif; ?>
            </div>
            <i class="showcase-base"></i>
        </div>
        <div class="showcase-phone">
            <small class="showcase-phone-bar">9:41</small>
            <?php if(($showcase['phone_type']??'upload')==='summary'): ?>
            <b class="showcase-phone-app"><?=$appMark?><?=e($showcase['app'])?></b>
            <b class="showcase-phone-summary"><?=e($showcase['phone'][0])?></b>
            <span class="showcase-phone-ok"><?=icon('check')?></span>
            <span class="showcase-phone-pill"><?=e($showcase['phone'][1])?></span>
            <?php for($i=0;$i<$showcase['phone'][2];$i++): ?><span class="showcase-phone-line"><?=icon('check')?><i></i></span><?php endfor; ?>
            <?php else: ?>
            <b class="showcase-phone-title"><?=icon('arrow')?><?=e($showcase['phone'][0])?></b>
            <span class="showcase-drop"><?=icon('download')?><?=e($showcase['phone'][1])?></span>
            <?php foreach($showcase['phone'][2] as $type): ?><span class="showcase-file"><?=icon('file')?><?=e($type)?></span><?php endforeach; ?>
            <span class="showcase-upload"><?=e($showcase['phone'][3])?></span>
            <?php endif; ?>
        </div>
    </div>
    <?php else: ?>
    <?php if($page->slug==='keunggulan'): ?>
    <div class="benefits-hero-visual" aria-hidden="true"><img src="<?=e(asset_url('assets/benefits-hero-v2.png'))?>" width="1632" height="964" alt="" decoding="async" fetchpriority="high"></div>
    <?php elseif($page->slug==='tentang-kami'): ?>
    <div class="hero-art about-digital-hero-art" aria-hidden="true">
        <img src="<?=e(asset_url('assets/about-hero-digital-v1.webp'))?>" width="1500" height="849" alt="" decoding="async" fetchpriority="high">
        <span class="about-center-glow"></span>
        <img class="about-center-brand" src="<?=e(asset_url('assets/dwh-emblem-3d-transparent-v1.webp'))?>" width="700" height="467" alt="" decoding="async" fetchpriority="high">
    <div class="about-digital-labels" aria-hidden="true">
        <span class="about-label-rtrw"><?=icon('users')?><b>RT/RW</b><small>Komunitas</small></span>
        <span class="about-label-tpu"><?=icon('pin')?><b>TPU</b><small>Pemakaman</small></span>
        <span class="about-label-tax"><?=icon('file')?><b>Pajak Ku</b><small>Layanan Pajak</small></span>
        <span class="about-label-shop"><?=icon('store')?><b>Warung</b><small>Usaha Warga</small></span>
        <span class="about-label-calc"><?=icon('calculator')?><b>Kalkulator</b><small>Pajak</small></span>
        <span class="about-label-service"><?=icon('home')?><b>Layanan</b><small>Masyarakat</small></span>
        <span class="about-label-vet"><?=icon('paw')?><b>My Vets</b><small>Klinik Hewan</small></span>
    </div>
    </div>
    <?php elseif($page->slug==='harga'&&($pricingView??'')==='promo'): ?>
    <div class="hero-art promo-hero-art" aria-hidden="true"><img src="<?=versioned_asset('assets/promo/paket-hero.jpg')?>" width="579" height="330" alt="" decoding="async" fetchpriority="high"></div>
    <?php elseif($page->slug==='harga'): ?>
    <div class="hero-art promo-hero-art paket-hero-art" aria-hidden="true"><img src="<?=versioned_asset('assets/promo/paket-hero.jpg')?>" width="592" height="280" alt="" decoding="async" fetchpriority="high"></div>
    <?php elseif($page->slug==='rt-rw'): ?>
    <?=art($heroSlot,['class'=>'hero-art','eager'=>TRUE])?>
    <div class="rtrw-responsive-visual" aria-hidden="true"><img src="<?=versioned_asset('assets/mockups/rt-rw-visual.webp')?>" width="1010" height="624" alt="" decoding="async" fetchpriority="high"></div>
    <?php elseif($page->slug==='tpu'): ?>
    <?=art($heroSlot,['class'=>'hero-art','eager'=>TRUE])?>
    <div class="tpu-responsive-visual" aria-hidden="true"><img src="<?=versioned_asset('assets/mockups/tpu-visual.webp')?>" width="1010" height="624" alt="" decoding="async" fetchpriority="high"></div>
    <?php else: ?><?=$page->type==='product'&&!$heroSlot?product_art($page,'detail','hero-art','',FALSE):art($heroSlot??'home',['image'=>$heroImage,'class'=>'hero-art','eager'=>TRUE])?><?php endif; ?>
    <?php endif; ?>
    <div class="hero-light" aria-hidden="true"></div>
    <div class="wrap hero-inner">
        <div class="hero-copy">
            <span class="eyebrow eyebrow-pill"><?=$page->slug==='demo'?icon('play'):''?><?php if($page->slug==='tentang-kami'): ?><?=e($settings['about_hero_label'])?><?php else: ?><?=e($heroSetting?$settings[$heroSetting.'_label']:$heroLabel)?><?php endif; ?></span>
            <h1><?php if($page->slug==='keunggulan'): ?><span class="kg-dt"><span class="benefits-title-line">Mengapa Memilih</span><br><em><span class="benefits-title-line">Digital Warga</span><br>Nusantara?</em></span><span class="kg-mo">Mengapa<br><em>Memilih Kami?</em></span><?php elseif($heroSetting): $heroTitle=array_map('trim',explode('|',$settings[$heroSetting.'_title'],2));
                // *kata* = aksen emas di dalam baris; bila dipakai, baris kedua tidak lagi diberi warna aksen.
                $inlineAccent=strpos($heroTitle[0],'*')!==false;
                $accent=static function(string $text): string { return preg_replace('/\*(.+?)\*/u','<em class="hero-inline-accent">$1</em>',e($text)); }; ?><?=$accent($heroTitle[0])?><?php if(isset($heroTitle[1])): ?><br><?=$inlineAccent?'<span class="hero-plain-line">'.e($heroTitle[1]).'</span>':'<em>'.($page->slug==='tentang-kami'&&preg_match('/^(\S+\s+\S+)(\s.+)$/u',$heroTitle[1],$tm)?e($tm[1]).'<span class="cp-title-rest">'.e($tm[2]).'</span>':($page->slug==='harga'&&preg_match('/^(.+?\s)(\S+\s+\S+)$/u',$heroTitle[1],$tm)?'<span class="pr-title-lead">'.e($tm[1]).'</span>'.e($tm[2]):e($heroTitle[1]))).'</em>'?><?php endif; ?><?php elseif($lines): ?><?=e($lines[0])?><br><em><?=e($lines[1])?></em><?php elseif($page->slug==='aplikasi-pajak-ku'&&preg_match('/^(Aplikasi\s+)(.+)$/iu',$page->title,$tm)): ?><span class="pk-pre"><?=e($tm[1])?></span><?=e($tm[2])?><?php else: ?><?=e($page->title)?><?php endif; ?></h1>
            <?php if($page->type==='product'): ?>
                <h2><?=e($page->subtitle)?></h2>
                <p><?php if($page->slug==='digital-warung'): ?><span class="dw-d"><?=e($page->body)?></span><span class="dw-m">Atur stok, catat penjualan, dan layani pelanggan dalam satu aplikasi.</span><?php else: ?><?=e($page->body)?><?php endif; ?></p>
                <?php
                // Digital Warung (HP/tablet): ikon berwarna + label ringkas per fitur.
                $dwFeature=static function(string $feature): array {
                    $f=mb_strtolower($feature);
                    $svg=static function(string $d): string { return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$d.'</svg>'; };
                    if(strpos($f,'stok')!==false) return ['box',$svg('<path d="M21 8 12 3 3 8v8l9 5 9-5Z"/><path d="m3 8 9 5 9-5M12 13v8"/>'),'Stok barang'];
                    if(strpos($f,'penjualan')!==false) return ['cart',$svg('<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.6 12.4a2 2 0 0 0 2 1.6h8.2a2 2 0 0 0 2-1.5L22 7H6"/>'),'Penjualan otomatis'];
                    if(strpos($f,'harga')!==false) return ['tag',$svg('<path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="8" cy="8" r="1.6"/>'),'Produk &amp; harga'];
                    if(strpos($f,'laporan')!==false||strpos($f,'untung')!==false) return ['chart',icon('chart'),'Laporan untung'];
                    if(strpos($f,'pelanggan')!==false||strpos($f,'chat')!==false) return ['chat',icon('chat'),'Chat pelanggan'];
                    if(strpos($f,'web')!==false||strpos($f,'mobile')!==false) return ['device',icon('monitor'),'Web &amp; mobile'];
                    return ['chart',icon('check'),e($feature)];
                }; ?>
                <?php $myVetsIcons=['calendar','file','shield','clipboard','star','store'];
                // Kalkulator Pajak: ikon per fitur ditebak dari teksnya (mockup mobile).
                $kalkIcon=static function(string $feature): string {
                    $f=mb_strtolower($feature);
                    if(strpos($f,'profil')!==false) return icon('users');
                    if(strpos($f,'penghasilan')!==false) return icon('wallet');
                    if(strpos($f,'kredit')!==false) return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="8" cy="8" r="1.6"/></svg>';
                    if(strpos($f,'ringkasan')!==false||strpos($f,'hasil')!==false) return icon('file');
                    if(strpos($f,'laporan')!==false||strpos($f,'riwayat')!==false) return icon('chart');
                    return icon('check');
                }; ?>
                <ul class="check-list"<?=$page->slug==='klinik-hewan'?' id="myvets-features"':''?>><?php foreach($page->features??[] as $featureIndex=>$feature): ?><li><?=$page->slug==='kalkulator-pajak'?$kalkIcon($feature):icon($page->slug==='klinik-hewan'?($myVetsIcons[$featureIndex]??'check'):'check')?><?php if($page->slug==='aplikasi-pajak-ku'): $ft=mb_strtolower($feature); ?><span class="pk-ic" aria-hidden="true"><?php if(strpos($ft,'whatsapp')!==false): ?><svg class="icon" viewBox="0 0 32 32"><path d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3Zm0 23.6a10.6 10.6 0 0 1-5.4-1.5l-.4-.2-3.9 1 1-3.8-.2-.4A10.6 10.6 0 1 1 16 26.6Zm5.8-7.9c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7 0a8.7 8.7 0 0 1-4.3-3.8c-.3-.6.3-.5.9-1.7.1-.2 0-.4 0-.5l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.6 3.6 0 0 0-1.1 2.7 6.3 6.3 0 0 0 1.3 3.3 14.4 14.4 0 0 0 5.5 4.9c2 .9 2.9 1 3.9.8a3.4 3.4 0 0 0 2.2-1.6 2.8 2.8 0 0 0 .2-1.6c-.1-.2-.3-.3-.6-.4Z" fill="currentColor"/></svg><?php elseif(strpos($ft,'bayar')!==false): ?><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19M6.5 15h4"/></svg><?php elseif(strpos($ft,'pantau')!==false||strpos($ft,'status')!==false): ?><?=icon('chart')?><?php else: ?><?=icon('file')?><?php endif; ?></span><?php endif; ?><?php if($page->slug==='digital-warung'): [$dwTone,$dwIcon,$dwShort]=$dwFeature($feature); ?><span class="dw-ic dw-ic-<?=$dwTone?>" aria-hidden="true"><?=$dwIcon?></span><span class="dw-d"><?=e($feature)?></span><span class="dw-m"><?=$dwShort?></span><?php else: ?><?=e($feature)?><?php endif; ?></li><?php endforeach; ?></ul>
                <div class="actions"><?php if(trim((string)$page->url)!==''): ?><a class="btn" href="<?=e($page->url)?>" target="_blank" rel="noopener"><?=icon('play')?><?php if($page->slug==='digital-warung'): ?><span class="dw-d"><?=e($page->label ?: 'Buka Demo Aplikasi')?></span><span class="dw-m">Buka Demo</span><?php else: ?><?=e($page->label ?: 'Buka Demo Aplikasi')?><?php endif; ?></a><?php endif; ?><a class="btn btn-outline" href="<?=e(page_url('kontak',['product'=>$page->title]))?>"><?php if($page->slug==='digital-warung'): ?><span class="dw-m dw-btn-ic"><?=icon('chat')?></span><span class="dw-d">Konsultasi Produk</span><span class="dw-m">Konsultasi</span><span class="dw-d"> <?=icon('arrow')?></span><?php else: ?>Konsultasi Produk <?=icon('arrow')?><?php endif; ?></a></div>
            <?php elseif($page->slug==='beranda'): ?>
                <h2 class="hero-tagline"><?=e($settings['home_hero_subtitle'])?></h2>
                <p><?=e($page->body)?></p>
                <div class="actions">
                    <a class="btn" href="<?=e(page_url('produk'))?>">Lihat Produk<?=icon('arrow')?></a>
                    <a class="btn btn-outline" href="<?=e(page_url('kontak'))?>"><?=icon('chat')?>Konsultasi Sekarang</a>
                </div>
            <?php elseif($page->slug==='tentang-kami'): $companyDocument=company_profile_document($settings); ?>
                <p class="about-hero-text"><?=e($settings['about_hero_text'])?></p>
                <i class="about-ornament" aria-hidden="true"></i>
                <div class="actions about-hero-actions">
                    <?php if($companyDocument['exists']): ?>
                    <?php $docMeta='PDF · '.number_format($companyDocument['size']/1024/1024,1,',','.').' MB · Gratis'; ?>
                    <a class="btn btn-gold about-hero-download" href="<?=e($companyDocument['url'])?>" aria-label="Download Company Profile (<?=e($docMeta)?>)"><span class="about-dl-ic" aria-hidden="true"><?=icon('download')?></span><span class="about-dl-txt"><span class="cp-d about-dl-label">Download Company Profile</span><span class="cp-m">Unduh Profil</span><span class="cp-d about-dl-meta"><?=e($docMeta)?></span></span></a>
                    <?php endif; ?>
                    <a class="btn btn-outline about-hero-contact" href="<?=e(page_url('kontak'))?>"><?=icon('chat')?>Hubungi Kami</a>
                </div>
            <?php else: ?>
                <p><?=$page->slug==='keunggulan'?'<span class="kg-desk">Teknologi praktis untuk masyarakat, usaha, dan berbagai layanan.</span><span class="kg-tab">Teknologi praktis untuk komunitas, usaha, dan instansi.</span><span class="kg-mo">Praktis, aman, dan mudah digunakan.</span>':($page->slug==='harga'&&($pricingView??'regular')!=='promo'?'<span class="pr-d">'.e($page->body).'</span><span class="pr-m">Pilih layanan sesuai kebutuhan Anda.</span>':e($page->body))?></p>
                <?php if($page->slug==='kontak'): ?>
                <div class="contact-highlights">
                    <?php foreach([['clock','Respon Cepat','Tim kami siap membantu'],['shield','Solusi Terbaik','Sesuai kebutuhan Anda'],['chat','Gratis Konsultasi','Tanpa biaya, tanpa komitmen']] as [$icon,$title,$text]): ?>
                    <div><span class="icon-bubble tone-4"><?=icon($icon)?></span><span><b><?=e($title)?></b><small><?=e($text)?></small></span></div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>
