<?php
// Halaman yang memakai tema 3D bersama (warna & gaya dashboard).
$t3d_route=trim(request()->path(),'/');
$t3d_page=['admin/video-demo'=>'video','admin/pesan'=>'pesan','admin/tampilan'=>'tampilan','admin/pengaturan'=>'pengaturan','admin/pengguna'=>'pengguna','admin/faq'=>'faq'][$t3d_route]??NULL;
if($t3d_route==='admin/konten') $t3d_page=['package'=>'paket','product'=>'produk'][request()->query('type')]??NULL;
?><!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?=e($title)?> — CMS Digital Warga</title>
    <link rel="icon" href="<?=e(asset_url('assets/favicon.svg'))?>">
    <link rel="stylesheet" href="<?=versioned_asset('assets/site.css')?>">
    <link rel="stylesheet" href="<?=versioned_asset('assets/admin-shell.css')?>">
    <link rel="stylesheet" href="<?=versioned_asset('assets/admin-cms.css')?>">
    <link rel="stylesheet" href="<?=versioned_asset('assets/admin-dashboard.css')?>">
    <link rel="stylesheet" href="<?=versioned_asset('assets/admin-sidebar.css')?>">
    <link rel="stylesheet" href="<?=versioned_asset('assets/admin-tabs3d.css')?>">
    <?php if($t3d_page): ?><link rel="stylesheet" href="<?=versioned_asset('assets/admin-theme3d.css')?>"><?php endif; ?>
    <?php if(trim(request()->path(),'/')==='admin/media'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/admin-media3d.css')?>"><?php endif; ?>
    <?php if(strpos(trim(request()->path(),'/'),'admin/video-demo')===0): ?><link rel="stylesheet" href="<?=versioned_asset('assets/admin-video-demo.css')?>"><link rel="stylesheet" href="<?=versioned_asset('assets/video-demo.css')?>"><script src="<?=versioned_asset('assets/video-demo.js')?>" defer></script><?php endif; ?>
    <?php if(trim(request()->path(),'/')==='admin/faq'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/admin-video-demo.css')?>"><link rel="stylesheet" href="<?=versioned_asset('assets/admin-faq.css')?>"><?php endif; ?>
    <?php if(in_array($t3d_route,['admin','admin/payment-settings','admin/orders'],TRUE)||preg_match('~^admin/orders/\d+$~',$t3d_route)): ?><link rel="stylesheet" href="<?=versioned_asset('assets/admin-dash3d.css')?>"><?php endif; ?>
    <?php if(preg_match('~^admin/orders/\d+$~',$t3d_route)): ?><link rel="stylesheet" href="<?=versioned_asset('assets/admin-order-detail.css')?>"><?php endif; ?>
    <?php if($t3d_route==='admin/payment-settings'): ?><link rel="stylesheet" href="<?=versioned_asset('assets/admin-payment.css')?>"><?php endif; ?>
    <script src="<?=versioned_asset('assets/site.js')?>" defer></script>
    <script src="<?=versioned_asset('assets/admin-shell.js')?>" defer></script>
</head>
<body class="admin-body<?=$t3d_page?' t3d t3d-'.$t3d_page:''?>">
<svg class="admin-icon-library" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="i-home" viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5V21h-6v-7H9v7H3z"/></symbol>
    <symbol id="i-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 4 6 4 9s-1 6-4 9c-3-3-4-6-4-9s1-6 4-9z"/></symbol>
    <symbol id="i-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></symbol>
    <symbol id="i-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M2.5 20v-2a5 5 0 0 1 5-5h3a5 5 0 0 1 5 5v2zM17 5a3 3 0 0 1 0 6m1 3a4 4 0 0 1 3.5 4v2"/></symbol>
    <symbol id="i-file" viewBox="0 0 24 24"><path d="M6 2h8l4 4v16H6zM14 2v5h5M9 11h6M9 15h6M9 19h4"/></symbol>
    <symbol id="i-settings" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="m12 2 1.5 2.5 2.9.5 2 2-1 2.8L19 12l-1.6 2.2 1 2.8-2 2-2.9.5L12 22l-1.5-2.5-2.9-.5-2-2 1-2.8L5 12l1.6-2.2-1-2.8 2-2 2.9-.5z"/></symbol>
    <symbol id="i-search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></symbol>
    <symbol id="i-bell" viewBox="0 0 24 24"><path d="M5 18h14l-2-3V9a5 5 0 0 0-10 0v6zM10 21h4"/></symbol>
    <symbol id="i-chat" viewBox="0 0 24 24"><path d="M4 4h11a4 4 0 0 1 4 4v4a4 4 0 0 1-4 4H9l-5 4v-4a4 4 0 0 1-3-4V8a4 4 0 0 1 3-4z"/></symbol>
    <symbol id="i-logout" viewBox="0 0 24 24"><path d="M10 4H4v16h6M14 7l5 5-5 5M8 12h11"/></symbol>
    <symbol id="i-lock" viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/></symbol>
    <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 2 20 5v6c0 5-3.4 9-8 11-4.6-2-8-6-8-11V5z"/><path d="m8 12 2.5 2.5L16 9"/></symbol>
    <symbol id="i-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>
    <symbol id="i-image" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="18" rx="2"/><circle cx="8" cy="8" r="2"/><path d="m3 19 6-6 4 4 4-7 5 9"/></symbol>
    <symbol id="i-palette" viewBox="0 0 24 24"><path d="M12 3a9 9 0 1 0 0 18c1.500 0 2-1 2-2s-1-2 0-3 2-1 3-1h1a3 3 0 0 0 3-3c0-5-4-9-9-9z"/><circle cx="8" cy="10" r="1"/><circle cx="12" cy="7" r="1"/><circle cx="16" cy="10" r="1"/></symbol>
    <symbol id="i-box" viewBox="0 0 24 24"><path d="m12 2 9 5v10l-9 5-9-5V7zM3 7l9 5 9-5M12 12v10"/></symbol>
    <symbol id="i-video" viewBox="0 0 24 24"><rect x="2" y="5" width="14" height="14" rx="2"/><path d="m16 10 6-3v10l-6-3z"/></symbol>
    <symbol id="i-layers"viewBox="0 0 24 24"><path d="m12 3 9 5-9 5-9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/></symbol>
    <symbol id="i-wallet" viewBox="0 0 24 24"><path d="M4 7a2 2 0 0 1 2-2h12v3"/><rect x="3" y="7" width="18" height="13" rx="2.5"/><path d="M21 11h-4a2 2 0 0 0 0 4h4"/></symbol>
    <symbol id="i-clipboard" viewBox="0 0 24 24"><rect x="5" y="4" width="14" height="18" rx="2"/><path d="M9 4V2.5h6V4M8.5 10l1.5 1.5 3-3M8.5 16h7"/></symbol>
</svg>
