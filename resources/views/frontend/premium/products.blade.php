<?php
if($compact) return;
$categories=config('dwn.product_catalog_categories');
$catalog=[];
foreach($products as $product) {
    $meta=product_catalog_meta($product,$settings);
    if(!$meta['active']) continue;
    $catalog[]=['product'=>$product,'meta'=>$meta];
}
$heroTitle=['Temukan','Solusi Digital Anda'];
$heroImage=$page->image&&is_file(public_path('storage/'.$page->image))?asset_url('storage/'.$page->image):asset_url('assets/products/catalog-hero-v2.png');
// Deskripsi singkat kartu & ikon langkah demo untuk HP/tablet (mockup mobile).
$cardShort=['rt-rw'=>'Layanan warga','tpu'=>'Kelola pemakaman','digital-warung'=>'Kasir & penjualan','klinik-hewan'=>'Klinik hewan','aplikasi-pajak-ku'=>'Bantuan lapor SPT','kalkulator-pajak'=>'Hitung pajak dokter'];
usort($catalog,static function($a,$b){ return $a['meta']['order']<=>$b['meta']['order']; });
?>
<section class="catalog-hero" aria-labelledby="catalog-title">
    <img src="<?=e($heroImage)?>" width="2172" height="724" alt="Ilustrasi <?=e($page->title)?>" fetchpriority="high" decoding="async">
    <div class="wrap catalog-hero-inner">
        <div class="catalog-hero-copy">
            <span class="pd-m catalog-hero-pill">Produk &amp; Demo</span>
            <h1 id="catalog-title"><span class="pd-d"><?=e($heroTitle[0])?><br><em><?=e($heroTitle[1])?></em></span><span class="pd-m">Temukan Aplikasi<br>yang <em>Tepat</em></span></h1>
            <p><span class="pd-d">Enam aplikasi untuk berbagai kebutuhan.</span><span class="pd-m"><?=count($catalog)?> solusi untuk kebutuhan Anda.</span></p>
        </div>
    </div>
</section>

<section class="wrap catalog-main" data-product-catalog data-page-size="9" aria-labelledby="catalog-heading">
    <h2 id="catalog-heading" class="sr-only">Katalog aplikasi Digital Warga Nusantara</h2>
    <div class="catalog-tools">
        <label class="catalog-search">
            <span class="sr-only">Cari aplikasi</span><?=icon('search')?>
            <input type="search" placeholder="Cari aplikasi..." autocomplete="off" data-catalog-search aria-controls="product-catalog-grid">
            <span class="pd-m catalog-search-tune" aria-hidden="true"><?=icon('sliders')?></span>
        </label>
        <div class="catalog-filter" role="group" aria-label="Filter kategori aplikasi">
            <?php foreach($categories as $key=>$category): ?>
            <button class="catalog-filter-button<?=$key==='semua'?' is-active':''?>" type="button" data-catalog-filter="<?=e($key)?>" aria-pressed="<?=$key==='semua'?'true':'false'?>"><?=icon($category['icon'])?><span><?=e($category['label'])?></span></button>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="catalog-head"><h2 class="pd-m" aria-hidden="true">Jelajahi Produk</h2><p class="catalog-summary" aria-live="polite" data-catalog-summary><?=count($catalog)?> aplikasi tersedia</p></div>
    <div class="catalog-grid" id="product-catalog-grid">
        <?php foreach($catalog as $index=>$item): $product=$item['product']; $meta=$item['meta']; $category=$categories[$meta['category']]??['label'=>ucfirst($meta['category']),'icon'=>'layers']; $useCatalogArt=in_array($product->slug,['rt-rw','tpu','digital-warung','klinik-hewan','aplikasi-pajak-ku','kalkulator-pajak'],TRUE); $uploaded=!$useCatalogArt&&$product->image&&is_file(public_path('storage/'.$product->image)); $thumbnail=$uploaded?asset_url('storage/'.$product->image):($meta['thumbnail']!==''&&is_file(public_path($meta['thumbnail']))?asset_url($meta['thumbnail']):''); ?>
        <article class="catalog-card" data-catalog-card data-category="<?=e($meta['category'])?>" data-search="<?=e(mb_strtolower($meta['name'].' '.$meta['description'].' '.$category['label']))?>"<?=$index>=9?' hidden':''?>>
            <a class="catalog-card-media" href="<?=e(app_url('produk/'.$product->slug))?>" tabindex="-1" aria-hidden="true">
                <?php if($thumbnail!==''): ?><img src="<?=e($thumbnail)?>" alt="" loading="<?=$index<6?'eager':'lazy'?>" decoding="async"><?php else: ?><span class="catalog-placeholder"><?=icon(product_icon($product))?><b><?=e($meta['name'])?></b></span><?php endif; ?>
            </a>
            <div class="catalog-card-body">
                <span class="catalog-category-icon" title="<?=e($category['label'])?>"><?=icon($category['icon'])?></span>
                <span class="pd-m catalog-product-icon" aria-hidden="true"><?=icon(product_icon($product))?></span>
                <div><small><?=e($category['label'])?></small><h3><a href="<?=e(app_url('produk/'.$product->slug))?>"><?=e($meta['name'])?></a></h3><p><span class="pd-d"><?=e($meta['description'])?></span><span class="pd-m"><?=e($cardShort[$product->slug]??$meta['description'])?></span></p></div>
                <?php $demoUrl=trim((string)$product->url); ?>
                <a class="pd-m catalog-demo-pill" href="<?=e($demoUrl!==''?$demoUrl:app_url('produk/'.$product->slug))?>"<?=$demoUrl!==''?' target="_blank" rel="noopener"':''?>>Demo<?=icon('arrow')?><span class="sr-only"> <?=e($meta['name'])?></span></a>
                <div class="catalog-actions">
                    <a class="catalog-detail" href="<?=e(app_url('produk/'.$product->slug))?>">Lihat Detail <?=icon('arrow')?></a>
                    <?php if($demoUrl!==''): ?><a class="catalog-demo" href="<?=e($demoUrl)?>" target="_blank" rel="noopener"><?=icon('play')?>Buka Demo<span class="sr-only"> <?=e($meta['name'])?> (tab baru)</span></a><?php endif; ?>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <div class="catalog-empty" data-catalog-empty hidden><?=icon('search')?><h3>Aplikasi belum ditemukan</h3><p>Tidak ada aplikasi yang sesuai dengan pencarian Anda.</p><button type="button" data-catalog-reset>Hapus pencarian</button></div>
    <button class="catalog-more" type="button" data-catalog-more hidden>Lihat Produk Lainnya <?=icon('chevron')?></button>

    <?php if($settings['demo_steps']): ?>
    <section class="catalog-demo-guide" id="demo" aria-label="<?=e($settings['demo_steps_title'])?>">
        <h2>Cara Mencoba Demo</h2>
        <ol class="demo-steps-strip">
            <?php foreach($settings['demo_steps'] as $index=>[$title,$text]): ?>
            <li><span><?=$index+1?></span><i class="pd-m demo-step-art demo-step-art-<?=$index%3?>" aria-hidden="true"><?php if($index%3===1): ?><?=icon('play')?><?php endif; ?></i><div><b><span class="pd-m"><?=$index+1?>. </span><?=e($title)?></b><small><?=e($text)?></small></div></li>
            <?php endforeach; ?>
        </ol>
    </section>
    <?php endif; ?>
</section>
<section class="wrap demo-help">
    <img class="catalog-help-art" src="<?=versioned_asset('assets/home/cta-landmark.jpg')?>" width="456" height="118" alt="" loading="lazy" decoding="async">
    <span class="pd-m catalog-help-icon" aria-hidden="true"><?=icon('support')?><i><?=icon('chat')?></i></span>
    <div class="demo-help-copy"><h2><span class="pd-d">Butuh Bantuan Memilih?</span><span class="pd-m">Butuh Bantuan?</span></h2><p><span class="pd-d">Konsultasikan kebutuhan Anda bersama tim kami.</span><span class="pd-m">Konsultasikan kebutuhan Anda.</span></p></div>
    <a class="btn btn-gold demo-help-btn" href="<?=e($wa)?>" target="_blank" rel="noopener" title="WhatsApp <?=e($phoneLabel)?> (<?=e($settings['pic'])?>)">Konsultasi Gratis<?=icon('arrow')?></a>
</section>
