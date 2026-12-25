<?php
$current=trim(request()->path(),'/');
$content_type=isset($content)?$content->type:(isset($type)?$type:'page');
$active=$current;
if(strpos($current,'admin/konten')===0) $active='admin/konten:'.($content_type==='promo'?'package':$content_type);
if(strpos($current,'admin/video-demo')===0) $active='admin/video-demo';
if(strpos($current,'admin/orders')===0||strpos($current,'admin/payment-submissions')===0) $active='admin/orders';
if($current==='admin/payment-settings') $active='admin/payment-settings';
$is_page_directory=$current==='admin/konten'&&$content_type==='page';
// Sidebar datar (mengikuti panel admin Aplikasi Pajak Ku): [kunci aktif, label, ikon, url, badge]. null = garis pemisah.
$side_nav=[
    ['admin','Dashboard','i-home','admin',null],
    ['admin/pesan','Pesan Masuk','i-chat','admin/pesan',(int)$unread_count],
    ['admin/orders','Pesanan & Bayar','i-clipboard','admin/orders',null],
    null,
    // "Halaman Website" (admin/konten) disembunyikan dari menu; halamannya tetap bisa dibuka lewat Dashboard/Pengaturan.
    ['admin/company-profile','Company Profile','i-users','admin/company-profile',null],
    ['admin/konten:product','Produk','i-box','admin/konten?type=product',null],
    ['admin/video-demo','Video Demo','i-video','admin/video-demo',null],
    ['admin/faq','FAQ Website','i-chat','admin/faq',null],
    ['admin/konten:package','Paket Promo','i-layers','admin/konten?type=package',null],
    // "Tampilan Website" (admin/tampilan) disembunyikan dari menu; halamannya tetap bisa dibuka lewat URL langsung.
    ['admin/pengaturan','Pengaturan','i-settings','admin/pengaturan',null],
    ['admin/payment-settings','Rekening Bank','i-wallet','admin/payment-settings',null],
    ['admin/pengguna','Pengguna','i-users','admin/pengguna',null],
];
// Dipakai breadcrumb.
$menu_grup=[
    ''=>['admin'=>['Dashboard','i-home','admin']],
    'Konten Website'=>[
        'admin/konten:page'=>['Halaman Website','i-file','admin/konten'],
        'admin/company-profile'=>['Company Profile','i-users','admin/company-profile'],
        'admin/konten:product'=>['Produk','i-box','admin/konten?type=product'],
        'admin/video-demo'=>['Video Demo','i-video','admin/video-demo'],
        'admin/faq'=>['FAQ Website','i-chat','admin/faq'],
        'admin/konten:package'=>['Paket Promo','i-layers','admin/konten?type=package'],
    ],
    'Tampilan Website'=>['admin/tampilan'=>['Pengaturan Tampilan','i-palette','admin/tampilan']],
    'Media'=>['admin/media'=>['Galeri / Upload Media','i-image','admin/media']],
    'Komunikasi'=>['admin/pesan'=>['Pesan Masuk','i-chat','admin/pesan']],
    'Transaksi'=>[
        'admin/orders'=>['Pesanan & Pembayaran','i-clipboard','admin/orders'],
        'admin/payment-settings'=>['Rekening Pembayaran','i-wallet','admin/payment-settings'],
    ],
    'Konfigurasi'=>['admin/pengaturan'=>['Pengaturan Website','i-settings','admin/pengaturan']],
    'Akun &amp; Keamanan'=>[
        'admin/pengguna'=>['Pengguna Admin','i-users','admin/pengguna'],
        'password'=>['Pengaturan Kata Sandi','i-lock','admin/pengguna#ubah-password'],
    ],
];
$initial=e(mb_substr($auth_user->name,0,1));
$logout_form=static function(string $class,string $inner){ return '<form action="'.e(app_url('admin/logout')).'" method="post" class="'.$class.'-form">'.csrf_field().$inner.'</form>'; };
?>
<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar">
        <a class="nsb-brand" href="<?=e(app_url('admin'))?>" aria-label="Digital Warga Nusantara — Portal Admin">
            <span class="nsb-brand-mark" aria-hidden="true"><img src="<?=e(asset_url('assets/dwn-emblem.png'))?>" width="60" height="47" alt=""></span>
            <span class="nsb-brand-text"><strong>Digital Warga Nusantara</strong><small>Portal Admin Website</small></span>
        </a>
        <button class="sidebar-close" type="button" aria-label="Tutup menu"><span aria-hidden="true">×</span></button>
        <nav class="nsb-nav" aria-label="Menu admin">
            <?php foreach($side_nav as $item): ?>
                <?php if($item===null): ?><hr class="nsb-divider"><?php continue; endif; [$key,$label,$ic,$url,$badge]=$item; $is_active=$active===$key; $menuTitle=$menu_grup['Transaksi'][$key][0]??NULL; ?>
                <a href="<?=e(app_url($url))?>" class="<?=$is_active?'active':''?>"<?=$is_active?' aria-current="page"':''?><?=$menuTitle?' title="'.e($menuTitle).'"':''?>>
                    <svg class="admin-svg nsb-ic" aria-hidden="true"><use href="#<?=$ic?>"></use></svg><span class="nsb-label"><?=e($label)?></span>
                    <?php if($badge!==null): ?><em class="nsb-badge<?=$badge>0?'':' zero'?>" aria-label="<?=$badge?> pesan belum dibaca"><?=$badge?></em><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="nsb-card" aria-hidden="true">
            <img class="nsb-emblem" src="<?=e(asset_url('assets/dwn-emblem.png'))?>" width="360" height="280" alt="">
            <span class="nsb-card-title">Digital Warga<br><b>Nusantara</b></span>
            <i class="nsb-rule"></i>
            <span class="nsb-tagline">Solusi Digital untuk Masyarakat</span>
            <img class="nsb-skyline" src="<?=e(asset_url('assets/dwn-skyline.png'))?>" alt="">
        </div>
        <div class="nsb-foot">
            <i class="nsb-wave" aria-hidden="true"></i>
            <span class="nsb-status"><i aria-hidden="true"></i>Sistem Online</span>
        </div>
    </aside>
    <button class="sidebar-backdrop" type="button" aria-label="Tutup menu" hidden></button>
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="mobile-menu-toggle" type="button" aria-label="Buka menu admin" aria-controls="admin-sidebar" aria-expanded="false">☰</button>
            <span class="admin-top-title"><?=e($title)?></span>
            <form class="admin-search" action="<?=e(app_url($is_page_directory?'admin/konten':'admin/pesan'))?>" method="get" role="search"><svg class="admin-svg" aria-hidden="true"><use href="#i-search"></use></svg><input name="q" value="<?=$current==='admin/pesan'?e(request()->query('q')):''?>" placeholder="<?=$is_page_directory?'Cari halaman atau konten...':'Cari menu atau pesan...'?>" aria-label="<?=$is_page_directory?'Cari halaman website':'Cari menu admin atau pesan masuk'?>"<?=$is_page_directory?'':' data-menu-search'?>><kbd>Ctrl + K</kbd></form>
            <a class="top-icon" href="<?=e(app_url('admin/pesan',['status'=>'unread']))?>" title="Pesan belum dibaca" aria-label="Pesan belum dibaca"><svg class="admin-svg" aria-hidden="true"><use href="#i-bell"></use></svg><?php if($unread_count): ?><span class="notification-dot" aria-label="<?=(int)$unread_count?> pesan baru"></span><?php endif; ?></a>
            <details class="admin-profile-menu">
                <summary class="admin-account" aria-label="Buka menu akun admin">
                    <span class="avatar"><?=$initial?></span>
                    <span class="admin-account-copy"><b><?=e($auth_user->name)?></b><small>Administrator</small></span>
                    <svg class="admin-svg admin-account-chevron" aria-hidden="true"><use href="#i-chevron"></use></svg>
                </summary>
                <div class="admin-profile-dropdown">
                    <header><span class="avatar"><?=$initial?></span><div><b><?=e($auth_user->name)?></b><small>Administrator</small></div></header>
                    <nav aria-label="Menu akun admin">
                        <a href="<?=e(app_url('admin/pengguna#ubah-password'))?>"><span><svg class="admin-svg"><use href="#i-lock"></use></svg></span><div><b>Ubah Password</b><small>Perbarui keamanan akun</small></div></a>
                        <a href="<?=e(app_url('admin/pengguna'))?>"><span><svg class="admin-svg"><use href="#i-users"></use></svg></span><div><b>Pengguna</b><small>Kelola administrator CMS</small></div></a>
                        <a href="<?=e(app_url('admin/pengaturan'))?>"><span><svg class="admin-svg"><use href="#i-settings"></use></svg></span><div><b>Pengaturan</b><small>Identitas dan kontak website</small></div></a>
                    </nav>
                    <?=$logout_form('profile-logout','<button class="admin-profile-logout"><svg class="admin-svg" aria-hidden="true"><use href="#i-logout"></use></svg> Keluar dari akun</button>')?>
                </div>
            </details>
        </header>
        <div class="admin-content">
            <nav class="admin-breadcrumb" aria-label="Breadcrumb"><svg class="admin-svg" aria-hidden="true"><use href="#i-home"></use></svg><?php if($current!=='admin'): ?><a href="<?=e(app_url('admin'))?>">Dashboard</a><span aria-hidden="true">›</span><?php endif; ?><?php foreach($menu_grup as $grup_nama=>$tautan) if($grup_nama!==''&&array_key_exists($active,$tautan)): ?><span><?=$grup_nama?></span><span aria-hidden="true">›</span><?php endif; ?><span aria-current="page"><?=e($title)?></span></nav>
            <?php $success=session('success'); if($success): ?><div class="alert success" role="status"><?=e($success)?></div><?php endif; ?>
            <?php if(form_errors()): ?><div class="alert error" role="alert"><b>Periksa kembali isian berikut:</b><ul><?php foreach(form_error_list() as $message): ?><li><?=e($message)?></li><?php endforeach; ?></ul></div><?php endif; ?>
