<?php
/* Admin > Video Demo: daftar video + pengaturan section Beranda (satu-satunya lokasi pengaturan ini).
 * Memakai komponen bersama admin: content-hero (tema t3d), panel, content-table, row-action, badge, btn. */
$art3d=static function(string $name): string { return e(asset_url('assets/dash3d/'.$name.'.png')); };
$vdArt=static function(string $name): string { return versioned_asset('assets/video-demo/'.$name.'.png'); };
$source_label=['upload_mp4'=>'MP4','youtube'=>'YouTube'];
$last=count($videos)-1;
?>
<div class="vd3" data-vd-admin data-consult="<?=e($wa)?>">
<section class="content-hero vd3-hero">
    <div class="content-hero-text"><span class="content-hero-icon"><?=icon('video')?></span><div><span class="content-hero-eyebrow">Konten Website · Beranda</span><h1>Video Demo Produk</h1><p>Kelola video yang ditampilkan di Beranda.</p></div></div>
    <img class="vd3-hero-art" src="<?=$vdArt('hero')?>" width="722" height="158" alt="" aria-hidden="true">
</section>

<div class="vd3-layout">
<div class="vd3-main">
<section class="vd3-stats" aria-label="Ringkasan video">
    <?php foreach([['stat-total','total','Total Video'],['stat-live','live','Tayang'],['stat-draft','draft','Draft'],['stat-off','inactive','Nonaktif']] as [$img,$key,$label]): ?>
    <div class="vd3-stat"><img src="<?=$vdArt($img)?>" width="64" height="60" alt="" aria-hidden="true"><div><strong><?=(int)$counts[$key]?></strong><small><?=e($label)?></small></div></div>
    <?php endforeach; ?>
</section>
<?php if($counts['scheduled']): ?><p class="vd3-note"><?=icon('calendar')?><?=(int)$counts['scheduled']?> video berstatus Tayang tetapi masih terjadwal (belum masuk periode tayang).</p><?php endif; ?>

<section class="panel vd3-list" aria-labelledby="vd3-list-title">
    <div class="panel-heading">
        <span class="panel-icon plain vd3-list-icon"><?=icon('video')?></span>
        <div><h2 id="vd3-list-title">Daftar Video <span class="badge"><?=count($videos)?></span></h2><p>Urutan di tabel = urutan tampil di carousel Beranda.</p></div>
        <a class="btn vd3-add" href="<?=e(app_url('admin/video-demo/baru'))?>"><span aria-hidden="true">+</span> Tambah Video</a>
    </div>
    <?php if($videos): ?>
    <div class="vd3-tools">
        <label class="vd3-search"><span class="sr-only">Cari judul atau produk</span><span class="field-icon"><?=icon('search')?><input type="search" placeholder="Cari judul/produk..." data-vd-search autocomplete="off"></span></label>
        <label class="vd3-filter"><span class="sr-only">Filter status</span><span class="field-icon"><?=icon('sliders')?><select data-vd-filter><option value="">Semua status</option><option value="live">Tayang</option><option value="scheduled">Terjadwal</option><option value="ended">Berakhir</option><option value="draft">Draft</option><option value="inactive">Nonaktif</option></select></span></label>
    </div>
    <?php endif; ?>
    <?php if(!$videos): ?>
    <div class="empty-state vd3-empty">
        <img class="vd3-empty-art" src="<?=$vdArt('empty')?>" width="395" height="205" alt="" aria-hidden="true">
        <h3>Belum ada video demo</h3>
        <p>Tambahkan video asli (MP4 atau YouTube) beserta thumbnail. Section video baru tampil di Beranda setelah ada video berstatus Tayang.</p>
        <a class="btn vd3-btn-gold" href="<?=e(app_url('admin/video-demo/baru'))?>"><span aria-hidden="true">+</span> Tambah Video Pertama</a>
    </div>
    <?php else: ?>
    <div class="table-scroll"><table class="content-table vd3-table">
        <thead><tr><th>Video</th><th>Produk</th><th>Sumber</th><th>Status</th><th>Urutan</th><th>Terakhir Diubah</th><th class="col-actions">Aksi</th></tr></thead>
        <tbody>
        <?php foreach($videos as $index=>$video): [$state,$state_label]=\App\Services\VideoMetadata::state($video); $edit=app_url('admin/video-demo/'.$video->id.'/edit'); $product_name=(string)$video->product_title; $playable=$video->video_source==='youtube'?(bool)$video->youtube_video_id:(bool)$video->video_path; ?>
        <tr data-vd-row data-state="<?=e($state)?>" data-search="<?=e(mb_strtolower($video->title.' '.$product_name))?>">
            <td data-label="Video"><a class="content-title" href="<?=e($edit)?>"><span class="vd3-thumb" aria-hidden="true"><?php if($video->poster_path): ?><img src="<?=e(asset_url('storage/'.$video->poster_path))?>" alt="" loading="lazy" decoding="async"><?php else: ?><?=icon('image')?><?php endif; ?></span><span><b><?=e($video->title)?></b><?php if($video->short_description): ?><small><?=e(str_limit($video->short_description,60))?></small><?php endif; ?></span></a></td>
            <td data-label="Produk"><?=$product_name!==''?e($product_name):'<span class="vd3-warn">Produk dihapus</span>'?></td>
            <td data-label="Sumber"><span class="vd3-chip vd3-chip-<?=e($video->video_source)?>"><?=icon($video->video_source==='youtube'?'play':'video')?><?=e($source_label[$video->video_source]??'-')?></span><?php if($video->duration_seconds): ?><small class="vd3-dur"><?=icon('clock')?><?=e(video_duration_label($video->duration_seconds))?></small><?php endif; ?></td>
            <td data-label="Status"><span class="badge vd3-state vd3-state-<?=e($state)?>"><?=e($state_label)?></span><?php if($video->published_from||$video->published_until): ?><small class="vd3-period"><?=$video->published_from?e(date('d/m/Y H:i',strtotime($video->published_from))):'…'?> – <?=$video->published_until?e(date('d/m/Y H:i',strtotime($video->published_until))):'…'?></small><?php endif; ?></td>
            <td data-label="Urutan"><div class="vd3-order"><b><?=(int)$video->display_order?></b>
                <?php foreach(['up'=>[$index===0,'Naikkan'],'down'=>[$index===$last,'Turunkan']] as $dir=>[$disabled,$verb]): ?>
                <form action="<?=e(app_url('admin/video-demo/'.$video->id.'/urutan'))?>" method="post"><?=csrf_field()?><?=method_field('PATCH')?><input type="hidden" name="direction" value="<?=$dir?>"><button type="submit" class="row-action" aria-label="<?=$verb?> urutan <?=e($video->title)?>" title="<?=$verb?>"<?=$disabled?' disabled':''?>><?=icon($dir)?></button></form>
                <?php endforeach; ?>
            </div></td>
            <td data-label="Diubah" class="content-date"><?=$video->updated_at?e(date('d M Y, H:i',strtotime($video->updated_at))):'—'?></td>
            <td class="col-actions"><div class="vd3-actions">
                <a class="row-action edit" href="<?=e($edit)?>" title="Edit" aria-label="Edit <?=e($video->title)?>"><?=icon('pencil')?></a>
                <button type="button" class="row-action view"<?=video_player_attrs($video,$product_name)?> title="Pratinjau" aria-label="Pratinjau video <?=e($video->title)?>"<?=$playable?'':' disabled'?>><?=icon('eye')?></button>
                <?php $next=$video->publication_status==='published'?['inactive','Nonaktifkan','pause']:['published','Terbitkan','play']; ?>
                <form action="<?=e(app_url('admin/video-demo/'.$video->id.'/status'))?>" method="post" data-vd-confirm="<?=e($next[1].' video "'.$video->title.'"?')?>"><?=csrf_field()?><?=method_field('PATCH')?><input type="hidden" name="publication_status" value="<?=$next[0]?>"><button type="submit" class="row-action <?=$next[0]==='published'?'toggle-on':'toggle-off'?>" title="<?=$next[1]?>" aria-label="<?=$next[1]?> <?=e($video->title)?>"><?=icon($next[2])?></button></form>
                <form action="<?=e(app_url('admin/video-demo/'.$video->id.'/hapus'))?>" method="post" data-vd-confirm="<?=e('Hapus video "'.$video->title.'"? Video tidak lagi tampil di website.')?>"><?=csrf_field()?><?=method_field('DELETE')?><button type="submit" class="row-action remove" title="Hapus" aria-label="Hapus <?=e($video->title)?>"><?=icon('trash')?></button></form>
            </div></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <div class="empty-state" data-vd-empty hidden><?=icon('search')?><h3>Video tidak ditemukan</h3><p>Coba kata kunci atau filter status yang berbeda.</p></div>
    <?php endif; ?>
</section>
</div>

<aside class="vd3-aside">
    <section class="panel vd3-settings" aria-labelledby="vd3-settings-title">
        <div class="panel-heading"><img class="ct3-head-art" src="<?=$vdArt('gear')?>" alt="" aria-hidden="true"><div><h2 id="vd3-settings-title">Pengaturan Section</h2><p>Tampilan global di Beranda.</p></div></div>
        <form action="<?=e(app_url('admin/video-demo/pengaturan'))?>" method="post" class="vd3-form"><?=csrf_field()?><?=method_field('PUT')?>
            <?php $val=static function(string $key) use($section){ return old($key,$section[$key]); }; ?>
            <label class="vd3-switch"><input type="hidden" name="home_videos_enabled" value="0"><input type="checkbox" name="home_videos_enabled" value="1"<?=$val('home_videos_enabled')==='1'?' checked':''?>><span><b>Aktifkan section</b><small>Matikan untuk menyembunyikan tanpa menghapus video.</small></span></label>
            <label>Judul section <span class="req">*</span><span class="field-icon"><?=icon('file')?><input name="home_videos_title" maxlength="80" required value="<?=e($val('home_videos_title'))?>"<?=field_error('home_videos_title')?' aria-invalid="true"':''?>></span><?php if(field_error('home_videos_title')): ?><small class="field-error"><?=e(field_error('home_videos_title'))?></small><?php endif; ?></label>
            <label>Subjudul<span class="field-icon"><?=icon('sliders')?><input name="home_videos_subtitle" maxlength="160" value="<?=e($val('home_videos_subtitle'))?>"></span></label>
            <label>Maksimum video tampil <span class="req">*</span><span class="field-icon"><?=icon('grid')?><input type="number" name="home_videos_max_items" min="1" max="<?=(int)$cfg['max_items_cap']?>" required value="<?=e($val('home_videos_max_items'))?>"></span></label>
            <label class="vd3-switch"><input type="hidden" name="home_videos_show_filters" value="0"><input type="checkbox" name="home_videos_show_filters" value="1"<?=$val('home_videos_show_filters')==='1'?' checked':''?>><span><b>Filter kategori</b><small>Semua · Komunitas · UMKM · ...</small></span></label>
            <label class="vd3-switch"><input type="hidden" name="home_videos_show_all" value="0"><input type="checkbox" name="home_videos_show_all" value="1"<?=$val('home_videos_show_all')==='1'?' checked':''?>><span><b>Tombol "Lihat Semua Produk"</b><small>Di bawah carousel video.</small></span></label>
            <button class="btn" type="submit"><?=icon('check')?> Simpan Pengaturan</button>
            <a class="btn-outline-green" href="<?=e(app_url().'#video-demo')?>" target="_blank" rel="noopener"><?=icon('eye')?> Lihat di Beranda</a>
        </form>
    </section>
    <section class="panel media-tips vd3-tips">
        <div class="panel-heading"><img class="ct3-head-art" src="<?=$vdArt('guide')?>" alt="" aria-hidden="true"><h2>Panduan Video</h2></div>
        <ul class="check-points">
            <li><?=icon('check')?>Durasi 20–60 detik, format potret 9:16.</li>
            <li><?=icon('check')?>Gunakan data dummy, jangan tampilkan data pribadi asli.</li>
            <li><?=icon('check')?>Section tersembunyi otomatis bila belum ada video tayang.</li>
        </ul>
    </section>
</aside>
</div>
</div>
<script>
(function(){
    var root=document.querySelector('[data-vd-admin]'); if(!root)return;
    root.querySelectorAll('form[data-vd-confirm]').forEach(function(f){f.addEventListener('submit',function(e){if(!confirm(f.getAttribute('data-vd-confirm')))e.preventDefault();});});
    var search=root.querySelector('[data-vd-search]'),filter=root.querySelector('[data-vd-filter]'),empty=root.querySelector('[data-vd-empty]');
    if(!search)return;
    var rows=[].slice.call(root.querySelectorAll('[data-vd-row]'));
    function apply(){var q=search.value.trim().toLowerCase(),s=filter.value,shown=0;rows.forEach(function(r){var ok=(!q||r.dataset.search.indexOf(q)!==-1)&&(!s||r.dataset.state===s);r.hidden=!ok;if(ok)shown++;});empty.hidden=shown>0;}
    search.addEventListener('input',apply);filter.addEventListener('change',apply);
})();
</script>
