<?php
$img=static function(string $name): string { return e(asset_url('assets/dash3d/'.$name.'.png')); };
// Ikon & warna per jenis aktivitas audit log.
$activity_kind=static function(string $text): array {
    $t=strtolower($text);
    if(strpos($t,'promo')!==false||strpos($t,'paket')!==false) return ['bolt','gold'];
    if(strpos($t,'produk')!==false) return ['layers','green'];
    if(strpos($t,'media')!==false) return ['image','teal'];
    if(strpos($t,'pengaturan')!==false||strpos($t,'tampilan')!==false) return ['settings','purple'];
    if(strpos($t,'masuk')!==false||strpos($t,'sandi')!==false) return ['shield','green'];
    return ['file','blue'];
};
// Gambar 3D untuk produk yang dikenal; lainnya memakai ikon kotak.
$product_art=['rt-rw'=>['prod-rtrw','RT/RW'],'tpu'=>['prod-tpu','TPU'],'digital-warung'=>['prod-warung','Warung'],'klinik-hewan'=>['prod-klinik','Klinik Hewan'],'aplikasi-pajak-ku'=>['prod-pajak','Pajak Ku'],'kalkulator-pajak'=>['prod-kalkulator','Kalkulator Pajak']];
$promo_count=count($promos);
?>
<div class="d3-dash">
<section class="d3-hero">
    <div class="d3-hero-text">
        <span class="d3-date"><?=icon('calendar')?><?=e(id_date(date('Y-m-d')))?></span>
        <h1>Selamat Datang, <?=e($auth_user->name)?></h1>
        <p>Pantau, kelola, dan kembangkan website<br>Digital Warga Nusantara dengan lebih mudah.</p>
    </div>
    <a class="d3-live" href="<?=e(app_url())?>" target="_blank" rel="noopener" title="Buka website"><?=icon('check')?>Website Aktif</a>
    <img class="d3-hero-art" src="<?=$img('hero-town')?>" width="662" height="148" alt="" aria-hidden="true">
</section>

<section class="d3-stats" aria-label="Ringkasan data">
    <?php foreach([
        ['stat-page',count($pages),'Halaman','admin/konten','green'],
        ['stat-product',count($products),'Produk','admin/konten?type=product','blue'],
        ['stat-mail',$unread,'Pesan Baru','admin/pesan?status=unread','gold'],
        ['stat-chat',$total,'Konsultasi','admin/pesan','purple'],
        ['stat-media',$mediaCount,'Media','admin/media','green'],
    ] as [$art,$number,$label,$url,$tone]): ?>
    <a class="d3-stat d3-<?=$tone?>" href="<?=e(app_url($url))?>"><img src="<?=$img($art)?>" alt="" aria-hidden="true"><div><strong><?=(int)$number?></strong><small><?=e($label)?></small></div></a>
    <?php endforeach; ?>
</section>

<div class="d3-row">
    <section class="d3-panel d3-activity">
        <header class="d3-panel-head"><h2><span class="d3-badge"><?=icon('calendar')?></span>Pusat Aktivitas</h2><?php if(count($logs)>3): ?><button type="button" class="d3-more-btn" aria-expanded="false" aria-controls="d3-timeline">Lihat Semua Aktivitas <?=icon('arrow')?></button><?php endif; ?></header>
        <?php if($logs): ?>
        <ol class="d3-timeline" id="d3-timeline">
            <?php foreach($logs as $i=>$log): [$ic,$tone]=$activity_kind($log->action); ?>
            <li<?=$i>=3?' class="d3-extra"':''?>>
                <span class="d3-tl-icon d3-<?=$tone?>"><?=icon($ic)?></span>
                <div class="d3-tl-copy"><b><?=e(str_limit($log->action,48))?></b><small><?=e(human_diff($log->created_at))?></small></div>
                <time datetime="<?=e(date('c',strtotime($log->created_at)))?>"><?=icon('calendar')?><?=e(date('j M Y, H:i',strtotime($log->created_at)))?></time>
            </li>
            <?php endforeach; ?>
        </ol>
        <?php else: ?><p class="d3-empty">Belum ada aktivitas.</p><?php endif; ?>
    </section>

    <section class="d3-panel d3-status">
        <header class="d3-panel-head"><h2><span class="d3-badge"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 2 20h20Z"/><path d="M12 10v4M12 17h.01"/></svg></span>Status &amp; Perhatian</h2></header>
        <ul class="d3-status-list">
            <li><span class="d3-check"><?=icon('check')?></span>Website Online</li>
            <li><span class="d3-ic d3-green"><?=icon('layers')?></span><a href="<?=e(app_url('admin/konten?type=product'))?>"><?=count($products)?> Produk Aktif</a></li>
            <li><span class="d3-ic d3-gold"><?=icon('bolt')?></span><a href="<?=e(app_url('admin/konten?type=package'))?>"><?=$promo_count?> Promo Tayang</a></li>
            <li><span class="d3-ic d3-gold"><?=icon('mail')?></span><a href="<?=e(app_url('admin/pesan'))?>"><?=$unread?((int)$unread.' pesan baru'):'Tidak ada pesan baru'?></a></li>
        </ul>
        <img class="d3-status-art" src="<?=$img('status-bell')?>" width="326" height="222" alt="" aria-hidden="true">
    </section>
</div>

<section class="d3-panel d3-actions-panel">
    <header class="d3-panel-head"><h2><span class="d3-badge gold"><?=icon('bolt')?></span>Aksi Cepat</h2></header>
    <div class="d3-actions">
        <?php foreach([
            ['act-product','Tambah<br>Produk','admin/konten/baru'],
            ['act-promo','Kelola<br>Promo','admin/konten?type=package'],
            ['act-mail','Pesan<br>Masuk','admin/pesan'],
            ['act-edit','Edit<br>Halaman','admin/konten'],
            ['act-media','Media','admin/media'],
            ['act-settings','Pengaturan','admin/pengaturan'],
        ] as [$art,$label,$url]): ?>
        <a class="d3-action" href="<?=e(app_url($url))?>"><img src="<?=$img($art)?>" alt="" aria-hidden="true"><b><?=$label?></b><span class="d3-chev" aria-hidden="true">›</span></a>
        <?php endforeach; ?>
    </div>
</section>

<section class="d3-panel d3-products">
    <h2><span class="d3-badge"><?=icon('layers')?></span>Ringkasan<br>Produk</h2>
    <ul>
        <?php foreach($products as $p): $art=$product_art[$p->slug]??null; ?>
        <li><a href="<?=e(app_url('admin/konten/'.(int)$p->id.'/edit'))?>" title="Edit <?=e($p->title)?>">
            <?php if($art): ?><img src="<?=$img($art[0])?>" alt="" aria-hidden="true"><?php else: ?><span class="d3-ic d3-green"><?=icon('layers')?></span><?php endif; ?>
            <b><?=e($art[1]??$p->title)?></b>
        </a></li>
        <?php endforeach; ?>
    </ul>
</section>
</div>
