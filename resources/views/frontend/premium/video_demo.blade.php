<?php
/* Section Video Demo Produk di Beranda (data dari Admin > Video Demo). Tidak dirender bila kosong. */
if(empty($homeVideos)) return;
$categories=[];
foreach($homeVideos as $item) $categories[$item['category']]=$item['category_label'];
$showFilters=$videoSection['home_videos_show_filters']==='1'&&count($categories)>1;
?>
<section class="wrap home-videos" id="video-demo" aria-labelledby="home-videos-title" data-video-carousel data-consult="<?=e($wa)?>">
    <div class="hv-head">
        <span class="hv-eyebrow">LIHAT DEMO</span>
        <h2 id="home-videos-title"><?=e($videoSection['home_videos_title'])?></h2>
        <?php if(trim($videoSection['home_videos_subtitle'])!==''): ?><p><?=e($videoSection['home_videos_subtitle'])?></p><?php endif; ?>
    </div>
    <?php if($showFilters): ?>
    <div class="hv-filters" role="group" aria-label="Filter kategori video">
        <button type="button" data-filter="" aria-pressed="true">Semua</button>
        <?php foreach($categories as $key=>$label): ?><button type="button" data-filter="<?=e($key)?>" aria-pressed="false"><?=e($label)?></button><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="hv-carousel">
        <button type="button" class="hv-nav hv-prev" data-dir="-1" aria-label="Video sebelumnya" hidden><?=icon('arrow')?></button>
        <ul class="hv-track" data-track tabindex="0" aria-label="Daftar video demo, geser untuk melihat lainnya">
            <?php foreach($homeVideos as $index=>['video'=>$video,'product'=>$product,'category'=>$category]): $duration=video_duration_label($video->duration_seconds); $poster=asset_url('storage/'.$video->poster_path); $attrs=video_player_attrs($video,$product); ?>
            <li class="hv-card" data-category="<?=e($category)?>">
                <button type="button" class="hv-thumb"<?=$attrs?> aria-label="Tonton video <?=e($product)?>: <?=e($video->title)?>">
                    <img class="hv-bg" src="<?=e($poster)?>" alt="" aria-hidden="true" loading="lazy" decoding="async">
                    <img class="hv-poster" src="<?=e($poster)?>" alt="" width="360" height="480" <?=$index<4?'decoding="async"':'loading="lazy" decoding="async"'?>>
                    <span class="hv-play" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8 5.5v13l11-6.5z"/></svg></span>
                    <?php if($duration!==''): ?><span class="hv-duration"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13l11-6.5z"/></svg><?=e($duration)?></span><?php endif; ?>
                </button>
                <div class="hv-body">
                    <span class="hv-chip"><i aria-hidden="true"></i><?=e($product)?></span>
                    <h3 class="hv-title"><?=e($video->title)?></h3>
                    <?php if($video->short_description): ?><p><?=e($video->short_description)?></p><?php endif; ?>
                    <button type="button" class="hv-watch"<?=$attrs?> aria-label="Tonton video <?=e($product)?>"><span class="hv-watch-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8 5.5v13l11-6.5z"/></svg></span>Tonton Video</button>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="hv-nav hv-next" data-dir="1" aria-label="Video berikutnya" hidden><?=icon('arrow')?></button>
    </div>
    <div class="hv-progress" aria-hidden="true"><i data-progress></i></div>
    <p class="hv-empty" data-empty hidden>Belum ada video untuk kategori ini.</p>
    <div class="hv-actions">
        <?php if($videoSection['home_videos_show_all']==='1'): ?><a class="home-btn home-btn-outline" href="<?=e(page_url('produk'))?>">Lihat Semua Produk<?=icon('arrow')?></a><?php endif; ?>
        <a class="home-btn home-btn-gold" href="<?=e($wa)?>" target="_blank" rel="noopener">Konsultasi Gratis<?=icon('arrow')?></a>
    </div>
</section>
