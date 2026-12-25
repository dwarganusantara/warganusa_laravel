<?php
$page_link=static function(int $number) use($query){ return app_url('admin/pesan',$query+['page'=>$number]); };
?>
<section class="content-hero">
    <div class="content-hero-text"><span class="content-hero-icon"><?=icon('mail')?></span><div><span class="content-hero-eyebrow">Konsultasi &amp; Penawaran</span><h1>Pesan Masuk</h1><p>Kelola permintaan dari calon pengguna Digital Warga Nusantara.</p></div></div>
    <div class="content-hero-art" aria-hidden="true"><span class="preview-laptop"><img src="<?=e(asset_url('assets/mockups/2.webp'))?>" alt="" loading="lazy" decoding="async"></span><?php if($unread_count): ?><span class="hero-mail"><?=icon('mail')?><b><?=(int)$unread_count?></b></span><?php endif; ?></div>
</section>
<form class="panel inquiry-filter" method="get" action="<?=e(app_url('admin/pesan'))?>">
    <label>Cari nama / organisasi<span class="field-icon"><svg class="admin-svg" aria-hidden="true"><use href="#i-search"></use></svg><input name="q" value="<?=e($q)?>" placeholder="Cari nama, organisasi, atau kata kunci..."></span></label>
    <label>Status<span class="field-icon"><?=icon('layers')?><select name="status"><option value="">Semua pesan</option><option value="unread"<?=$status==='unread'?' selected':''?>>Belum dibaca</option></select></span></label>
    <button class="btn" type="submit"><?=icon('sliders')?> Terapkan</button>
</form>
<?php foreach($result['items'] as $item): ?>
<article class="panel inquiry"<?=$item->is_read?'':' data-unread'?>>
    <div class="panel-heading"><span class="inquiry-avatar" aria-hidden="true"><?=e(mb_strtoupper(mb_substr($item->name,0,1)))?></span><div><h2><?=e($item->name)?></h2><p><?=e($item->organization)?> · <?=e(date('d M Y, H:i',strtotime($item->created_at)))?> WIB</p></div><span class="badge <?=$item->is_read?'':'gold'?>"><?=$item->is_read?'Dibaca':'Baru'?></span></div>
    <div class="tags"><span><?=icon('layers')?><?=e($item->product)?></span><span><?=icon('crown')?><?=e($item->package)?></span></div>
    <p class="inquiry-message"><?=e($item->message)?></p>
    <div class="inquiry-footer">
        <div class="inquiry-contact"><span><?=icon('phone')?> <b><?=e($item->phone)?></b></span><?php if($item->email): ?><a href="mailto:<?=e($item->email)?>"><?=icon('mail')?> <?=e($item->email)?></a><?php endif; ?></div>
        <?php if(!$item->is_read): ?><form method="post" action="<?=e(app_url('admin/pesan/'.$item->id))?>"><?=csrf_field()?><?=method_field('PATCH')?><button class="btn-outline-green" type="submit"><?=icon('check')?> Tandai Sudah Dibaca</button></form><?php endif; ?>
    </div>
</article>
<?php endforeach; ?>
<?php if(!$result['items']): $filtered=$q||$status; ?>
<section class="panel empty-state inquiry-empty">
    <span class="empty-art" aria-hidden="true"><span class="empty-art-cloud"></span><span class="empty-art-mail"><?=icon('mail')?></span></span>
    <h2><?=$filtered?'Tidak ada pesan yang cocok':'Belum ada pesan masuk'?></h2>
    <p><?=$filtered?'Coba kata kunci lain atau tampilkan semua pesan.':'Pesan dari formulir konsultasi akan muncul di sini.'?></p>
    <?php if($filtered): ?><a class="btn-outline-green" href="<?=e(app_url('admin/pesan'))?>"><?=icon('mail')?> Tampilkan Semua Pesan</a>
    <?php else: ?><a class="btn-outline-green" href="<?=e(page_url('kontak'))?>" target="_blank" rel="noopener"><?=icon('mail')?> Lihat Formulir Konsultasi</a><?php endif; ?>
    <div class="empty-tip"><?=icon('bulb')?><span><b>Tips:</b> pastikan nomor WhatsApp dan email di Pengaturan Website sudah benar agar calon pengguna mudah menghubungi Anda.</span></div>
</section>
<?php endif; ?>
<?php if($result['last_page']>1||$result['items']): ?><div class="pagination"><?php if($result['page']>1): ?><a class="btn-outline-green" href="<?=e($page_link($result['page']-1))?>">← Sebelumnya</a><?php endif; ?><span>Halaman <?=$result['page']?> dari <?=$result['last_page']?></span><?php if($result['page']<$result['last_page']): ?><a class="btn-outline-green" href="<?=e($page_link($result['page']+1))?>">Berikutnya →</a><?php endif; ?></div><?php endif; ?>
