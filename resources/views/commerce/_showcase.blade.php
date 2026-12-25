<?php
/**
 * Kartu produk dekoratif di sisi halaman checkout/invoice.
 * $slots: daftar kunci kartu sesuai urutan tampil; $side: 'left'|'right'.
 * Produk tanpa halaman detail (Sekolah Nusa) tidak diberi tautan.
 */
$doc='<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 2h9.5L20 7.5V22H5Z" fill="currentColor"/><path d="M14 2v6h6M8.5 12h7M8.5 16h7" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/></svg>';
$school='<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 1.5 8.5 12 14l10.5-5.5Z" fill="currentColor"/><path d="M5.5 11v5c0 1.8 3 3.5 6.5 3.5s6.5-1.7 6.5-3.5v-5L12 14.5Z" fill="currentColor" opacity=".75"/><path d="M21 9v6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>';
$gate='<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V9a8 8 0 0 1 16 0v12h-4v-8a4 4 0 0 0-8 0v8Z" fill="currentColor"/><path d="M12 4.5v3M10.5 6h3" stroke="#fff" stroke-width="1.5" stroke-linecap="round"/></svg>';
$all=[
    'rt-rw'=>['slug'=>'rt-rw','label'=>'RT Digital','text'=>'Pengelolaan RT lebih mudah, modern, dan transparan.','img'=>'assets/products/card-rt-rw-v2.png','tone'=>'orange','icon'=>icon('home')],
    'aplikasi-pajak-ku'=>['slug'=>'aplikasi-pajak-ku','label'=>'Aplikasi Pajak Ku','text'=>'Lapor pajak lebih praktis dengan teknologi OCR.','img'=>'assets/home/card-aplikasi-pajak-ku.png','tone'=>'purple','icon'=>$doc],
    'sekolah-nusa'=>['slug'=>NULL,'label'=>'Sekolah Nusa','text'=>'Solusi digital untuk administrasi dan pelayanan sekolah modern.','img'=>NULL,'tone'=>'green','icon'=>$school],
    'klinik-hewan'=>['slug'=>'klinik-hewan','label'=>'My Vets','text'=>'Layanan klinik hewan & pet shop dalam satu aplikasi.','img'=>'assets/products/card-my-vets-v2.webp','tone'=>'purple','icon'=>icon('paw')],
    'digital-warung'=>['slug'=>'digital-warung','label'=>'Warung Digital','text'=>'Kelola warung dan UMKM lebih mudah, cepat, dan tercatat.','img'=>'assets/products/card-warung-v2.webp','tone'=>'orange','icon'=>icon('store')],
    'tpu'=>['slug'=>'tpu','label'=>'TPU Digital','text'=>'Layanan pemakaman dan perawatan makam yang tertib & digital.','img'=>'assets/products/card-tpu-v2.webp','tone'=>'green','icon'=>$gate],
];
?>
<aside class="co-side co-side-<?=e($side)?>" aria-label="Produk lainnya"><?php foreach($slots as $key): $item=$all[$key]; $tag=$item['slug']?'a':'div'; ?>
<<?=$tag?> class="co-show co-tone-<?=$item['tone']?>"<?=$item['slug']?' href="'.e(app_url('produk/'.$item['slug'])).'"':''?>><?php if($item['img']): ?><img src="<?=e(asset_url($item['img']))?>" alt="" loading="lazy" decoding="async"><?php else: ?><span class="co-show-art" aria-hidden="true"><?=$item['icon']?></span><?php endif; ?><b class="co-show-label"><?=$item['icon']?><span><?=e($item['label'])?></span></b><span class="co-show-text"><?=e($item['text'])?></span></<?=$tag?>>
<?php endforeach; ?></aside>
