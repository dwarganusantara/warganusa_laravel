<?php
/* Halaman Demo: kartu demo per produk dengan pencarian & filter kategori (assets/products.js).
   Nama, kategori, deskripsi singkat, urutan, dan status aktif mengikuti data katalog produk di admin;
   tombol "Buka Demo" memakai URL demo masing-masing produk. */
$categories=config('dwn.product_catalog_categories');
$demos=[];
foreach($products as $product) {
    $meta=product_catalog_meta($product,$settings);
    if($meta['active']) $demos[]=['product'=>$product,'meta'=>$meta];
}
usort($demos,static function($a,$b){ return $a['meta']['order']<=>$b['meta']['order']; });
$tones=['komunitas'=>'green','umkm'=>'gold','kesehatan'=>'green','keuangan'=>'gold'];
?>
<section class="wrap demo-catalog" data-product-catalog data-page-size="12" aria-labelledby="demo-catalog-title">
    <h2 class="demo-title" id="demo-catalog-title"><span>Pilih Demo Produk</span></h2>
    <div class="demo-tools">
        <label class="demo-search"><span class="sr-only">Cari demo aplikasi</span><?=icon('search')?><input type="search" placeholder="Cari demo aplikasi..." autocomplete="off" data-catalog-search aria-controls="demo-grid"></label>
        <div class="demo-filter" role="group" aria-label="Filter kategori demo">
            <?php foreach($categories as $key=>$category): ?>
            <button class="demo-filter-button<?=$key==='semua'?' is-active':''?>" type="button" data-catalog-filter="<?=e($key)?>" aria-pressed="<?=$key==='semua'?'true':'false'?>"><?php if($key!=='semua') echo icon($category['icon']); ?><span><?=e($category['label'])?></span></button>
            <?php endforeach; ?>
        </div>
    </div>
    <p class="sr-only" aria-live="polite" data-catalog-summary><?=count($demos)?> aplikasi tersedia</p>

    <div class="demo-grid" id="demo-grid">
        <?php foreach($demos as $item): $product=$item['product']; $meta=$item['meta']; $category=$categories[$meta['category']]??['label'=>ucfirst($meta['category']),'icon'=>'layers'];
            $hasUrl=trim((string)$product->url)!==''; $href=$hasUrl?$product->url:page_url('kontak',['product'=>$product->title]);
            $thumb=$product->image?asset_url('storage/'.$product->image):($meta['thumbnail']!==''?asset_url($meta['thumbnail']):''); $tone=$tones[$meta['category']]??'green'; ?>
        <article class="demo-card demo-tone-<?=$tone?>" data-catalog-card data-category="<?=e($meta['category'])?>" data-search="<?=e(mb_strtolower($meta['name'].' '.$meta['description'].' '.$category['label'].' '.$product->title))?>">
            <div class="demo-card-copy">
                <span class="demo-card-icon" title="<?=e($category['label'])?>"><?=icon(product_icon($product))?></span>
                <div><h3><?=e($meta['name'])?></h3><p><?=e($meta['description'])?></p></div>
                <a class="demo-card-btn" href="<?=e($href)?>"<?=$hasUrl?' target="_blank" rel="noopener"':''?>><?=$hasUrl?'Buka Demo':'Minta Demo'?><?=icon('arrow')?><?php if($hasUrl): ?><span class="sr-only"> <?=e($meta['name'])?> (tab baru)</span><?php endif; ?></a>
            </div>
            <a class="demo-card-media" href="<?=e($href)?>"<?=$hasUrl?' target="_blank" rel="noopener"':''?> tabindex="-1" aria-hidden="true">
                <?php if($thumb!==''): ?><img src="<?=e($thumb)?>" alt="" loading="lazy" decoding="async"><?php else: ?><?=product_art($product,'demo','demo-card-art')?><?php endif; ?>
            </a>
        </article>
        <?php endforeach; ?>
    </div>
    <div class="demo-empty" data-catalog-empty hidden><?=icon('search')?><h3>Demo belum ditemukan</h3><p>Tidak ada demo yang sesuai dengan pencarian Anda.</p><button type="button" data-catalog-reset>Tampilkan semua demo</button></div>
    <button class="demo-more" type="button" data-catalog-more hidden>Lihat Demo Lainnya <?=icon('chevron')?></button>

    <?php if($settings['demo_steps']): ?>
    <ol class="demo-steps-strip" aria-label="<?=e($settings['demo_steps_title'])?>">
        <?php foreach($settings['demo_steps'] as $index=>[$title,$text]): ?>
        <li><span><?=icon(['laptop','pointer','grid','check'][$index%4])?></span><div><b><?=e($title)?></b><small><?=e($text)?></small></div></li>
        <?php endforeach; ?>
    </ol>
    <?php endif; ?>
</section>
