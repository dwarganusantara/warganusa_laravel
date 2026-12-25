<?php
$user_icon='<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>';
$lock_icon='<svg class="admin-svg" aria-hidden="true"><use href="#i-lock"></use></svg>';
$password_field=static function(string $name,string $label,string $placeholder,string $autocomplete,bool $hint=FALSE) use($lock_icon): string {
    return '<label>'.e($label).' <span class="req">*</span><span class="field-icon">'.$lock_icon
        .'<input name="'.e($name).'" type="password" required'.($name==='password'?' minlength="12"':'').' autocomplete="'.e($autocomplete).'" placeholder="'.e($placeholder).'">'
        .'<button type="button" class="password-eye" aria-label="Tampilkan '.e(strtolower($label)).'" aria-pressed="false">'.icon('eye').'</button></span>'
        .($hint?'<small>Minimal 12 karakter, dengan huruf besar, huruf kecil, dan angka.</small>':'').'</label>';
};
?>
<section class="content-hero">
    <div class="content-hero-text"><span class="content-hero-icon"><?=icon('users')?></span><div><span class="content-hero-eyebrow">Akses CMS</span><h1>Pengguna Admin</h1><p>Semua akun di sini memiliki akses administrator untuk mengelola CMS.</p></div></div>
    <div class="content-hero-art" aria-hidden="true"><span class="preview-laptop"><img src="<?=e(asset_url('assets/mockups/2.webp'))?>" alt="" loading="lazy" decoding="async"></span><span class="hero-group"><?=icon('users')?></span><span class="hero-shield"><?=icon('shield')?></span></div>
</section>
<section class="panel users-panel">
    <div class="panel-heading"><span class="panel-icon plain"><?=icon('users')?></span><h2>Daftar Administrator <span class="badge"><?=count($users)?> akun</span></h2></div>
    <div class="table-scroll"><table class="content-table users-table">
        <thead><tr><th>Nama</th><th>Email</th><th>Hak Akses</th><th class="col-actions">Aksi</th></tr></thead>
        <tbody><?php foreach($users as $user): $is_me=(int)$user->id===(int)$auth_user->id; ?><tr>
            <td><span class="content-title"><span class="inquiry-avatar" aria-hidden="true"><?=e(mb_strtoupper(mb_substr($user->name,0,1)))?></span><b><?=e($user->name)?><?=$is_me?' (Anda)':''?></b><?php if($is_me): ?><span class="badge">Aktif</span><?php endif; ?></span></td>
            <td><span class="user-email"><?=icon('mail')?><?=e($user->email)?></span></td>
            <td><span class="badge role-badge"><?=icon('crown')?>Administrator</span></td>
            <td class="col-actions"><?php if($is_me): ?><button type="button" class="row-action edit" data-edit-profile title="Edit akun Anda" aria-label="Edit akun Anda"><?=icon('pencil')?></button><?php else: ?><span class="muted-dash" aria-label="Tidak ada aksi">—</span><?php endif; ?></td>
        </tr><?php endforeach; ?></tbody>
    </table></div>
</section>
<div class="user-grid user-grid-single">
    <form class="panel user-form" action="<?=e(app_url('admin/pengguna'))?>" method="post" autocomplete="off"><?=csrf_field()?>
        <div class="panel-heading"><span class="panel-icon"><?=$user_icon?></span><div><h2>Tambah Administrator</h2><p>Buat akun administrator baru untuk membantu pengelolaan CMS.</p></div><span class="user-form-deco" aria-hidden="true"><?=icon('users')?></span></div>
        <label>Nama <span class="req">*</span><span class="field-icon"><?=$user_icon?><input name="name" required value="<?=e(old('name'))?>" maxlength="100" placeholder="Masukkan nama lengkap"></span></label>
        <label>Email <span class="req">*</span><span class="field-icon"><?=icon('mail')?><input name="email" type="email" required value="<?=e(old('email'))?>" placeholder="Masukkan alamat email"></span></label>
        <?=$password_field('password','Kata Sandi','Masukkan kata sandi','new-password',TRUE)?>
        <?=$password_field('password_confirmation','Konfirmasi Kata Sandi','Ulangi kata sandi','new-password')?>
        <button class="btn user-submit" type="submit"><span aria-hidden="true">+</span> Tambah Administrator</button>
    </form>
</div>
<?php
$profileErrors=session('profile_errors');
$pwErrors=session('password_errors');
$openTab=$pwErrors?'password':($profileErrors?'profile':'');
$errorList=static function($errors,string $title): string {
    if(!is_array($errors)||!$errors) return '';
    $html='<div class="alert error" role="alert"><b>'.e($title).'</b><ul>';
    foreach($errors as $messages) foreach((array)$messages as $message) $html.='<li>'.e($message).'</li>';
    return $html.'</ul></div>';
};
?>
<style>
.user-grid-single{grid-template-columns:minmax(0,760px)!important}
.profile-dialog{width:min(480px,calc(100vw - 32px));border:0;border-radius:18px;padding:0;box-shadow:0 24px 60px #0d3b2040}
.profile-dialog::backdrop{background:#0b2a1a66}
.profile-dialog .pd-wrap{padding:22px 22px 20px}
.profile-dialog form{margin:0;padding:0;display:grid;gap:12px;box-shadow:none;background:none;border:0}
.profile-dialog form[hidden]{display:none}
.profile-dialog .pd-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px}
.profile-dialog .pd-head h2{margin:0;font-size:19px}
.profile-dialog .pd-x{border:0;background:#eef5f0;border-radius:50%;width:34px;height:34px;font-size:20px;line-height:1;cursor:pointer;color:#13261c}
.profile-dialog .pd-tabs{display:grid;grid-template-columns:1fr 1fr;gap:4px;padding:4px;margin-bottom:14px;border-radius:12px;background:#eef5f0}
.profile-dialog .pd-tabs button{border:0;border-radius:9px;padding:9px;font:inherit;font-weight:700;font-size:14px;color:#46564d;background:none;cursor:pointer}
.profile-dialog .pd-tabs button[aria-selected=true]{background:#fff;color:#0d6b34;box-shadow:0 2px 6px #0d3b201a}
.profile-dialog .pd-actions{display:flex;justify-content:flex-end;margin-top:4px}
.row-action.edit{cursor:pointer}
.profile-dialog .pd-user{position:absolute!important;width:1px!important;height:1px!important;padding:0!important;border:0!important;opacity:0;pointer-events:none;overflow:hidden}
</style>
<dialog class="profile-dialog" id="edit-profil" aria-labelledby="edit-profil-title"<?=$openTab!==''?' data-open="'.$openTab.'"':''?>>
  <div class="pd-wrap">
    <div class="pd-head"><h2 id="edit-profil-title">Edit Akun Anda</h2><button type="button" class="pd-x" data-close-profile aria-label="Tutup">×</button></div>
    <div class="pd-tabs" role="tablist" aria-label="Edit akun">
        <button type="button" role="tab" id="pd-tab-profile" aria-controls="pd-profile" aria-selected="true" data-pd-tab="profile">Profil</button>
        <button type="button" role="tab" id="pd-tab-password" aria-controls="ubah-password" aria-selected="false" data-pd-tab="password">Kata Sandi</button>
    </div>
    <form class="user-form" id="pd-profile" role="tabpanel" aria-labelledby="pd-tab-profile" action="<?=e(app_url('admin/profil'))?>" method="post"><?=csrf_field()?><?=method_field('PUT')?>
        <?=$errorList($profileErrors,'Profil belum disimpan:')?>
        <label>Nama <span class="req">*</span><span class="field-icon"><?=$user_icon?><input name="name" required maxlength="100" value="<?=e($profileErrors?old('name'):$auth_user->name)?>"></span></label>
        <label>Email <span class="req">*</span><span class="field-icon"><?=icon('mail')?><input name="email" type="email" required maxlength="150" value="<?=e($profileErrors?old('email'):$auth_user->email)?>"></span></label>
        <div class="pd-actions"><button class="btn user-submit" type="submit"><?=icon('check')?> Simpan Perubahan</button></div>
    </form>
    <form class="user-form" id="ubah-password" role="tabpanel" aria-labelledby="pd-tab-password" action="<?=e(app_url('admin/password'))?>" method="post" hidden><?=csrf_field()?><?=method_field('PUT')?>
        <?=$errorList($pwErrors,'Kata sandi belum diperbarui:')?>
        <?php // Penanda akun untuk password manager browser (tidak dikirim): tanpa ini browser bertanya "Select which login to update". ?>
        <input type="text" class="pd-user" autocomplete="username" value="<?=e(!empty($auth_user->username)?$auth_user->username:$auth_user->email)?>" readonly aria-hidden="true" tabindex="-1">
        <?=$password_field('current_password','Kata sandi saat ini','Masukkan kata sandi saat ini','current-password')?>
        <?=$password_field('password','Kata sandi baru','Masukkan kata sandi baru','new-password',TRUE)?>
        <?=$password_field('password_confirmation','Konfirmasi kata sandi baru','Ulangi kata sandi baru','new-password')?>
        <div class="pd-actions"><button class="btn user-submit" type="submit"><?=icon('refresh')?> Perbarui Kata Sandi</button></div>
    </form>
  </div>
</dialog>
<script>(function(){
    [].forEach.call(document.querySelectorAll('.password-eye'),function(b){var input=b.previousElementSibling;b.addEventListener('click',function(){var show=input.type==='password';input.type=show?'text':'password';b.setAttribute('aria-pressed',String(show));b.setAttribute('aria-label',(show?'Sembunyikan':'Tampilkan')+b.getAttribute('aria-label').replace(/^\S+/,''));});});
    var dlg=document.getElementById('edit-profil'), panels={profile:document.getElementById('pd-profile'),password:document.getElementById('ubah-password')};
    function show(tab){
        Object.keys(panels).forEach(function(k){panels[k].hidden=k!==tab;document.querySelector('[data-pd-tab="'+k+'"]').setAttribute('aria-selected',String(k===tab));});
        var first=panels[tab].querySelector('input:not([type=hidden]):not(.pd-user)'); if(first) first.focus();
    }
    function open(tab){var menu=document.querySelector('.admin-profile-menu'); if(menu) menu.open=false; if(!dlg.open) dlg.showModal(); show(tab);}
    [].forEach.call(document.querySelectorAll('[data-pd-tab]'),function(b){b.addEventListener('click',function(){show(b.getAttribute('data-pd-tab'));});});
    [].forEach.call(document.querySelectorAll('[data-edit-profile]'),function(b){b.addEventListener('click',function(){open('profile');});});
    [].forEach.call(dlg.querySelectorAll('[data-close-profile]'),function(b){b.addEventListener('click',function(){dlg.close();});});
    // Menu "Ubah Password" (dropdown akun) menuju #ubah-password: buka pop-up di tab Kata Sandi.
    [].forEach.call(document.querySelectorAll('a[href$="#ubah-password"]'),function(a){a.addEventListener('click',function(ev){ev.preventDefault();open('password');});});
    dlg.addEventListener('close',function(){if(location.hash==='#ubah-password') history.replaceState(null,'',location.pathname+location.search);});
    if(dlg.hasAttribute('data-open')) open(dlg.getAttribute('data-open'));
    else if(location.hash==='#ubah-password') open('password');
})();</script>