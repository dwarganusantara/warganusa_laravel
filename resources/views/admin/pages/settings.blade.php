<?php
/* Pengaturan global saja. Teks tiap halaman diedit dari editor halamannya (config/page_texts.php),
   harga paket dari editor paket, agar tidak ada isian yang sama di dua tempat. */
$field=static function(string $key,string $label,array $o=[]) use($settings): string {
    $value=old($key,$settings[$key]??'');
    $attrs=' name="'.e($key).'"'.(isset($o['max'])?' maxlength="'.(int)$o['max'].'"':'').(!empty($o['req'])?' required':'').(isset($o['ph'])?' placeholder="'.e($o['ph']).'"':'');
    return '<label>'.$label.'<span class="field-icon">'.icon($o['icon']??'pencil').'<input'.$attrs.' type="'.($o['type']??'text').'" value="'.e($value).'"></span>'.(isset($o['hint'])?'<small>'.$o['hint'].'</small>':'').'</label>';
};
$section=static function(string $no,string $title,string $desc): string {
    return '<div class="settings-section-heading"><span>'.$no.'</span><div><h2>'.$title.'</h2><p>'.$desc.'</p></div></div>';
};
$editorUrl=static function(string $slug) use($pages): ?string {
    if($slug==='tentang-kami') return app_url('admin/company-profile');
    return isset($pages[$slug])?app_url('admin/konten/'.$pages[$slug]->id.'/edit'):NULL;
};
$shortcuts=[
    ['beranda','Beranda','home','Judul bagian, deskripsi hero, alasan memilih, dan statistik.'],
    ['produk','Produk & Demo','grid','Hero katalog, langkah mencoba demo, dan bar bantuan.'],
    ['harga','Halaman Paket Promo','crown','Hero, judul promo/reguler, tabel perbandingan, dan keunggulan.'],
    ['tentang-kami','Company Profile','users','Hero, ringkasan, visi, misi, nilai, ajakan, dan PDF.'],
];
?>
<section class="content-hero">
    <div class="content-hero-text"><span class="content-hero-icon"><?=icon('settings')?></span><div><span class="content-hero-eyebrow">Konfigurasi</span><h1>Pengaturan Website</h1><p>Identitas, kontak, dan label menu yang dipakai di seluruh website. Teks tiap halaman diedit langsung dari editor halamannya.</p></div></div>
    <div class="content-hero-art" aria-hidden="true"><span class="preview-laptop"><img src="<?=e(asset_url('assets/mockups/2.webp'))?>" alt="" loading="lazy" decoding="async"></span><span class="preview-phone"><img src="<?=e(asset_url('assets/mockups/2.webp'))?>" alt="" loading="lazy" decoding="async"></span></div>
</section>
<form class="settings-form" method="post" action="<?=e(app_url('admin/pengaturan'))?>"><?=csrf_field()?><?=method_field('PUT')?>
    <div class="settings-layout">
        <section class="panel settings-section"><?=$section('01','Identitas Website','Informasi yang tampil di header, footer, SEO, dan tombol konsultasi.')?>
            <div class="settings-fields">
                <?=$field('brand','Nama brand',['icon'=>'grid','req'=>TRUE,'max'=>100])?>
                <?=$field('tagline','Tagline',['icon'=>'pencil','req'=>TRUE,'max'=>180])?>
                <?=$field('pic','Nama penanggung jawab',['icon'=>'users','req'=>TRUE,'max'=>100])?>
                <?=$field('phone','WhatsApp <small class="label-note">(kode negara, tanpa + atau spasi)</small>',['icon'=>'phone','req'=>TRUE])?>
                <?=$field('email','Email kontak',['icon'=>'mail','type'=>'email','req'=>TRUE,'max'=>150])?>
                <?=$field('description','Deskripsi SEO umum',['icon'=>'file','req'=>TRUE,'max'=>300])?>
            </div>
        </section>
        <section class="panel settings-section"><?=$section('02','Lokasi &amp; Jadwal','Tampil di halaman Kontak. Kosongkan untuk memakai informasi layanan bawaan.')?>
            <div class="settings-fields settings-fields-2">
                <?=$field('location','Lokasi / wilayah layanan',['icon'=>'pin','max'=>150,'ph'=>'Contoh: Tangerang Selatan, Indonesia'])?>
                <?=$field('service_hours','Jadwal konsultasi',['icon'=>'calendar','max'=>100,'ph'=>'Contoh: Senin–Sabtu, 08.00–17.00 WIB'])?>
            </div>
        </section>
        <section class="panel settings-section"><?=$section('03','Label Menu Utama','Nama menu publik dapat disesuaikan tanpa mengubah alamat halaman atau isi konten.')?>
            <div class="settings-fields settings-fields-2">
                <?=$field('nav_company_label','Menu Company Profile',['icon'=>'users','max'=>40,'req'=>TRUE])?>
                <?=$field('nav_promo_label','Menu Paket Promo',['icon'=>'crown','max'=>40,'req'=>TRUE])?>
            </div>
        </section>
        <section class="panel settings-section"><?=$section('04','Teks Halaman','Teks khusus tiap halaman kini diedit dari editor halamannya, sehingga cukup diisi di satu tempat. Harga paket diatur di editor tiap paket pada menu Paket Promo.')?>
            <div class="settings-shortcuts">
                <?php foreach($shortcuts as [$slug,$label,$ico,$desc]): $url=$editorUrl($slug); if(!$url) continue; ?>
                <a href="<?=e($url)?>"><span><?=icon($ico)?></span><div><b><?=e($label)?></b><small><?=e($desc)?></small></div><?=icon('arrow')?></a>
                <?php endforeach; ?>
                <a href="<?=e(app_url('admin/konten',['type'=>'package']))?>"><span><?=icon('layers')?></span><div><b>Harga Paket &amp; Promo Event</b><small>Harga paket reguler dan promo event.</small></div><?=icon('arrow')?></a>
            </div>
        </section>
    </div>
    <div class="settings-save appearance-save"><span><?=icon('star')?> Perubahan langsung diterbitkan ke website publik.</span><button class="btn" type="submit"><?=icon('check')?> Simpan Pengaturan</button></div>
</form>
