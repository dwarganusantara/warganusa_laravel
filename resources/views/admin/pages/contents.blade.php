<?php
$copy=[
    'page'=>['Daftar Halaman Website','Ubah isi tiap halaman publik: judul, teks bagian, daftar poin, FAQ, dan gambar hero.','Judul Halaman'],
    'product'=>['Daftar Produk Digital','Kelola produk/layanan unggulan Digital Warga Nusantara. Tampilkan informasi lengkap, fitur, dan manfaat untuk pengunjung.','Nama Produk'],
    'package'=>['Daftar Paket Promo','Kelola paket promo beserta harga, fitur, deskripsi, dan tombol konsultasinya secara dinamis.','Nama Paket'],
][$type];
$is_package=$type==='package';
$package_icons=['handshake','layers','award'];
$chip_tones=['green','blue','gold'];
?>
<?php if(!$is_package): ?><section class="content-hero<?=$type==='page'?' page-list-hero':''?>">
    <div class="content-hero-text">
        <span class="content-hero-icon"><?=icon(['page'=>'file','product'=>'layers','package'=>'crown'][$type])?></span>
        <div><h1><?=$type==='page'?'Halaman Website':e($title)?></h1><p><?=e($type==='page'?'Kelola konten dan tampilan website publik.':$copy[1])?></p></div>
    </div>
    <?php if($type==='page'): ?><span class="page-list-hero-art" aria-hidden="true"><img src="<?=e(asset_url('assets/admin-page-hero-v1.webp'))?>" alt=""></span>
    <?php else: ?><div class="content-hero-art" aria-hidden="true"><span class="preview-laptop"><img src="<?=e(asset_url('assets/mockups/2.webp'))?>" alt="" loading="lazy" decoding="async"></span><span class="preview-phone"><img src="<?=e(asset_url('assets/mockups/2.webp'))?>" alt="" loading="lazy" decoding="async"></span></div><?php endif; ?>
    <?php if($is_package): ?><div class="content-hero-tagline" aria-hidden="true"><strong>Solusi Digital<br>untuk Masyarakat</strong><ul><li><?=icon('check')?>RT/RW Digital</li><li><?=icon('check')?>TPU Digital</li><li><?=icon('check')?>Layanan Warga</li><li><?=icon('check')?>Aman, Mudah, Transparan</li></ul></div><?php endif; ?>
</section><?php endif; ?>
<?php if($type==='product'): ?>
<section class="panel product-board">
    <div class="product-toolbar"><span class="product-tab active"><?=icon('layers')?>Semua Produk <b><?=count($items)?></b></span><span class="product-tab"><?=icon('check')?>Terbit <b><?=count($items)?></b></span><a class="btn product-add" href="<?=e(app_url('admin/konten/baru'))?>"><span aria-hidden="true">+</span> Tambah Produk</a></div>
    <?php if(!$items): ?><div class="empty-state"><?=icon('layers')?><h3>Belum ada produk</h3><p>Produk yang ditambahkan akan tampil di sini.</p></div><?php endif; ?>
    <?php foreach($items as $item): $edit=app_url('admin/konten/'.$item->id.'/edit'); ?>
    <article class="product-card">
        <a class="product-card-media" href="<?=e($edit)?>" tabindex="-1" aria-hidden="true"><?=product_art($item,'detail','product-card-art')?></a>
        <div class="product-card-body">
            <h2><a href="<?=e($edit)?>"><?=e($item->title)?></a></h2>
            <p><?=e(str_limit($item->subtitle ?: (string)$item->body,170))?></p>
            <?php if($item->features): ?><ul class="product-features"><?php foreach(array_slice($item->features,0,5) as $feature): ?><li><?=icon(feature_icon($feature))?><span><?=e($feature)?></span></li><?php endforeach; ?></ul><?php endif; ?>
        </div>
        <div class="product-card-meta">
            <span class="badge status-badge"><?=icon('check')?>Terbit</span>
            <div class="product-updated"><?=icon('calendar')?><span>Diperbarui<b><?=e(date('d M Y, H:i',strtotime($item->updated_at)))?></b></span></div>
            <div class="product-actions"><a class="btn-edit" href="<?=e($edit)?>"><?=icon('pencil')?>Edit</a><a class="btn-preview" href="<?=e(app_url(content_public_path($item)))?>" target="_blank" rel="noopener"><?=icon('eye')?>Preview</a></div>
        </div>
    </article>
    <?php endforeach; ?>
</section>
<?php elseif($type==='page'):
// Nama singkat & isi yang diatur tiap halaman, agar admin tahu fungsi tiap editor.
$pageInfo=[
    'beranda'=>['Beranda','home','Halaman utama website dengan informasi inti dan akses cepat.','utama'],
    'tentang-kami'=>['Company Profile','users','Profil, visi, misi, dan informasi lengkap organisasi.','informasi'],
    'produk'=>['Produk & Demo','grid','Katalog produk dengan tombol detail dan demo, langkah mencoba demo, dan bar bantuan.','layanan'],
    'keunggulan'=>['Keunggulan','star','Keunggulan dan nilai lebih yang ditawarkan.','informasi'],
    'harga'=>['Paket Promo','crown','Promo, paket bundling, dan penawaran khusus yang sedang berlaku.','layanan'],
    'kontak'=>['Kontak','chat','Informasi kontak, alamat, dan formulir pertanyaan.','informasi'],
];
// Halaman Demo sudah digabung ke Produk & Demo (/demo dialihkan ke /produk), jadi tidak ditampilkan lagi.
$items=array_values(array_filter($items,static function($item){ return $item->slug!=='demo'; }));
$latestPage=$items?max(array_column($items,'updated_at')):NULL;
?>
<section class="page-directory" data-page-directory>
    <div class="page-summary" aria-label="Ringkasan halaman">
        <span><?=icon('file')?><b><?=count($items)?> Halaman</b></span>
        <span><?=icon('check')?><b><?=count($items)?> Aktif</b></span>
        <span><?=icon('calendar')?>Terakhir diperbarui: <b><?=$latestPage?e(human_diff($latestPage)):'belum pernah'?></b></span>
    </div>
    <div class="page-toolbar">
        <label class="page-search"><?=icon('search')?><input type="search" placeholder="Cari halaman..." aria-label="Cari halaman website" data-page-search autocomplete="off"></label>
        <label class="page-filter"><?=icon('sliders')?><select data-page-filter aria-label="Filter halaman"><option value="semua">Semua Halaman</option><option value="utama">Halaman Utama</option><option value="informasi">Informasi</option><option value="layanan">Produk &amp; Layanan</option></select></label>
    </div>
    <?php if(!$items): ?><div class="empty-state"><?=icon('file')?><h3>Belum ada halaman</h3></div><?php endif; ?>
    <div class="page-cards">
    <?php foreach($items as $item): [$name,$ico,$desc,$category]=$pageInfo[$item->slug]??[$item->title,content_icon($item),'Judul, deskripsi, dan gambar halaman.','informasi'];
        $edit=$item->slug==='tentang-kami'?app_url('admin/company-profile'):app_url('admin/konten/'.$item->id.'/edit'); ?>
        <article class="page-card" data-page-card data-category="<?=e($category)?>" data-search="<?=e(mb_strtolower($name.' '.$desc.' '.content_public_path($item)))?>">
            <a class="page-card-main" href="<?=e($edit)?>">
                <span class="page-card-icon page-card-icon-<?=e($ico)?>" aria-hidden="true"></span>
                <span class="page-card-text"><span class="page-card-heading"><b><?=e($name)?></b><em><?=icon('check')?>Aktif</em></span><code>/<?=e(content_public_path($item))?></code><small><?=e($desc)?></small></span>
            </a>
            <div class="page-card-foot">
                <span class="page-card-dates"><span><?=icon('calendar')?>Diperbarui: <?=date('Y-m-d',strtotime($item->updated_at))===date('Y-m-d')?'hari ini, '.e(date('H:i',strtotime($item->updated_at))):e(date('d M Y, H:i',strtotime($item->updated_at)))?></span><span><?=icon('pencil')?>Terakhir Diedit: <?=date('Y-m-d',strtotime($item->updated_at))===date('Y-m-d')?'hari ini, '.e(date('H:i',strtotime($item->updated_at))):e(date('d M Y, H:i',strtotime($item->updated_at)))?></span></span>
                <span class="page-card-actions"><a class="btn-edit" href="<?=e($edit)?>"><?=icon('pencil')?>Edit</a><a class="btn-preview" href="<?=e(app_url(content_public_path($item)))?>" target="_blank" rel="noopener" aria-label="Lihat <?=e($name)?> di website"><?=icon('eye')?>Lihat</a></span>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
    <div class="page-filter-empty" data-page-empty hidden><?=icon('search')?><h2>Halaman tidak ditemukan</h2><p>Coba kata kunci atau filter yang berbeda.</p></div>
    <p class="sr-only" aria-live="polite" data-page-result></p>
</section>
<script>
(function(){
    var root=document.querySelector('[data-page-directory]'); if(!root)return;
    var search=root.querySelector('[data-page-search]'), filter=root.querySelector('[data-page-filter]');
    var cards=Array.prototype.slice.call(root.querySelectorAll('[data-page-card]'));
    var empty=root.querySelector('[data-page-empty]'), result=root.querySelector('[data-page-result]');
    var topForm=document.querySelector('.admin-search'), topSearch=topForm&&topForm.querySelector('input');
    function normalize(value){return (value||'').toLocaleLowerCase('id').trim();}
    function apply(){
        var query=normalize(search.value), category=filter.value, shown=0;
        cards.forEach(function(card){var visible=(!query||card.dataset.search.indexOf(query)!==-1)&&(category==='semua'||card.dataset.category===category);card.hidden=!visible;if(visible)shown++;});
        empty.hidden=shown!==0; result.textContent=shown+' halaman ditampilkan';
    }
    search.addEventListener('input',function(){if(topSearch)topSearch.value=search.value;apply();});
    filter.addEventListener('change',apply);
    if(topSearch){
        topSearch.addEventListener('input',function(){search.value=topSearch.value;apply();});
        topForm.addEventListener('submit',function(event){event.preventDefault();search.focus();});
    }
    apply();
})();
</script>
<?php else: ?>
<?php if(!$is_package): ?>
<section class="admin-metrics content-stats" aria-label="Ringkasan konten">
    <?php foreach([
        ['file',$counts['page'],'Total Halaman','admin/konten','green'],
        ['layers',$counts['product'],'Produk Digital','admin/konten?type=product','gold'],
        ['crown',$counts['package'],'Paket Promo','admin/konten?type=package','blue'],
        ['eye',count($items),'Tampil di Website','','purple'],
    ] as [$icon,$number,$label,$url,$tone]): ?>
    <a class="metric stat-<?=$tone?>" href="<?=e(app_url($url))?>"><span class="metric-icon"><?=icon($icon)?></span><span><small><?=e($label)?></small><strong><?=(int)$number?></strong></span><i class="stat-bars" aria-hidden="true"></i></a>
    <?php endforeach; ?>
    <div class="metric stat-red"><span class="metric-icon"><?=icon('calendar')?></span><span><small>Terakhir Diubah</small><?php if($latest): ?><strong class="stat-date"><?=e(date('d M Y',strtotime($latest)))?></strong><em>Pukul <?=e(date('H:i',strtotime($latest)))?></em><?php else: ?><strong>—</strong><?php endif; ?></span></div>
</section>
<?php endif; ?>
<?php if($is_package):
$pkgPromoStates=array_map(static function($promo) use($settings){ return promo_info($promo,$settings)['state']; },$promos);
$pkgLive=count(array_filter($pkgPromoStates,static function($state){ return $state==='live'; }));
$pkgScheduled=count(array_filter($pkgPromoStates,static function($state){ return $state==='scheduled'; }));
$pkgEnded=count(array_filter($pkgPromoStates,static function($state){ return in_array($state,['ended','off'],TRUE); }));
?>
<div class="pkg3-screen">
<section class="panel pkg3-promo" aria-labelledby="pkg3-promo-title">
    <div class="pkg3-heading">
        <span class="pkg3-heading-icon pkg3-sprite pkg3-stat-check" aria-hidden="true"></span>
        <div><h1 id="pkg3-promo-title">Promo Terbaru (Event)</h1><p>Kelola penawaran dan jadwal tayang promo</p></div>
        <a class="btn pkg3-primary" href="<?=e(app_url('admin/konten/baru',['type'=>'promo']))?>"><span aria-hidden="true">+</span> Tambah Promo</a>
    </div>
    <div class="pkg3-stats" aria-label="Ringkasan promo">
        <?php foreach([['ticket',count($promos),'Total Promo'],['check',$pkgLive,'Sedang Tayang'],['calendar',$pkgScheduled,'Terjadwal'],['clock',$pkgEnded,'Berakhir']] as [$sprite,$number,$label]): ?>
        <div class="pkg3-stat"><i class="pkg3-sprite pkg3-stat-<?=$sprite?>" aria-hidden="true"></i><span><b><?=$number?></b><small><?=e($label)?></small></span></div>
        <?php endforeach; ?>
    </div>
    <?php if(!$promos): ?><div class="empty-state"><?=icon('bolt')?><h3>Belum ada promo event</h3><p>Tambahkan promo lengkap dengan harga dan periode berlaku.</p></div>
    <?php else: ?><div class="table-scroll"><table class="content-table pkg3-promo-table">
        <thead><tr><th>Nama Promo</th><th>Harga Promo</th><th>Periode</th><th>Status</th><th class="col-actions">Aksi</th></tr></thead>
        <tbody><?php foreach($promos as $no=>$promo): $info=promo_info($promo,$settings); $edit=app_url('admin/konten/'.$promo->id.'/edit'); ?><tr>
            <td><a class="content-title" href="<?=e($edit)?>"><?php $promoArt=promo_art($promo,$info); $promoTpl=promo_templates()[$promoArt['template']]??null; ?><span class="pkg3-promo-thumb theme-<?=e($promoArt['theme'])?>" aria-hidden="true" title="<?=e($promoTpl?'Template: '.$promoTpl[0]:'')?>"><img src="<?=e($promoArt['url'])?>" alt="" loading="lazy"></span><span><b><?=e($promo->title)?></b><?php if($promo->subtitle): ?><em class="plan-chip chip-gold"><?=e($promo->subtitle)?></em><?php endif; ?></span></a></td>
            <td class="promo-price-cell"><?php if($info['price_normal']!==''): ?><s><?=e(price_label($info['price_normal']))?></s><?php endif; ?><b><?=e($info['price']!==''?price_label($info['price']):'—')?></b><?php if($info['price_note']!==''): ?><small><?=e($info['price_note'])?></small><?php endif; ?></td>
            <td class="content-date"><?=e(promo_period($info))?></td>
            <td><span class="badge promo-state promo-state-<?=e($info['state'])?>"><?=icon($info['state']==='live'?'play':($info['state']==='scheduled'?'calendar':'clock'))?><?=e($info['state_label'])?></span></td>
            <td class="col-actions promo-actions"><a class="row-action edit" href="<?=e($edit)?>" title="Edit promo"><?=icon('pencil')?></a><a class="row-action view" href="<?=e(app_url('paket-promo/promo-terbaru'))?>" target="_blank" rel="noopener" title="Lihat di website"><?=icon('eye')?></a><form class="promo-quick-form" action="<?=e(app_url('admin/konten/'.$promo->id.'/hapus'))?>" method="post" data-confirm="Hapus promo &quot;<?=e($promo->title)?>&quot; secara permanen?"><?=csrf_field()?><?=method_field('DELETE')?><button class="row-action remove pkg3-more" type="submit" title="Hapus promo" aria-label="Hapus <?=e($promo->title)?>"><span aria-hidden="true">•••</span></button></form></td>
        </tr><?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
</section>
<section class="panel pkg3-plans" id="pkg3-plans" aria-labelledby="pkg3-plans-title">
    <div class="pkg3-heading pkg3-plan-heading"><span class="pkg3-stack-icon"><?=icon('layers')?></span><div><h1 id="pkg3-plans-title">Paket Baku (Reguler)</h1><p>Kelola pilihan layanan dan fitur paket untuk pelanggan</p></div><span class="pkg3-published"><?=icon('award')?><?=count($items)?> Paket Terbit</span><a class="btn pkg3-primary" href="#pkg3-plans"><?=icon('settings')?>Kelola Paket</a></div>
    <?php if(!$items): ?><div class="empty-state"><?=icon('file')?><h3>Belum ada paket</h3></div><?php else: ?><div class="pkg3-plan-list">
    <?php foreach($items as $no=>$item): $edit=app_url('admin/konten/'.$item->id.'/edit'); $tone=$chip_tones[$no%3]; ?>
        <article class="pkg3-plan">
            <span class="pkg3-plan-art pkg3-plan-art-<?=$no%3?>" aria-hidden="true"></span>
            <div class="pkg3-plan-name"><h2><?=e($item->title)?></h2><?php if($item->subtitle): ?><em class="plan-chip chip-<?=$tone?>"><?=e($item->subtitle)?></em><?php endif; ?></div>
            <div class="pkg3-feature-block"><h3><?=icon('layers')?>Fitur Utama</h3><ul class="plan-features"><?php foreach(array_slice($item->features??[],0,3) as $feature): ?><li><?=icon('check')?><?=e($feature)?></li><?php endforeach; ?></ul></div>
            <div class="pkg3-plan-status"><span class="badge status-badge"><?=icon('check')?>Terbit</span><small><?=icon('calendar')?>Terakhir diperbarui<b><?=e(date('d M Y, H:i',strtotime($item->updated_at)))?></b></small></div>
            <div class="pkg3-plan-actions"><a class="btn pkg3-edit" href="<?=e($edit)?>"><?=icon('pencil')?>Edit</a><a class="btn pkg3-view" href="<?=e(app_url(content_public_path($item)))?>" target="_blank" rel="noopener"><?=icon('eye')?>Lihat</a></div>
        </article>
    <?php endforeach; ?></div><p class="pkg3-plan-note"><?=icon('bulb')?>Seluruh paket ditampilkan <i>•</i> <b><?=count($items)?> paket aktif</b></p><?php endif; ?>
</section>
</div>
<script>document.querySelectorAll('.pkg3-screen .promo-quick-form[data-confirm]').forEach(function(form){form.addEventListener('submit',function(event){if(!confirm(form.dataset.confirm))event.preventDefault();});});</script>
<?php endif; ?>
<?php if(!$is_package): ?>
<?php if($is_package): ?>
<?php
$promoStates=array_map(static function($promo) use($settings){ return promo_info($promo,$settings)['state']; },$promos);
$livePromoCount=count(array_filter($promoStates,static function($state){ return $state==='live'; }));
$hiddenPromoCount=count($promos)-$livePromoCount;
?>
<section class="panel promo-board" aria-labelledby="promo-board-title">
    <div class="panel-heading">
        <span class="panel-icon plain gold"><?=icon('bolt')?></span>
        <div><h2 id="promo-board-title">Promo Terbaru (Event)</h2><p><b><?=count($promos)?> promo tersimpan · <?=$livePromoCount?> sedang tayang</b><?php if($hiddenPromoCount): ?> · <?=$hiddenPromoCount?> belum tampil karena terjadwal, berakhir, atau nonaktif<?php endif; ?>. Website hanya menampilkan promo aktif dalam periode berlaku.</p></div>
        <a class="btn product-add" href="<?=e(app_url('admin/konten/baru',['type'=>'promo']))?>"><span aria-hidden="true">+</span> Tambah Promo</a>
    </div>
    <?php if(!$promos): ?><div class="empty-state"><?=icon('bolt')?><h3>Belum ada promo event</h3><p>Tambahkan promo, misalnya Promo Ramadhan atau Promo Akhir Tahun, lengkap dengan harga coret dan periode berlaku.</p></div>
    <?php else: ?><div class="table-scroll"><table class="content-table promo-table">
        <thead><tr><th>No</th><th>Nama Promo</th><th>Harga</th><th>Periode</th><th>Status</th><th class="col-actions">Aksi</th></tr></thead>
        <tbody><?php foreach($promos as $no=>$promo): $info=promo_info($promo,$settings); $edit=app_url('admin/konten/'.$promo->id.'/edit'); ?><tr>
            <td><?=$no+1?></td>
            <td><a class="content-title" href="<?=e($edit)?>"><?php $promoArt=promo_art($promo,$info); ?><span class="pkg3-promo-thumb theme-<?=e($promoArt['theme'])?>" aria-hidden="true"><img src="<?=e($promoArt['url'])?>" alt="" loading="lazy"></span><span><b><?=e($promo->title)?></b><?php if($promo->subtitle): ?><em class="plan-chip chip-gold"><?=e($promo->subtitle)?></em><?php endif; ?></span></a></td>
            <td class="promo-price-cell"><?php if($info['price_normal']!==''): ?><s><?=e(price_label($info['price_normal']))?></s><?php endif; ?><b><?=e($info['price']!==''?price_label($info['price']):'—')?></b><?php if($info['price_note']!==''): ?><small><?=e($info['price_note'])?></small><?php endif; ?></td>
            <td class="content-date"><?=e(promo_period($info))?></td>
            <td><span class="badge promo-state promo-state-<?=e($info['state'])?>"><?=e($info['state_label'])?></span></td>
            <td class="col-actions promo-actions">
                <a class="row-action edit" href="<?=e($edit)?>" title="Edit promo" aria-label="Edit <?=e($promo->title)?>"><?=icon('pencil')?></a>
                <form class="promo-quick-form" action="<?=e(app_url('admin/konten/'.$promo->id.'/status-promo'))?>" method="post" data-confirm="<?=$info['active']?'Nonaktifkan promo &quot;'.e($promo->title).'&quot;? Promo akan langsung disembunyikan dari website.':'Aktifkan promo &quot;'.e($promo->title).'&quot;? Promo akan tampil otomatis bila tanggalnya sedang berlaku.'?>"><?=csrf_field()?><?=method_field('PATCH')?><input type="hidden" name="active" value="<?=$info['active']?'0':'1'?>"><button class="row-action <?=$info['active']?'toggle-off':'toggle-on'?>" type="submit" title="<?=$info['active']?'Nonaktifkan':'Aktifkan'?> promo" aria-label="<?=$info['active']?'Nonaktifkan':'Aktifkan'?> <?=e($promo->title)?>"><?=$info['active']?icon('x'):icon('check')?></button></form>
                <form class="promo-quick-form" action="<?=e(app_url('admin/konten/'.$promo->id.'/hapus'))?>" method="post" data-confirm="Hapus promo &quot;<?=e($promo->title)?>&quot; secara permanen? Tindakan ini tidak dapat dibatalkan."><?=csrf_field()?><?=method_field('DELETE')?><button class="row-action remove" type="submit" title="Hapus promo" aria-label="Hapus <?=e($promo->title)?>"><?=icon('x')?></button></form>
                <?php if($info['state']==='live'): ?><a class="row-action view" href="<?=e(app_url('paket-promo/promo-terbaru'))?>" target="_blank" rel="noopener" title="Lihat di website" aria-label="Lihat <?=e($promo->title)?> di website"><?=icon('eye')?></a><?php endif; ?>
            </td>
        </tr><?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
</section>
<script>
document.querySelectorAll('.promo-quick-form[data-confirm]').forEach(function(form){
    form.addEventListener('submit',function(event){if(!confirm(form.dataset.confirm)) event.preventDefault();});
});
</script>
<?php endif; ?>
<div class="content-layout">
    <section class="panel content-table-panel">
        <div class="panel-heading"><span class="panel-icon plain"><?=icon($is_package?'layers':'grid')?></span><h2><?=e($is_package?'Paket Baku (Reguler)':$copy[0])?></h2></div>
        <?php if(!$items): ?><div class="empty-state"><?=icon('file')?><h3>Belum ada konten</h3><p>Konten yang ditambahkan akan tampil di sini.</p></div>
        <?php else: ?><div class="table-scroll"><table class="content-table">
            <thead><tr><th>No</th><th><?=e($copy[2])?></th><th>URL (Slug)</th><?php if($is_package): ?><th>Fitur Utama</th><?php endif; ?><th>Status</th><th>Terakhir Diperbarui</th><th class="col-actions">Aksi</th></tr></thead>
            <tbody><?php foreach($items as $no=>$item): $edit=app_url('admin/konten/'.$item->id.'/edit'); $tone=$chip_tones[$no%3]; ?><tr>
                <td><?=$no+1?></td>
                <td><a class="content-title" href="<?=e($edit)?>"><span class="list-icon<?=$is_package?' tone-'.$tone:''?>"><?=icon($is_package?$package_icons[$no%3]:content_icon($item))?></span><span><b><?=e($item->slug==='beranda'?'Beranda':$item->title)?></b><?php if($is_package&&$item->subtitle): ?><em class="plan-chip chip-<?=$tone?>"><?=e($item->subtitle)?></em><?php endif; ?></span></a></td>
                <td class="content-slug">/<?=e(content_public_path($item))?></td>
                <?php if($is_package): ?><td><ul class="plan-features"><?php foreach(array_slice($item->features??[],0,3) as $feature): ?><li><?=icon('check')?><?=e($feature)?></li><?php endforeach; ?></ul></td><?php endif; ?>
                <td><span class="badge status-badge"><?=icon('check')?>Terbit</span></td>
                <td class="content-date"><?=e(date('d M Y, H:i',strtotime($item->updated_at)))?></td>
                <td class="col-actions"><a class="row-action edit" href="<?=e($edit)?>" title="Edit" aria-label="Edit <?=e($item->title)?>"><?=icon('pencil')?></a><a class="row-action view" href="<?=e(app_url(content_public_path($item)))?>" target="_blank" rel="noopener" title="Lihat di website" aria-label="Lihat <?=e($item->title)?> di website"><?=icon('eye')?></a></td>
            </tr><?php endforeach; ?></tbody>
        </table></div><?php endif; ?>
    </section>
    <aside class="content-aside">
        <section class="panel quick-panel">
            <div class="panel-heading"><span class="panel-icon plain gold"><?=icon('bolt')?></span><h2>Aksi Cepat</h2></div>
            <div class="quick-actions">
                <a class="quick-green" href="<?=e(app_url('admin/pengaturan'))?>"><?=icon('settings')?>Pengaturan Website</a>
                <a class="quick-blue" href="<?=e(app_url('admin/media'))?>"><?=icon('image')?>Kelola Media</a>
                <a class="quick-purple" href="<?=e(app_url('admin/tampilan'))?>"><?=icon('monitor')?>Ubah Tampilan</a>
                <a class="quick-orange" href="<?=e(app_url())?>" target="_blank" rel="noopener"><?=icon('globe')?>Lihat Website</a>
            </div>
        </section>
        <?php if($is_package): ?>
        <section class="panel promo-panel promo-green">
            <div class="promo-copy"><span><?=icon('shield')?></span><div><h2>Tingkatkan Layanan Warga Lebih Profesional!</h2><p>Kelola paket, fitur, dan tampilan website dengan mudah dan fleksibel.</p></div></div>
            <i class="promo-chart" aria-hidden="true"></i>
        </section>
        <?php else: ?>
        <section class="panel promo-panel">
            <span class="promo-art" aria-hidden="true">
                <span class="preview-laptop"><img src="<?=e(asset_url('assets/mockups/2.webp'))?>" alt="" loading="lazy" decoding="async"></span>
                <span class="preview-phone"><img src="<?=e(asset_url('assets/mockups/2.webp'))?>" alt="" loading="lazy" decoding="async"></span>
            </span>
            <div class="promo-copy"><span><?=icon('check')?></span><div><h2>Kelola Website Lebih Mudah</h2><p>Perbarui konten, tampilan, dan informasi layanan kapan saja untuk memberikan pengalaman terbaik bagi masyarakat.</p></div></div>
        </section>
        <?php endif; ?>
    </aside>
</div>
<?php endif; ?>
<?php endif; ?>
