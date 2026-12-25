<?php
$nav=['beranda'=>'Beranda','tentang-kami'=>$settings['nav_company_label'],'produk'=>'Produk &amp; Demo','keunggulan'=>'Keunggulan','harga'=>$settings['nav_promo_label'],'kontak'=>'Kontak'];
?><!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#005c4b">
    <meta name="description" content="<?=e(str_limit($page->body ?: $settings['description'],155))?>">
    <title><?=e($page->slug==='beranda' ? $settings['brand'] : $page->title.' — '.$settings['brand'])?></title>
    <link rel="icon" href="<?=e(asset_url('assets/logo-mark-latest.png'))?>" type="image/png">
    <link rel="preload" href="<?=e(asset_url('assets/Inter.woff2'))?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?=versioned_asset('assets/premium.css')?>">
    <?php if($page->slug==='produk'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/demo.css')?>"><link rel="stylesheet" href="<?=versioned_asset('assets/products.css')?>"><?php endif; ?>
    <?php if($page->slug==='tentang-kami'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/about.css')?>"><?php endif; ?>
    <?php if($page->slug==='beranda'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/home.css')?>"><?php endif; ?>
    <?php if($page->slug==='beranda'&&!empty($homeVideos)): ?><link rel="stylesheet" href="<?=versioned_asset('assets/video-demo.css')?>"><script src="<?=versioned_asset('assets/video-demo.js')?>" defer></script><?php endif; ?>
    <?php if($page->slug==='harga'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/pricing.css')?>"><?php endif; ?>
    <?php if($page->slug==='kontak'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/contact.css')?>"><?php endif; ?>
    <?php if($page->slug==='keunggulan'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/benefits.css')?>"><?php endif; ?>
    <link rel="stylesheet" href="<?=versioned_asset('assets/responsive.css')?>">
    <?php if($page->slug==='beranda'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/home-mobile.css')?>"><?php endif; ?>
    <?php if($page->slug==='tentang-kami'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/about-mobile.css')?>"><?php endif; ?>
    <?php if($page->slug==='produk'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/products-mobile.css')?>"><?php endif; ?>
    <?php if($page->slug==='harga'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/pricing-mobile.css')?>"><?php endif; ?>
    <?php if($page->slug==='keunggulan'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/benefits-mobile.css')?>"><?php endif; ?>
    <?php if($page->slug==='kontak'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/contact-mobile.css')?>"><?php endif; ?>
    <?php if($page->slug==='aplikasi-pajak-ku'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/pajak-mobile.css')?>"><?php endif; ?>
    <?php if($page->slug==='digital-warung'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/warung-mobile.css')?>"><?php endif; ?>
    <?php if($page->slug==='klinik-hewan'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/myvets-responsive.css')?>"><?php endif; ?>
    <?php if($page->slug==='kalkulator-pajak'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/kalkulator-responsive.css')?>"><?php endif; ?>
    <?php if($page->slug==='rt-rw'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/rtrw-responsive.css')?>"><?php endif; ?>
    <?php if($page->slug==='tpu'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/tpu-responsive.css')?>"><?php endif; ?>
    <script src="<?=versioned_asset('assets/premium.js')?>" defer></script>
    <?php if($page->slug==='produk'||$page->slug==='demo'): ?><script src="<?=versioned_asset('assets/products.js')?>" defer></script><?php endif; ?>
    @include('frontend.premium.theme')
</head>
<body class="premium page-<?=e($page->slug)?>">
<a class="skip" href="#main">Lewati ke konten</a>
<div class="botanical botanical-left" aria-hidden="true"></div><div class="botanical botanical-right" aria-hidden="true"></div>
<header class="site-header">
    <div class="header-inner">
        <?=brand($settings)?>
        <?php if(in_array($page->slug,['beranda','tentang-kami','produk','harga','kontak','keunggulan'],TRUE)): ?><a class="header-wa" href="<?=e($wa)?>" target="_blank" rel="noopener" aria-label="Chat WhatsApp <?=e($phoneLabel)?>"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3Zm0 23.6a10.6 10.6 0 0 1-5.4-1.5l-.4-.2-3.9 1 1-3.8-.2-.4A10.6 10.6 0 1 1 16 26.6Zm5.8-7.9c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7 0a8.7 8.7 0 0 1-4.3-3.8c-.3-.6.3-.5.9-1.7.1-.2 0-.4 0-.5l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.6 3.6 0 0 0-1.1 2.7 6.3 6.3 0 0 0 1.3 3.3 14.4 14.4 0 0 0 5.5 4.9c2 .9 2.9 1 3.9.8a3.4 3.4 0 0 0 2.2-1.6 2.8 2.8 0 0 0 .2-1.6c-.1-.2-.3-.3-.6-.4Z" fill="currentColor"/></svg></a><?php endif; ?>
        <button class="menu-toggle" aria-label="Buka menu navigasi" aria-controls="navigation" aria-expanded="false"><span></span><span></span><span></span></button>
        <nav id="navigation" aria-label="Navigasi utama">
            <?php if($page->slug==='klinik-hewan'): ?>
                <a class="nav-link myvets-nav-link active" href="<?=e(app_url())?>">Beranda</a>
                <a class="nav-link myvets-nav-link" href="#myvets-features">Fitur</a>
                <?php if(trim((string)$page->url)!==''): ?><a class="nav-link myvets-nav-link" href="<?=e($page->url)?>" target="_blank" rel="noopener">Demo</a><?php endif; ?>
                <a class="nav-link myvets-nav-link" href="<?=e(page_url('kontak',['product'=>$page->title]))?>">Konsultasi</a>
            <?php endif; ?>
            <?php if($page->slug==='kalkulator-pajak'): ?>
                <a class="nav-link kalkulator-nav-link active" href="<?=e(app_url('produk/kalkulator-pajak'))?>">Kalkulator Pajak</a>
                <a class="nav-link kalkulator-nav-link" href="#main">Fitur</a>
                <a class="nav-link kalkulator-nav-link" href="<?=e(page_url('kontak',['product'=>$page->title]))?>">Konsultasi</a>
            <?php endif; ?>
            <?php if($page->slug==='rt-rw'): ?>
                <a class="nav-link rtrw-nav-link active" href="<?=e(app_url())?>">Beranda</a>
                <a class="nav-link rtrw-nav-link" href="#main">Fitur</a>
                <a class="nav-link rtrw-nav-link" href="#main">Manfaat</a>
                <?php if(trim((string)$page->url)!==''): ?><a class="nav-link rtrw-nav-link" href="<?=e($page->url)?>" target="_blank" rel="noopener">Demo</a><?php endif; ?>
                <a class="nav-link rtrw-nav-link" href="<?=e(page_url('kontak',['product'=>$page->title]))?>">Kontak</a>
            <?php endif; ?>
            <?php if($page->slug==='tpu'): ?>
                <a class="nav-link tpu-nav-link active" href="<?=e(app_url())?>">Beranda</a>
                <a class="nav-link tpu-nav-link" href="#main">Fitur</a>
                <?php if(trim((string)$page->url)!==''): ?><a class="nav-link tpu-nav-link" href="<?=e($page->url)?>" target="_blank" rel="noopener">Demo</a><?php endif; ?>
                <a class="nav-link tpu-nav-link" href="<?=e(page_url('kontak',['product'=>$page->title]))?>">Kontak</a>
            <?php endif; ?>
            <?php foreach($nav as $slug=>$label): ?>
                <?php if($slug==='produk'): ?>
                <div class="nav-product">
                    <a href="<?=e(page_url($slug))?>" class="nav-link<?=($page->slug==='produk'||$page->type==='product')?' active':''?>"<?=$page->slug==='produk'?' aria-current="page"':''?>><?=$label?></a>
                    <button class="submenu-toggle" aria-expanded="false" aria-controls="product-submenu" aria-label="Buka submenu produk"><?=icon('chevron')?></button>
                    <div class="product-submenu" id="product-submenu" hidden>
                        <?php foreach($products as $product): ?><a href="<?=e(app_url('produk/'.$product->slug))?>"<?=$page->slug===$product->slug?' aria-current="page"':''?>><span class="small-icon"><?=icon(product_icon($product))?></span><span><b><?=e($product->title)?></b><small><?=['rt-rw'=>'Administrasi &amp; pelayanan warga','tpu'=>'Pengelolaan makam &amp; layanan TPU'][$product->slug]??e(str_limit((string)$product->subtitle,40))?></small></span><?=icon('arrow')?></a><?php endforeach; ?>
                    </div>
                </div>
                <?php elseif($slug==='harga'): $promoView=($pricingView??'regular')==='promo'; ?>
                <div class="nav-product nav-promo">
                    <a href="<?=e(app_url('paket-promo/promo-terbaru'))?>" class="nav-link<?=$page->slug==='harga'?' active':''?>"<?=$page->slug==='harga'&&$promoView?' aria-current="page"':''?>><?=e($label)?></a>
                    <button class="submenu-toggle" aria-expanded="false" aria-controls="promo-submenu" aria-label="Buka submenu <?=e($label)?>"><?=icon('chevron')?></button>
                    <div class="product-submenu" id="promo-submenu" hidden>
                        <a href="<?=e(app_url('paket-promo/promo-terbaru'))?>"<?=$page->slug==='harga'&&$promoView?' aria-current="page"':''?>><span class="small-icon small-icon-gold"><?=icon('bolt')?></span><span><b><?=e($settings['pricing_promo_title'])?><?php if($promos): ?> <em class="submenu-count"><?=count($promos)?></em><?php endif; ?></b><small><?=$promos?'Penawaran event yang sedang berlangsung':'Penawaran event terbatas'?></small></span><?=icon('arrow')?></a>
                        <a href="<?=e(page_url('harga'))?>"<?=$page->slug==='harga'&&!$promoView?' aria-current="page"':''?>><span class="small-icon"><?=icon('layers')?></span><span><b><?=e($settings['pricing_regular_title'])?></b><small>CSR, Managed &amp; Full Service</small></span><?=icon('arrow')?></a>
                    </div>
                </div>
                <?php else: ?>
                <a class="nav-link <?=$page->slug===$slug?'active':''?>" href="<?=e(page_url($slug))?>"<?=$page->slug===$slug?' aria-current="page"':''?>><?=e($label)?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <a class="btn header-consult" href="<?=e($wa)?>" target="_blank" rel="noopener"><?=icon('chat')?><span><b>Konsultasi Gratis</b><small><?=e($phoneLabel)?> (<?=e($settings['pic'])?>)</small></span></a>
    </div>
</header>
<main id="main">
    @if (!in_array($page->slug, ['beranda', 'produk', 'kontak'], true))
        @include('frontend.premium.hero')
    @endif
    @if ($sectionView)
        @include('frontend.premium.'.$sectionView, ['compact' => false])
    @endif</main>
<?php if($page->slug==='tentang-kami'): ?>
<?php $consultationUrl=$wa.'?text='.rawurlencode('Halo, Tim Digital Warga Nusantara. Saya ingin konsultasi tentang aplikasi digital.'); ?>
<section class="wrap about-cta" id="ajakan-konsultasi">
    <div class="about-cta-copy">
        <h2><?=e($settings['about_cta_title'])?></h2>
        <?php if(trim((string)$settings['about_cta_text'])!==''): ?><p><?=e($settings['about_cta_text'])?></p><?php endif; ?>
    </div>
    <?=art('about-cta',['class'=>'about-cta-art'])?>
    <a class="btn btn-gold about-cta-btn" href="<?=e($consultationUrl)?>" target="_blank" rel="noopener noreferrer" title="WhatsApp <?=e($phoneLabel)?> (<?=e($settings['pic'])?>)"><?=icon('chat')?>Konsultasi Gratis<?=icon('arrow')?></a>
</section>
<footer class="about-footer"><span class="cp-m about-footer-brand"><?=brand($settings)?></span><i class="cp-m about-footer-divider" aria-hidden="true"></i><span class="cp-d">© <?=date('Y')?> <?=e($settings['brand'])?></span><span><?=e($settings['tagline'])?></span></footer>
<?php elseif($page->slug==='demo'): $ctaTitle=trim(str_replace('|',' ',$settings['demo_cta_title'])); ?>
<section class="wrap demo-help">
    <span class="demo-help-icon" aria-hidden="true"><?=icon('support')?></span>
    <div class="demo-help-copy"><h2><?=e(preg_replace('/\s+/',' ',$ctaTitle))?></h2><?php if(trim((string)$settings['demo_cta_text'])!==''): ?><p><?=e($settings['demo_cta_text'])?></p><?php endif; ?></div>
    <a class="btn btn-gold demo-help-btn" href="<?=e($wa)?>" target="_blank" rel="noopener" title="WhatsApp <?=e($phoneLabel)?> (<?=e($settings['pic'])?>)">Konsultasi Gratis<?=icon('arrow')?></a>
</section>
<footer class="demo-footer"><div class="wrap"><span>© <?=date('Y')?> <?=e($settings['brand'])?></span><span><?=e($settings['tagline'])?>.</span><a href="mailto:<?=e($settings['email'])?>"><?=icon('mail')?><?=e($settings['email'])?></a></div></footer>
<?php elseif($page->slug==='harga'): ?>
<section class="price-cta">
    <div class="wrap price-cta-inner price-cta-card">
        <img class="price-cta-emblem" src="<?=versioned_asset('assets/promo/cta-emblem.png')?>" width="106" height="74" alt="" loading="lazy">
        <span class="pr-m price-cta-icon" aria-hidden="true"><?=icon('support')?></span>
        <div class="price-cta-copy">
            <h2><span class="pr-d"><?=e($settings['pricing_cta_title'])?></span><span class="pr-m">Konsultasi Gratis</span></h2>
            <p><?=e($settings['pricing_cta_text'])?></p>
        </div>
        <a class="btn btn-gold price-cta-btn" href="<?=e($wa)?>" target="_blank" rel="noopener" title="<?=e($phoneLabel)?> (<?=e($settings['pic'])?>)"><?=icon('chat')?><span><b>Konsultasi Gratis</b></span><?=icon('arrow')?></a>
    </div>
</section>
<footer class="price-footer"><div class="wrap"><b class="pr-m price-footer-brand"><?=e($settings['brand'])?></b><span class="pr-d">© <?=date('Y')?> <?=e($settings['brand'])?></span><span><?=e($settings['tagline'])?>.</span><a href="mailto:<?=e($settings['email'])?>"><?=icon('mail')?><?=e($settings['email'])?></a></div></footer>
<?php elseif($page->slug==='produk'): ?>
<footer class="catalog-footer">
    <svg class="catalog-footer-wave" viewBox="0 0 1440 55" preserveAspectRatio="none" aria-hidden="true"><path d="M0 17C180-7 283 33 478 18S782 26 959 15s291 15 481-2v42H0Z" fill="#d5a129"/><path d="M0 29C180 5 283 45 478 30S782 38 959 27s291 15 481-2v30H0Z" fill="#005742"/></svg>
    <div class="wrap catalog-footer-inner"><?=brand($settings)?><span class="catalog-footer-divider" aria-hidden="true"></span><p><?=e($settings['tagline'])?></p><a class="btn catalog-footer-cta" href="<?=e($wa)?>" target="_blank" rel="noopener"><?=icon('chat')?>Konsultasi Gratis</a></div>
</footer>
<?php elseif($page->slug==='kontak'): ?>
<footer class="contact-footer">
    <svg class="contact-footer-wave" viewBox="0 0 1440 55" preserveAspectRatio="none" aria-hidden="true"><path d="M0 17C180-7 283 33 478 18S782 26 959 15s291 15 481-2v42H0Z" fill="#d5a129"/><path d="M0 29C180 5 283 45 478 30S782 38 959 27s291 15 481-2v30H0Z" fill="#005742"/></svg>
    <div class="wrap contact-footer-inner"><?=brand($settings)?><span class="contact-footer-divider" aria-hidden="true"></span><p><?=e($settings['tagline'])?></p><span class="contact-copyright">© <?=date('Y')?> <?=e($settings['brand'])?></span></div>
</footer>
<?php elseif($page->slug==='keunggulan'): ?>
<footer class="benefits-footer"><span class="benefits-footer-brand"><?=brand($settings)?></span><span class="benefits-footer-copy">© <?=date('Y')?> <?=e($settings['brand'])?></span><span><?=e($settings['tagline'])?>.</span></footer>
<?php elseif($page->slug==='beranda'): ?>
<footer class="home-footer"><div class="wrap"><?=brand($settings)?><i aria-hidden="true"></i><span><?=e($settings['tagline'])?>.</span><small>© <?=date('Y')?> <?=e($settings['brand'])?></small></div></footer>
<?php elseif($page->type==='product'&&isset(config('dwn.product_showcase')[$page->slug])): $showcaseCfg=config('dwn.product_showcase')[$page->slug]; [$closeTitle,$closeAccent,$closeText]=$showcaseCfg['closing']; $closeEmail=!empty($showcaseCfg['closing_email']); ?>
<section class="showcase-closing<?=$closeEmail?' has-email':''?>">
    <svg class="closing-wave" viewBox="0 0 1440 65" preserveAspectRatio="none" aria-hidden="true"><path d="M0 4C190 92 292-10 474 22S816 71 1002 24 1250 62 1440 0V65H0Z" fill="#ecc66b"/><path d="M0 20C190 105 292 5 474 37S816 86 1002 39 1250 77 1440 15V65H0Z" fill="#005d50"/></svg>
    <div class="wrap showcase-closing-inner">
        <?php if(!$closeEmail): ?><span class="showcase-closing-icon" aria-hidden="true"><?=icon('laptop')?><i><?=icon('check')?></i></span><?php endif; ?>
        <div><h2><?=e($closeTitle)?> <em><?=e($closeAccent)?></em></h2><p><?=e($closeText)?></p></div>
        <a class="btn btn-gold" href="<?=e(page_url('kontak',['product'=>$page->title]))?>"><?=icon('chat')?>Konsultasi Gratis<?=icon('arrow')?></a>
        <?php if($closeEmail): ?><a class="showcase-closing-mail" href="mailto:<?=e($settings['email'])?>"><?=icon('mail')?><span><small>Email</small><?=e($settings['email'])?></span></a><?php endif; ?>
    </div>
    <div class="footer-bottom wrap"><span>© <?=date('Y')?> <?=e($settings['brand'])?></span><span><?=e($settings['tagline'])?>.</span><a href="<?=e(page_url('kontak'))?>">Hubungi Kami <?=icon('arrow')?></a></div>
</section>
<?php else: [$closeTitle,$closeAccent,$closeText]=config('dwn.product_closing')[$page->slug]??['Lingkungan yang','Lebih Baik','Digitalisasi RT/RW dan TPU untuk pelayanan warga yang lebih tertib, rukun, dan terlayani.']; ?>
<section class="closing">
    <svg class="closing-wave" viewBox="0 0 1440 65" preserveAspectRatio="none" aria-hidden="true"><path d="M0 4C190 92 292-10 474 22S816 71 1002 24 1250 62 1440 0V65H0Z" fill="#ecc66b"/><path d="M0 20C190 105 292 5 474 37S816 86 1002 39 1250 77 1440 15V65H0Z" fill="#005d50"/></svg>
    <?=art('footer',['class'=>'closing-art'])?>
    <div class="closing-inner wrap">
        <?php if($page->slug==='digital-warung'): ?><span class="dw-m dw-close-ic" aria-hidden="true"><?=icon('chart')?></span><?php endif; ?>
        <div class="closing-copy"><span class="eyebrow">BERSAMA KITA WUJUDKAN</span><h2><?php if($page->slug==='digital-warung'): ?><span class="dw-d"><?=e($closeTitle)?> <em><?=e($closeAccent)?></em></span><span class="dw-m">Warung lebih maju dan <em>untung</em></span><?php else: ?><?=e($closeTitle)?> <em><?=e($closeAccent)?></em><?php endif; ?></h2><p><?=e($closeText)?></p></div>
        <a class="btn btn-gold" href="<?=e(page_url('kontak'))?>"><?=icon('chat')?><span>Konsultasi Gratis<span class="closing-btn-extra"> Sekarang</span><small><?=e($phoneLabel)?> (<?=e($settings['pic'])?>)</small></span><?=icon('arrow')?></a>
        <div class="closing-contact"><a href="mailto:<?=e($settings['email'])?>"><?=icon('mail')?><span><small>Email</small><?=e($settings['email'])?></span></a></div>
    </div>
    <div class="footer-bottom wrap"><span>© <?=date('Y')?> <?=e($settings['brand'])?></span><span>Teknologi untuk masyarakat yang lebih baik.</span><?php if($page->slug==='kontak'): ?><nav class="footer-links" aria-label="Navigasi footer"><?php foreach($nav as $slug=>$label): ?><a href="<?=e($slug==='harga'?app_url('paket-promo/promo-terbaru'):page_url($slug))?>"><?=e($label)?></a><?php endforeach; ?></nav><?php else: ?><a href="<?=e(page_url('kontak'))?>">Hubungi Kami <?=icon('arrow')?></a><?php endif; ?></div>
</section>
<?php endif; ?>
<a class="floating-wa" href="<?=e($wa)?>" target="_blank" rel="noopener" aria-label="Konsultasi melalui WhatsApp"><?=icon('chat')?><span>Chat kami</span></a>
</body>
</html>
