<?php
$error=form_error_list()[0]??NULL;
$svg=function(string $paths): string { return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths.'</svg>'; };
$emblem=e(asset_url('assets/dwn-emblem.png'));
?><!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Masuk CMS — Digital Warga Nusantara</title>
    <link rel="icon" href="<?=e(asset_url('assets/favicon.svg'))?>">
    <link rel="stylesheet" href="<?=versioned_asset('assets/site.css')?>">
    <link rel="stylesheet" href="<?=versioned_asset('assets/admin-login.css')?>">
</head>
<body>
<main class="admin-login" aria-labelledby="admin-login-title">
    <div class="admin-login-pattern tr" aria-hidden="true"></div>
    <div class="admin-login-pattern br" aria-hidden="true"></div>
    <div class="admin-login-swoosh" aria-hidden="true"></div>

    <section class="admin-login-scene" aria-label="Layanan Digital Warga Nusantara">
        <img class="admin-login-town" src="<?=e(asset_url('assets/admin/login-scene.jpg'))?>" width="1015" height="815" alt="Ilustrasi Smart Nusantara Town: RT/RW Digital, TPU Digital, Warung Digital, My Vets, Pajak Ku, dan Kalkulator Dokter">
        <header class="admin-login-header">
            <div class="admin-login-brand"><img src="<?=$emblem?>" width="360" height="280" alt=""><span>Digital Warga<br>Nusantara</span></div>
        </header>
    </section>

    <div class="admin-login-side">
        <section class="admin-login-card" aria-label="Form masuk admin">
            <div class="admin-login-card-brand"><img src="<?=$emblem?>" width="360" height="280" alt=""><span>Digital Warga<br>Nusantara</span></div>
            <h1 id="admin-login-title">Selamat Datang di <em>Digital Warga Nusantara</em></h1>
            <p class="admin-login-card-lead">Kelola website dan konten<br>Digital Warga Nusantara.</p>
            <?php if($error): ?><div class="alert error" role="alert"><?=e($error)?></div><?php endif; ?>
            <form action="<?=e(app_url('admin/login'))?>" method="post" class="admin-login-form"><?=csrf_field()?>
                <label class="sr-only" for="admin-identitas">Username atau email</label>
                <div class="admin-login-input"><?=$svg('<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>')?><input id="admin-identitas" type="text" name="email" required autocomplete="username" value="<?=e(old('email'))?>" placeholder="Username atau email"></div>
                <label class="sr-only" for="admin-password">Kata sandi</label>
                <div class="admin-login-input"><?=$svg('<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/>')?><input id="admin-password" type="password" name="password" required autocomplete="current-password" placeholder="Kata sandi"><button type="button" class="admin-password-toggle" aria-label="Tampilkan kata sandi" aria-pressed="false"><?=icon('eye')?></button></div>
                <button class="admin-login-submit" type="submit">Masuk ke Dashboard <?=icon('arrow')?></button>
            </form>
            <a class="admin-login-back" href="<?=e(app_url())?>"><?=icon('arrow')?> Kembali ke website</a>
        </section>
    </div>
</main>
<script>(function(){var t=document.querySelector('.admin-password-toggle'),i=document.getElementById('admin-password');if(t&&i)t.addEventListener('click',function(){var v=i.type==='password';i.type=v?'text':'password';t.setAttribute('aria-pressed',v?'true':'false');t.setAttribute('aria-label',v?'Sembunyikan kata sandi':'Tampilkan kata sandi')})})();</script>
</body>
</html>
