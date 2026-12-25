<?php
$is_new=$content->id===NULL;
$isCompanyProfile=$content->slug==='tentang-kami';
$public_url=app_url(content_public_path($content));
$features=old('features',implode("\n",$content->features??[]));
$image=old('image',$content->image);
$is_pair=in_array($content->slug,['keunggulan','kontak'],TRUE);
$default_art=$content->type==='product'?product_art_slot($content,'detail'):(config('dwn.hero_art')[$content->slug]??'home');
$is_promo=$content->type==='promo';
$deletable=!$is_new&&in_array($content->type,['product','promo'],TRUE);
$noun=$is_promo?'Promo':'Produk';
$back=app_url('admin/konten',$content->type==='page'?[]:['type'=>$is_promo?'package':$content->type]);
$promo=$is_promo?($is_new?['active'=>TRUE,'start'=>'','end'=>'','price'=>'','price_normal'=>'','price_note'=>'','template'=>'akhir-tahun','state'=>'new','state_label'=>'Belum disimpan']:promo_info($content,$settings)):NULL;
$catalogMeta=$content->type==='product'?product_catalog_meta($content,$settings):NULL;
$catalogCategories=$content->type==='product'?config('dwn.product_catalog_categories'):[];
// Halaman statis: hanya tampilkan isian yang benar-benar dipakai halaman itu agar tidak dobel dengan Teks Halaman.
$is_page=$content->type==='page';

$pageTextSections=$is_page?(config('dwn.page_texts')[$content->slug]??[]):[];
$titleSeoOnly=$is_page&&in_array($content->slug,['harga','tentang-kami'],TRUE);
$bodySeoOnly=$is_page&&in_array($content->slug,['beranda','harga','tentang-kami'],TRUE);
$showSubtitle=!$is_page||$content->slug==='produk';
$showFeatures=!$is_page||in_array($content->slug,['kontak','keunggulan'],TRUE);
// Halaman statis dengan Teks Halaman memakai tampilan bertab bergaya 3D agar tidak perlu menggulir panjang.
$tabbed=!$is_new&&$is_page&&$pageTextSections;
$art3d=static function(string $name): string { return e(asset_url('assets/dash3d/'.$name.'.png')); };
$editorSpriteMap=['beranda'=>'home','tentang-kami'=>'users','produk'=>'grid','keunggulan'=>'star','harga'=>'crown','kontak'=>'chat'];
$editorSprite=$editorSpriteMap[$content->slug]??($is_promo?'crown':($content->type==='product'?'grid':'home'));
$tabs=[];
$ct3Group=$content->slug==='tentang-kami'?'Profil Perusahaan':'Teks Halaman';
$ct3Subtitle=$content->slug==='tentang-kami'?'Kelola profil dan identitas perusahaan':'Kelola teks dan tampilan halaman '.$content->title;
if($tabbed) {
    $tabs[]=['utama','Konten Utama','cp-tab-edit'];
    $fallback=['cp-tab-pages','stat-product','act-settings','act-promo'];
    foreach($pageTextSections as $i=>[$secTitle]) {
        $plain=html_entity_decode(strip_tags($secTitle),ENT_QUOTES,'UTF-8');
        $low=strtolower($plain);
        $ic=$fallback[$i%count($fallback)];
        foreach(['hero'=>'cp-tab-pages','visi'=>'cp-tab-shield','nilai'=>'cp-tab-shield','keunggulan'=>'cp-tab-shield','ajakan'=>'cp-tab-chat','konsultasi'=>'cp-tab-chat','faq'=>'cp-tab-chat','kontak'=>'stat-mail','harga'=>'act-promo','paket'=>'act-promo','perbandingan'=>'act-promo','produk'=>'stat-product','demo'=>'act-settings'] as $needle=>$file) if(strpos($low,$needle)!==false) { $ic=$file; break; }
        $tabs[]=['bagian-'.($i+1),e($plain),$ic];
    }
    $tabs[]=['media',$isCompanyProfile?'PDF Company Profile':'Gambar','cp-tab-media'];
}
$idMonths=['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$updatedLabel=$content->updated_at?date('j',strtotime($content->updated_at)).' '.$idMonths[(int)date('n',strtotime($content->updated_at))].' '.date('Y · H.i',strtotime($content->updated_at)).' WIB':'-';
?>
<?php ob_start(); ?>
        <?php if(!$isCompanyProfile): ?>
        <section class="panel image-panel">
            <div class="panel-heading"><img class="ct3-head-art" src="<?=$art3d('act-media')?>" alt="" aria-hidden="true"><div><h2>Gambar Konten</h2><p>Pilih gambar utama atau ilustrasi konten.</p></div></div>
            <div class="image-preview">
                <div class="image-preview-frame">
                    <div data-image-default<?=$image?' hidden':''?>><?=$content->type==='product'?product_art((object)['slug'=>$content->slug,'title'=>$content->title?:'Produk Baru','image'=>NULL],'detail',''):art($default_art)?></div>
                    <img data-image-custom src="<?=e($image?asset_url('storage/'.$image):'')?>" alt=""<?=$image?'':' hidden'?>>
                </div>
                <div class="image-preview-tools"><button type="button" class="row-action edit" data-image-change title="Ganti gambar" aria-label="Ganti gambar"><?=icon('pencil')?></button><button type="button" class="row-action remove" data-image-clear title="Pakai ilustrasi bawaan" aria-label="Hapus gambar pilihan dan pakai ilustrasi bawaan"><?=icon('x')?></button></div>
            </div>
            <label class="image-label" for="image-select">Pilih dari pustaka media</label>
            <span class="field-icon"><?=icon('image')?><select name="image" id="image-select"><option value="">Gunakan ilustrasi bawaan</option><?php foreach($media as $file): ?><option value="<?=e($file->path)?>" data-url="<?=e(asset_url('storage/'.$file->path))?>"<?=$image===$file->path?' selected':''?>><?=e($file->name)?></option><?php endforeach; ?></select></span>
            <p class="image-note">Unggah gambar melalui menu Media &amp; Galeri, kemudian pilih di sini.</p>
            <a class="text-link" href="<?=e(app_url('admin/media'))?>" target="_blank" rel="noopener"><?=icon('image')?> Buka pustaka media →</a>
        </section>
        <?php endif; ?>
<?php $imagePanel=ob_get_clean(); ob_start(); ?>
        <?php if(!$is_new&&$isCompanyProfile): $companyDocument=company_profile_document($settings); ?>
        <section class="panel company-pdf-panel">
            <div class="panel-heading"><img class="ct3-head-art" src="<?=$art3d('stat-page')?>" alt="" aria-hidden="true"><div><h2>PDF Company Profile</h2><p>Dokumen aktif pada tombol unduhan website.</p></div></div>
            <?php if($companyDocument['exists']): ?>
            <a class="company-pdf-current" href="<?=e($companyDocument['url'])?>"><?=icon('file')?><span><b><?=e($companyDocument['name'])?></b><small><?=e(number_format($companyDocument['size']/1024/1024,1,',','.'))?> MB<?php if($companyDocument['updated_at']!==''): ?> · diperbarui <?=e(date('d M Y, H:i',strtotime($companyDocument['updated_at'])))?> WIB<?php endif; ?></small></span><?=icon('download')?></a>
            <?php else: ?><p class="image-note">Belum ada PDF Company Profile aktif.</p><?php endif; ?>
            <label for="company-profile-pdf">Ganti PDF <span class="req">*</span></label>
            <input id="company-profile-pdf" name="company_profile_pdf" type="file" accept="application/pdf,.pdf" required form="company-profile-pdf-upload">
            <small class="field-hint">PDF maksimal 50 MB. Versi baru langsung menggantikan tautan unduhan publik.</small>
            <button class="btn publish-save" type="submit" form="company-profile-pdf-upload"><?=icon('download')?> Upload &amp; Aktifkan PDF</button>
        </section>
        <?php endif; ?>
<?php $pdfPanel=ob_get_clean(); ?>
<?php if($tabbed): ?>
<section class="ct3-hero cp3-hero">
    <img class="cp3-hero-icon" src="<?=$art3d('cp-hero-card')?>" width="148" height="122" alt="" aria-hidden="true">
    <div class="cp3-hero-text">
        <h1><?=e($title)?></h1>
        <p><?=e($ct3Subtitle)?></p>
    </div>
    <span class="cp3-pill"><?=icon('check')?>Terbit</span>
    <img class="cp3-hero-art" src="<?=$art3d('hero-town')?>" width="662" height="148" alt="" aria-hidden="true">
</section>
<?php else: ?>
<section class="ct3-hero editor3d-hero">
    <span class="editor3d-topic-art editor3d-topic-<?=e($editorSprite)?>" aria-hidden="true"></span>
    <div class="ct3-hero-text">
        <span class="ct3-eyebrow"><?=icon($is_new?'layers':'pencil')?><?=$is_new?$noun.' Baru':($is_promo?'Promo Event':e($title))?></span>
        <h1><?=e($is_new?'Tambah '.$noun:$content->title)?></h1>
        <p><?=$tabbed?'Perbarui konten halaman per bagian melalui tab di bawah. Semua tab disimpan sekaligus.':($is_promo?'Atur informasi, harga, periode, gambar, dan status tayang promo dalam satu tempat.':($is_new?'Lengkapi detail konten lalu terbitkan langsung ke website.':'Perbarui seluruh detail konten yang ditampilkan pada website publik.'))?></p>
    </div>
    <?php if(!$is_new): ?><a class="ct3-live" href="<?=e($public_url)?>" target="_blank" rel="noopener"><?=icon('eye')?>Lihat Halaman</a><?php endif; ?>
    <img class="ct3-hero-art" src="<?=e(asset_url('assets/admin-page-hero-v1.webp'))?>" width="330" height="220" alt="" aria-hidden="true">
</section>
<?php endif; ?>
<form action="<?=e(app_url($is_new?'admin/konten':'admin/konten/'.$content->id))?>" method="post" class="editor-grid content-editor ct3-editor editor3d-form<?=$tabbed?' is-tabbed':''?>"><?=csrf_field()?><?=$is_new?'<input type="hidden" name="type" value="'.e($content->type).'">':method_field('PUT')?>
    <div class="editor-column">
    <?php if($is_promo): ?>
    <div class="ct3-tabs promo-tabs" role="tablist" aria-label="Bagian promo" data-ct3-tabs>
        <?php foreach([['info','Informasi','Judul, label & tombol','cp-tab-edit'],['harga','Harga &amp; Periode','Status, tanggal & harga','act-promo'],['gambar','Gambar &amp; Template','Template kartu promo','cp-tab-media'],['fitur','Fitur','Poin keunggulan promo','stat-page']] as $n=>[$id,$label,$hint,$ic]): ?>
        <button type="button" role="tab" id="ct3-tab-<?=$id?>" aria-controls="ct3-panel-<?=$id?>" aria-selected="<?=$n===0?'true':'false'?>" tabindex="<?=$n===0?'0':'-1'?>" data-tab="<?=$id?>">
            <i class="ct3-num" aria-hidden="true"><?=sprintf('%02d',$n+1)?></i><span class="ct3-tab-art"><img src="<?=$art3d($ic)?>" alt="" aria-hidden="true"></span><span><b><?=$label?></b><small><?=$hint?></small></span>
        </button>
        <?php endforeach; ?>
    </div>
    <div class="ct3-panel" role="tabpanel" id="ct3-panel-info" aria-labelledby="ct3-tab-info" data-tab-panel="info">
    <?php endif; ?>
    <?php if($tabbed): ?>
    <div class="ct3-tabs" role="tablist" aria-label="Bagian halaman" data-ct3-tabs>
        <?php foreach($tabs as $n=>[$id,$label,$ic]): ?>
        <button type="button" role="tab" id="ct3-tab-<?=$id?>" aria-controls="ct3-panel-<?=$id?>" aria-selected="<?=$n===0?'true':'false'?>" tabindex="<?=$n===0?'0':'-1'?>" data-tab="<?=$id?>">
            <i class="ct3-num" aria-hidden="true"><?=sprintf('%02d',$n+1)?></i><span class="ct3-tab-art"><img src="<?=$art3d($ic)?>" alt="" aria-hidden="true"></span><b><?=$label?></b>
        </button>
        <?php endforeach; ?>
    </div>
    <div class="ct3-panel" role="tabpanel" id="ct3-panel-utama" aria-labelledby="ct3-tab-utama" data-tab-panel="utama">
    <?php endif; ?>
    <section class="panel editor-main<?=$tabbed?' ct3-section':''?>">
        <?php if($tabbed): ?>
        <header class="ct3-section-head"><span class="ct3-kicker">01 / <?=e($ct3Group)?></span><h2>Konten Utama</h2><p>Judul halaman dan deskripsi singkat yang muncul di tab browser dan hasil pencarian.</p></header>
        <?php else: ?>
        <div class="panel-heading"><img class="ct3-head-art" src="<?=$art3d('act-edit')?>" alt="" aria-hidden="true"><h2>Konten Utama</h2><a class="text-link" href="<?=e($back)?>">← Kembali ke Daftar</a></div>
        <?php endif; ?>
        <label><?=$titleSeoOnly?'Judul halaman <small class="label-note">(tab browser &amp; SEO; judul hero diatur di Teks Halaman)</small>':'Judul'?> <span class="req">*</span><span class="field-icon"><b class="field-glyph" aria-hidden="true">T</b><input name="title" required maxlength="180" value="<?=e(old('title',$content->title))?>" data-count></span></label>
        <?php if($is_new&&!$is_promo): ?><label>Alamat URL (slug) <span class="req">*</span><span class="field-icon slug-field"><b class="field-glyph slug-prefix" aria-hidden="true">/produk/</b><input name="slug" required maxlength="80" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="<?=e(old('slug'))?>" placeholder="contoh: koperasi-digital" data-slug></span><small class="field-hint">Huruf kecil, angka, dan tanda hubung. Terisi otomatis dari judul dan tidak bisa diubah setelah disimpan.</small></label>
        <?php elseif($content->type==='product'): ?><p class="slug-readonly"><?=icon('globe')?> Alamat halaman: <a href="<?=e($public_url)?>" target="_blank" rel="noopener">/<?=e(content_public_path($content))?></a></p><?php endif; ?>
        <?php if($showSubtitle): ?><label><?=$is_promo?'Label / Nama Event':($content->slug==='produk'?'Label hero':'Subjudul')?><span class="field-icon"><?=icon(content_icon($content))?><input name="subtitle" maxlength="255" value="<?=e(old('subtitle',$content->subtitle))?>"<?=$is_promo?' placeholder="Contoh: Promo Ramadhan 2026"':''?> data-count></span></label><?php endif; ?>
        <?php if($is_promo): $pv=static function(string $field) use($promo){ return old('promo_'.$field,$promo[$field]); }; $active=old('promo_active',$promo['active']?'1':'0')==='1'; ob_start(); ?>
        <fieldset class="settings-price promo-fields">
            <legend>Harga &amp; Periode Promo</legend>
            <label class="promo-switch"><input type="hidden" name="promo_active" value="0"><input type="checkbox" name="promo_active" value="1"<?=$active?' checked':''?>><span>Aktifkan promo <small>Matikan untuk menyembunyikan promo tanpa menghapusnya.</small></span></label>
            <label>Tanggal mulai (opsional)<input type="date" name="promo_start" value="<?=e($pv('start'))?>"<?=field_error('promo_start')?' aria-invalid="true"':''?>></label>
            <label>Tanggal berakhir (opsional)<input type="date" name="promo_end" value="<?=e($pv('end'))?>"<?=field_error('promo_end')?' aria-invalid="true"':''?>></label>
            <span class="promo-fields-gap" aria-hidden="true"></span>
            <label>Harga normal / coret <span class="req">*</span><input name="promo_price_normal" value="<?=e($pv('price_normal'))?>" maxlength="60" required placeholder="Contoh: 149.000"<?=field_error('promo_price_normal')?' aria-invalid="true"':''?>><?php if(field_error('promo_price_normal')): ?><small class="field-error"><?=e(field_error('promo_price_normal'))?></small><?php endif; ?></label>
            <label>Harga promo <span class="req">*</span><input name="promo_price" value="<?=e($pv('price'))?>" maxlength="60" required placeholder="Contoh: 99.000 atau Mulai Rp50.000"<?=field_error('promo_price')?' aria-invalid="true"':''?>><?php if(field_error('promo_price')): ?><small class="field-error"><?=e(field_error('promo_price'))?></small><?php endif; ?></label>
            <label>Keterangan (opsional)<input name="promo_price_note" value="<?=e($pv('price_note'))?>" maxlength="40" placeholder="Contoh: / bulan"></label>
            <?php $dsc=promo_discount((string)$pv('price_normal'),(string)$pv('price')); ?>
            <small class="settings-price-preview">Semua promo tampil dengan kartu diskon baku: harga normal dicoret dan pita <b>Hemat %</b> yang dihitung otomatis dari harga normal dan harga promo<?=$dsc?' (saat ini: <b>Hemat '.$dsc.'%</b>)':''?>. Isi harga dengan angka (Rp ditambahkan otomatis); harga promo boleh berawalan teks seperti <code>Mulai Rp50.000</code>. Kosongkan tanggal agar promo berlaku tanpa batas waktu.</small>
        </fieldset>
        <?php $promoPriceHtml=ob_get_clean(); ob_start(); $tplValue=(string)old('promo_template',$promo['template']??''); ?>
        <fieldset class="settings-price promo-template-field">
            <legend>Template Gambar Promo</legend>
            <p class="promo-template-note">Pilih gambar baku untuk kartu promo di halaman <b>Promo Terbaru</b>. Template juga menentukan warna kartu (hijau, krem, merah, biru navy, atau ungu).</p>
            <?php $tplAll=promo_templates(); $tplCats=promo_template_categories(); $tplCurrentCat=$tplAll[$tplValue][4]??'semua'; $tplCount=array_count_values(array_column($tplAll,4)); ?>
            <div class="promo-template-filter" role="group" aria-label="Filter kategori template" data-template-filter>
                <button type="button" data-cat="semua" aria-pressed="<?=$tplCurrentCat==='semua'?'true':'false'?>">Semua <i><?=count($tplAll)?></i></button>
                <?php foreach($tplCats as $catKey=>$catLabel): ?><button type="button" data-cat="<?=e($catKey)?>" aria-pressed="<?=$tplCurrentCat===$catKey?'true':'false'?>"><?=e($catLabel)?> <i><?=(int)($tplCount[$catKey]??0)?></i></button><?php endforeach; ?>
            </div>
            <div class="promo-template-grid" role="radiogroup" aria-label="Template gambar promo">
                <label class="promo-template-option<?=$tplValue===''?' is-checked':''?>" data-cat="semua" title="Template dipilih otomatis dari judul atau label promo (misalnya Lebaran, Natal, Imlek, Harbolnas).">
                    <input type="radio" name="promo_template" value=""<?=$tplValue===''?' checked':''?>>
                    <span class="promo-template-thumb promo-template-auto"><?=icon('refresh')?><small>Otomatis</small></span>
                    <span class="promo-template-meta"><b>Otomatis</b><small>Template dipilih otomatis dari judul atau label promo.</small></span>
                </label>
                <?php foreach($tplAll as $key=>[$label,$file,$theme,$desc,$tplCat]): ?>
                <label class="promo-template-option<?=$tplValue===$key?' is-checked':''?>" data-cat="<?=e($tplCat)?>" data-tpl-theme="<?=e($theme)?>" data-tpl-label="<?=e($label)?>" data-tpl-theme-label="Kartu <?=e(promo_theme_label($theme))?>" title="<?=e($label.' — '.$desc)?>"<?=$tplCurrentCat!=='semua'&&$tplCat!==$tplCurrentCat?' hidden':''?>>
                    <input type="radio" name="promo_template" value="<?=e($key)?>"<?=$tplValue===$key?' checked':''?>>
                    <span class="promo-template-thumb"><img src="<?=versioned_asset($file)?>" alt="" loading="lazy"></span>
                    <span class="promo-template-meta"><b><?=e($label)?></b><small><?=e($desc)?></small><em class="promo-template-theme theme-<?=e($theme)?>">Kartu <?=e(promo_theme_label($theme))?></em></span>
                </label>
                <?php endforeach; ?>
            </div>
            <?php if(field_error('promo_template')): ?><small class="field-error"><?=e(field_error('promo_template'))?></small><?php endif; ?>
        </fieldset>
        <?php /* Pop-up pratinjau: klik template -> lihat kartu promo seperti di halaman Promo Terbaru, lalu pakai atau batal. */ ?>
        <dialog class="tplpv-dialog" id="tplpv-dialog" aria-labelledby="tplpv-title">
            <div class="tplpv-head"><div><h2 id="tplpv-title">Pratinjau Template</h2><p data-tplpv-name></p></div><button type="button" class="tplpv-x" data-tplpv-close aria-label="Tutup">×</button></div>
            <p class="tplpv-hint">Seperti ini kartu promo tampil di halaman <b>Promo Terbaru</b>. Judul, label, harga, dan periode diambil dari isian form.</p>
            <div class="tplpv-stage">
                <article class="tplpv-card" data-tplpv-card>
                    <span class="tplpv-ribbon" data-tplpv-ribbon><small>Hemat</small><b data-tplpv-disc>0%</b></span>
                    <span class="tplpv-tag" data-tplpv-tag></span>
                    <div class="tplpv-media"><img alt="" data-tplpv-img></div>
                    <div class="tplpv-body">
                        <h3 data-tplpv-heading></h3>
                        <div class="tplpv-price"><s data-tplpv-normal></s><strong data-tplpv-price></strong><span data-tplpv-note></span></div>
                        <p class="tplpv-period" data-tplpv-period></p>
                        <div class="tplpv-actions"><span class="tplpv-btn">Pesan Promo →</span><span class="tplpv-link">Konsultasi</span></div>
                    </div>
                </article>
            </div>
            <div class="tplpv-foot"><span class="tplpv-theme" data-tplpv-theme></span><button type="button" class="btn-outline-green" data-tplpv-close>Batal</button><button type="button" class="btn" data-tplpv-use>Pakai Template Ini</button></div>
        </dialog>
        <style>
        .tplpv-dialog{width:min(560px,calc(100vw - 24px));padding:0;border:1px solid #e2d3a4;border-radius:20px;background:#fffef9;box-shadow:0 24px 60px rgba(5,40,30,.3)}
        .tplpv-dialog::backdrop{background:rgba(6,30,24,.5)}
        .tplpv-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;padding:18px 20px 4px}
        .tplpv-head h2{margin:0;font-size:20px;color:#0c2e26}.tplpv-head p{margin:2px 0 0;font-size:13px;color:#4b5f58}
        .tplpv-x{width:36px;height:36px;border:0;border-radius:10px;background:#eef4ee;font-size:22px;line-height:1;color:#0c2e26;cursor:pointer}
        .tplpv-hint{margin:6px 20px 12px;font-size:13px;color:#4b5f58}
        .tplpv-stage{padding:18px;margin:0 20px;border-radius:16px;background:linear-gradient(180deg,#fffdf6,#f4efe0)}
        .tplpv-card{position:relative;overflow:hidden;max-width:330px;margin:0 auto;padding:12px;border-radius:20px;color:#fff;box-shadow:0 14px 30px rgba(20,30,20,.25);background:linear-gradient(160deg,#0f7a55,#05523d)}
        .tplpv-card.theme-red{background:linear-gradient(160deg,#a11d30,#6a0f1c)}
        .tplpv-card.theme-purple{background:linear-gradient(160deg,#6b45bf,#3b2278)}
        .tplpv-card.theme-navy{background:linear-gradient(160deg,#21468d,#122452)}
        .tplpv-card.theme-cream{background:linear-gradient(160deg,#fffaf0,#f3e6c4);color:#163a2f}
        .tplpv-media{border-radius:12px;overflow:hidden;aspect-ratio:980/400;background:#0002}
        .tplpv-media img{display:block;width:100%;height:100%;object-fit:cover}
        .tplpv-tag{position:absolute;left:20px;top:20px;z-index:2;max-width:60%;padding:4px 10px;border-radius:999px;background:linear-gradient(180deg,#ffe7a0,#e9b949);color:#3a2806;font-size:11px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .tplpv-tag:empty{display:none}
        .tplpv-ribbon{position:absolute;right:20px;top:12px;z-index:2;display:grid;justify-items:center;padding:4px 10px 8px;border-radius:0 0 10px 10px;background:linear-gradient(180deg,#ffe7a0,#e9b949);color:#3a2806;line-height:1}
        .tplpv-ribbon small{font-size:9px;font-weight:800;letter-spacing:.06em;text-transform:uppercase}.tplpv-ribbon b{font-size:20px}
        .tplpv-body{padding:12px 4px 2px}
        .tplpv-body h3{margin:0 0 8px;font-size:19px;line-height:1.2;color:inherit}
        .tplpv-price{display:flex;flex-wrap:wrap;align-items:baseline;gap:2px 8px;padding:8px 12px;border:1px solid currentColor;border-color:rgba(255,255,255,.45);border-radius:12px}
        .theme-cream .tplpv-price{border-color:#d9c18a}
        .tplpv-price s{width:100%;font-size:12px;opacity:.8}.tplpv-price strong{font-size:22px;color:#ffd970}.theme-cream .tplpv-price strong{color:#a06d10}.tplpv-price span{font-size:12px}
        .admin-content .tplpv-card .tplpv-period,.admin-content .tplpv-card h3{color:inherit!important}
        .tplpv-period{margin:8px 0 0;font-size:12px;opacity:.9}.tplpv-period:empty{display:none}
        .tplpv-actions{display:grid;gap:8px;margin-top:10px}
        .tplpv-btn{display:block;padding:10px;border-radius:999px;background:linear-gradient(180deg,#ffe07a,#e6a82a);color:#3a2806;font-weight:800;text-align:center}
        .tplpv-link{display:block;padding:8px;border:1px solid rgba(255,255,255,.5);border-radius:999px;font-size:13px;font-weight:700;text-align:center}.theme-cream .tplpv-link{border-color:#d9c18a}
        .tplpv-foot{display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:16px 20px 18px}
        .tplpv-theme{margin-right:auto;font-size:12px;font-weight:700;color:#4b5f58}
        .tplpv-foot .btn,.tplpv-foot .btn-outline-green{width:auto!important;min-height:42px;padding:0 18px}
        </style>
        <?php $promoTemplateHtml=ob_get_clean(); endif; ?>
        <?php if($content->type==='package'): $priceKey='price_'.$content->slug; $prefix=old($priceKey.'_prefix',$settings[$priceKey.'_prefix']??''); $amount=old($priceKey,$settings[$priceKey]??''); $note=old($priceKey.'_note',$settings[$priceKey.'_note']??''); ?>
        <fieldset class="settings-price">
            <legend>Harga Paket</legend>
            <label>Awalan (opsional)<input name="<?=e($priceKey)?>_prefix" value="<?=e($prefix)?>" maxlength="30" placeholder="Contoh: Mulai"></label>
            <label>Nominal<input name="<?=e($priceKey)?>" value="<?=e($amount)?>" maxlength="60" placeholder="Contoh: 299.000"></label>
            <label>Keterangan (opsional)<input name="<?=e($priceKey)?>_note" value="<?=e($note)?>" maxlength="40" placeholder="Contoh: / bulan"></label>
            <small class="settings-price-preview">Tampil sebagai: <b><?=e(trim($prefix.' '.(preg_match('/^\d/',(string)$amount)?'Rp ':'').$amount.' '.$note))?></b>. Isi nominal dengan angka saja (Rp ditambahkan otomatis), atau teks seperti <code>Sesuai Kebutuhan</code>.</small>
        </fieldset>
        <?php endif; ?>
        <label><?=$bodySeoOnly?'Deskripsi SEO <small class="label-note">(cuplikan di hasil pencarian Google)</small>':'Deskripsi'?><span class="field-icon field-icon-top"><?=icon('sliders')?><textarea name="body" rows="<?=$bodySeoOnly?2:4?>" maxlength="10000" data-count><?=e(old('body',$content->body))?></textarea></span></label>
        <?php if($content->type==='product'): $catalogValue=static function(string $field) use($catalogMeta){ return old('catalog_'.$field,$catalogMeta[$field]??''); }; $catalogActive=old('catalog_active',$catalogMeta['active']?'1':'0')==='1'; ?>
        <fieldset class="settings-price catalog-admin-fields">
            <legend>Pengaturan Kartu Katalog</legend>
            <label class="catalog-admin-active"><input type="hidden" name="catalog_active" value="0"><input type="checkbox" name="catalog_active" value="1"<?=$catalogActive?' checked':''?>><span>Tampilkan di katalog <small>Matikan untuk menyembunyikan kartu tanpa menghapus produk.</small></span></label>
            <label>Nama pada kartu <span class="req">*</span><input name="catalog_name" required maxlength="180" value="<?=e($catalogValue('name'))?>" placeholder="Contoh: RT/RW Digital"<?=field_error('catalog_name')?' aria-invalid="true"':''?>></label>
            <label>Kategori <span class="req">*</span><select name="catalog_category" required<?=field_error('catalog_category')?' aria-invalid="true"':''?>><?php foreach($catalogCategories as $key=>$category): if($key==='semua') continue; ?><option value="<?=e($key)?>"<?=$catalogValue('category')===$key?' selected':''?>><?=e($category['label'])?></option><?php endforeach; ?></select></label>
            <label>Urutan <span class="req">*</span><input name="catalog_order" required type="number" min="0" max="9999" value="<?=e($catalogValue('order'))?>"<?=field_error('catalog_order')?' aria-invalid="true"':''?>><small class="field-hint">Angka kecil tampil lebih dahulu.</small></label>
            <label class="catalog-admin-description">Deskripsi singkat<textarea name="catalog_description" rows="2" maxlength="255" placeholder="Satu kalimat ringkas untuk kartu katalog."><?=e($catalogValue('description'))?></textarea></label>
            <small class="settings-price-preview">Thumbnail katalog mengikuti <b>Gambar Konten</b> di panel kanan. Jika kosong, produk bawaan memakai ilustrasi default.</small>
        </fieldset>
        <?php endif; ?>
        <?php if($content->type==='product'||$is_promo): ?><label>URL demo<?=$is_promo?' <small class="label-note">(opsional — tombol "Coba Demo" di kartu promo)</small>':''?><input name="url" type="url" value="<?=e(old('url',$content->url))?>" placeholder="https://..."></label><?php else: ?><input type="hidden" name="url" value="<?=e($content->url)?>"><?php endif; ?>
        <?php if($content->type!=='page'): ?><label>Teks tombol<input name="label" maxlength="100" value="<?=e(old('label',$content->label))?>"<?=$is_promo?' placeholder="Contoh: Ambil Promo Ini"':''?>></label><?php endif; ?>
    </section>
    <?php if($is_promo): ?>
    </div>
    <div class="ct3-panel" role="tabpanel" id="ct3-panel-harga" aria-labelledby="ct3-tab-harga" data-tab-panel="harga" hidden>
        <section class="panel ct3-section promo-tab-section">
            <div class="panel-heading"><img class="ct3-head-art" src="<?=$art3d('act-promo')?>" alt="" aria-hidden="true"><div><h2>Harga &amp; Periode</h2><p>Status tayang, tanggal berlaku, harga normal, dan harga promo.</p></div></div>
            <?=$promoPriceHtml?>
        </section>
    </div>
    <div class="ct3-panel" role="tabpanel" id="ct3-panel-gambar" aria-labelledby="ct3-tab-gambar" data-tab-panel="gambar" hidden>
        <section class="panel ct3-section promo-tab-section">
            <div class="panel-heading"><img class="ct3-head-art" src="<?=$art3d('act-media')?>" alt="" aria-hidden="true"><div><h2>Gambar &amp; Template</h2><p>Template menentukan gambar dan warna kartu promo.</p></div></div>
            <?=$promoTemplateHtml?>
        </section>
    </div>
    <div class="ct3-panel" role="tabpanel" id="ct3-panel-fitur" aria-labelledby="ct3-tab-fitur" data-tab-panel="fitur" hidden>
    <?php endif; ?>
    <?php if($showFeatures): ?>
    <section class="panel editor-features">
        <div class="panel-heading"><img class="ct3-head-art" src="<?=$art3d('stat-page')?>" alt="" aria-hidden="true"><div><h2><?=$content->slug==='kontak'?'FAQ Lama (arsip)':'Fitur / Poin Informasi'?></h2><p><?php if($content->slug==='kontak'): ?>Tidak lagi ditampilkan di website. FAQ kini dikelola di <a href="<?=e(app_url('admin/faq'))?>">FAQ Website</a>.<?php else: ?><?=$is_pair?'Isi judul dan deskripsi tiap poin.':'Atur poin-poin yang ditampilkan, misalnya layanan, keunggulan, atau informasi utama.'?><?php endif; ?></p></div></div>
        <label class="sr-only" for="features-input">Fitur / poin informasi</label>
        <textarea id="features-input" name="features" rows="8" maxlength="6000" data-list-editor="<?=$is_pair?'Judul|Deskripsi':'Poin'?>" data-list-item="<?=in_array($content->type,['package','promo'],TRUE)?'fitur':'poin'?>"><?=e($features)?></textarea>
    </section>
    <?php else: ?><input type="hidden" name="features" value="<?=e($features)?>"><?php endif; ?>
    <?php if($is_promo): ?></div><?php endif; ?>
    <?php if($tabbed): ?>
    </div>
    <?php foreach($pageTextSections as $i=>$section): $id='bagian-'.($i+1); ?>
    <div class="ct3-panel" role="tabpanel" id="ct3-panel-<?=$id?>" aria-labelledby="ct3-tab-<?=$id?>" data-tab-panel="<?=$id?>" hidden>
        @include('admin.pages._page_texts', ['sections'=>[$i=>$section],'settings'=>$settings,'tabbed'=>TRUE,'group'=>$ct3Group])
        <?php if($content->slug==='tentang-kami'&&$id==='bagian-3'): ?>
        <?php
        $previewTitle=trim((string)old('about_cta_title',$settings['about_cta_title']??''));
        $previewText=trim((string)old('about_cta_text',$settings['about_cta_text']??''));
        ?>
        <section class="panel cp3-cta-preview" data-about-cta-preview>
            <h2>Pratinjau Ajakan Konsultasi</h2>
            <p>Pratinjau mengikuti isian di atas. Klik <b>Simpan &amp; Terbitkan</b> untuk menerapkan perubahan ke halaman pelanggan.</p>
            <div class="cp3-cta-banner">
                <div>
                    <h3 data-preview-title><?=e($previewTitle?:'Judul bawaan Company Profile')?></h3>
                    <p data-preview-text<?=$previewText===''?' hidden':''?>><?=e($previewText)?></p>
                </div>
                <span class="cp3-cta-button"><?=icon('chat')?> Konsultasi Gratis</span>
            </div>
            <a class="cp3-cta-link" href="<?=e($public_url.'#ajakan-konsultasi')?>" target="_blank" rel="noopener noreferrer">Lihat banner di halaman pelanggan <?=icon('arrow')?></a>
        </section>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <div class="ct3-panel ct3-media" role="tabpanel" id="ct3-panel-media" aria-labelledby="ct3-tab-media" data-tab-panel="media" hidden>
        <?=$imagePanel?><?=$pdfPanel?>
    </div>
    <?php elseif($pageTextSections): ?>
    <div class="page-texts-head"><span class="panel-icon plain gold"><?=icon('pencil')?></span><div><h2>Teks Halaman</h2><p>Judul bagian, daftar, dan ajakan yang tampil di halaman ini. Disimpan bersama tombol <b>Simpan &amp; Terbitkan</b>.</p></div></div>
    @include('admin.pages._page_texts', ['sections'=>$pageTextSections,'settings'=>$settings])
    <?php endif; ?>
    </div>
    <aside class="editor-aside">
        <?php if($tabbed): ?>
        <section class="panel cp3-status">
            <h2><span class="cp3-badge"><?=icon('layers')?></span>Status Publikasi</h2>
            <span class="cp3-pill"><?=icon('check')?>Terbit</span>
            <div class="cp3-updated"><?=icon('calendar')?><span>Terakhir diubah<b><?=e($updatedLabel)?></b></span></div>
            <button class="cp3-save" type="submit"><?=icon('send')?> Simpan &amp; Terbitkan</button>
            <a class="cp3-view" href="<?=e($public_url)?>" target="_blank" rel="noopener"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg> Lihat Halaman Publik</a>
        </section>
        <section class="panel cp3-guide">
            <img class="cp3-guide-art" src="<?=$art3d('cp-guide-book')?>" width="130" height="94" alt="" aria-hidden="true">
            <h2><span class="cp3-badge"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 5h7a3 3 0 0 1 3 3v12a2 2 0 0 0-2-2H2zM22 5h-7a3 3 0 0 0-3 3v12a2 2 0 0 1 2-2h8z"/></svg></span>Panduan Singkat</h2>
            <ul>
                <li><?=icon('check')?>Gunakan judul yang singkat, jelas, dan menarik.</li>
                <li><?=icon('check')?>Tulis deskripsi yang informatif dan mudah dipahami.</li>
                <li><?=icon('check')?>Pastikan gambar berkualitas dan relevan dengan konten.</li>
            </ul>
        </section>
        <?php else: ?>
        <section class="panel publish-panel">
            <div class="panel-heading"><img class="ct3-head-art" src="<?=$art3d($is_promo?'act-promo':'status-bell')?>" alt="" aria-hidden="true"><div><h2>Publikasi</h2><?php if($is_promo&&!$is_new): ?><span class="badge promo-state promo-state-<?=e($promo['state'])?>"><?=e($promo['state_label'])?></span><?php else: ?><span class="badge<?=$is_new?' gold':''?>"><?=$is_new?'Belum disimpan':'Terbit'?></span><?php endif; ?></div></div>
            <?php if($is_promo&&!$is_new): ?><p class="image-note"><?=icon('calendar')?> Periode: <b><?=e(promo_period($promo))?></b></p><?php endif; ?>
            <?php if($is_new): ?><p class="image-note"><?=$is_promo?'Setelah disimpan, promo tampil di halaman Paket Promo selama aktif dan dalam periode berlaku.':'Setelah disimpan, produk langsung tampil di website.'?> Anda bisa mengubah atau menghapusnya kapan saja.</p>
            <?php else: ?><div class="product-updated"><?=icon('calendar')?><span>Terakhir diubah<b><?=e(date('d M Y, H:i',strtotime($content->updated_at)))?> WIB</b></span></div><?php endif; ?>
            <button class="btn publish-save" type="submit"><?=icon('check')?> <?=$is_new?'Simpan &amp; Tambahkan '.$noun:'Simpan &amp; Terbitkan'?></button>
            <?php if(!$is_new): ?><a class="btn-outline-green publish-view" href="<?=e($public_url)?>" target="_blank" rel="noopener"><?=icon('eye')?> Lihat Halaman Publik <?=icon('arrow')?></a><?php endif; ?>
            <?php if($deletable): ?><button class="publish-delete" type="submit" form="delete-content"><?=icon('x')?> Hapus <?=$noun?></button><?php endif; ?>
        </section>
        <?php if(!$tabbed&&!$is_promo): ?><?=$imagePanel?><?=$pdfPanel?><?php endif; ?>
        <section class="panel media-side media-tips">
            <div class="panel-heading"><img class="ct3-head-art" src="<?=$art3d('act-settings')?>" alt="" aria-hidden="true"><h2>Tips Editor Konten</h2></div>
            <ul class="check-points"><li><?=icon('check')?>Gunakan judul yang singkat, jelas, dan menarik.</li><li><?=icon('check')?>Tulis deskripsi yang informatif dan mudah dipahami.</li><li><?=icon('check')?>Pastikan gambar berkualitas dan relevan dengan konten.</li></ul>
        </section>
        <?php endif; ?>
    </aside>
</form>
<?php if(!$is_new&&$content->slug==='tentang-kami'): ?><form id="company-profile-pdf-upload" action="<?=e(app_url('admin/company-profile/pdf'))?>" method="post" enctype="multipart/form-data"><?=csrf_field()?><input type="hidden" name="MAX_FILE_SIZE" value="52428800"></form><?php endif; ?>
<?php if($deletable): ?><form id="delete-content" action="<?=e(app_url('admin/konten/'.$content->id.'/hapus'))?>" method="post" hidden data-confirm="<?=$is_promo?'Hapus promo &quot;'.e($content->title).'&quot;? Promo akan hilang dari halaman Paket Promo. Untuk menyembunyikan sementara, cukup matikan &quot;Aktifkan promo&quot;.':'Hapus produk &quot;'.e($content->title).'&quot;? Produk akan hilang dari beranda, halaman Produk, Demo, dan formulir kontak.'?>"><?=csrf_field()?><?=method_field('DELETE')?></form><?php endif; ?>
<script>(function(){
    var del=document.getElementById('delete-content');
    if(del)del.addEventListener('submit',function(e){if(!confirm(del.dataset.confirm))e.preventDefault();});
    /* Slug produk baru mengikuti judul sampai admin mengetik slug sendiri. */
    var slug=document.querySelector('[data-slug]'),title=document.querySelector('[name=title]'),touched=slug&&slug.value!=='';
    var slugify=function(v){return v.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'').slice(0,80);};
    if(slug){title.addEventListener('input',function(){if(!touched)slug.value=slugify(title.value);});slug.addEventListener('input',function(){touched=slug.value!=='';slug.value=slug.value.toLowerCase().replace(/[^a-z0-9-]+/g,'-').replace(/-{2,}/g,'-');});slug.addEventListener('blur',function(){slug.value=slugify(slug.value);});}
    [].forEach.call(document.querySelectorAll('[data-count]'),function(field){
        var out=document.createElement('small');out.className='char-count';(field.closest('.field-icon')||field).insertAdjacentElement('afterend',out);
        var update=function(){out.textContent=field.value.length+' / '+field.maxLength;};field.addEventListener('input',update);update();
    });
    /* Filter kategori template promo (Semua / Belanja & Event / Keagamaan / Nasional / Layanan). */
    var tplFilter=document.querySelector('[data-template-filter]');
    if(tplFilter){
        var tplItems=[].slice.call(document.querySelectorAll('.promo-template-option[data-cat]'));
        tplFilter.addEventListener('click',function(e){
            var btn=e.target.closest('button[data-cat]');if(!btn)return;
            var cat=btn.dataset.cat;
            [].forEach.call(tplFilter.querySelectorAll('button'),function(b){b.setAttribute('aria-pressed',b===btn?'true':'false');});
            tplItems.forEach(function(item){item.hidden=!(cat==='semua'||item.dataset.cat===cat||item.dataset.cat==='semua');});
        });
    }
    /* Pratinjau template: klik kartu template -> pop-up kartu promo, baru dipilih setelah "Pakai Template Ini". */
    var pv=document.getElementById('tplpv-dialog');
    if(pv&&pv.showModal){
        var pending=null,q=function(s){return pv.querySelector(s);},val=function(n){var f=document.querySelector('[name="'+n+'"]');return f?f.value.trim():'';};
        var digits=function(v){return parseInt(String(v).replace(/[^\d]/g,''),10)||0;};
        var rp=function(v){if(!v)return '';return /^\d[\d.]*$/.test(v)?'Rp '+Number(v.replace(/\./g,'')).toLocaleString('id-ID'):v.replace(/(\d[\d.]*)/,function(m){return 'Rp'+Number(m.replace(/\./g,'')).toLocaleString('id-ID');});};
        var fmtDate=function(d){if(!d)return '';var t=new Date(d+'T00:00:00');return isNaN(t)?d:t.toLocaleDateString('id-ID',{day:'numeric',month:'short',year:'numeric'});};
        var mark=function(opt){[].forEach.call(document.querySelectorAll('.promo-template-option'),function(o){o.classList.toggle('is-checked',o===opt);});var r=opt.querySelector('input');r.checked=true;r.dispatchEvent(new Event('change',{bubbles:true}));};
        document.querySelectorAll('.promo-template-option[data-tpl-theme]').forEach(function(opt){
            opt.addEventListener('click',function(e){
                e.preventDefault(); pending=opt;
                var img=opt.querySelector('img'),normal=val('promo_price_normal'),price=val('promo_price'),n=digits(normal),p=digits(price);
                var disc=n&&p&&p<n?Math.round((n-p)/n*100):0;
                q('[data-tplpv-card]').className='tplpv-card theme-'+opt.dataset.tplTheme;
                q('[data-tplpv-img]').src=img?img.src:'';
                q('[data-tplpv-name]').textContent=opt.dataset.tplLabel;
                q('[data-tplpv-theme]').textContent=opt.dataset.tplThemeLabel;
                q('[data-tplpv-tag]').textContent=val('subtitle');
                q('[data-tplpv-heading]').textContent=val('title')||'Judul Promo';
                q('[data-tplpv-normal]').textContent=normal?rp(normal):'Rp 150.000';
                q('[data-tplpv-price]').textContent=price?rp(price):'Rp 99.000';
                q('[data-tplpv-note]').textContent=val('promo_price_note');
                q('[data-tplpv-ribbon]').hidden=!disc&&!!(normal||price); q('[data-tplpv-disc]').textContent=(disc||34)+'%';
                var s=val('promo_start'),en=val('promo_end');
                q('[data-tplpv-period]').textContent=s||en?(s&&en?fmtDate(s)+' – '+fmtDate(en):(en?'Hingga '+fmtDate(en):'Mulai '+fmtDate(s))):'';
                pv.showModal();
            });
        });
        pv.addEventListener('click',function(e){
            if(e.target.closest('[data-tplpv-use]')&&pending){mark(pending);pv.close();}
            else if(e.target.closest('[data-tplpv-close]')||e.target===pv)pv.close();
        });
        var auto=document.querySelector('.promo-template-option:not([data-tpl-theme])');
        if(auto)auto.addEventListener('click',function(){setTimeout(function(){mark(auto);},0);});
    }
    var select=document.getElementById('image-select'),custom=document.querySelector('[data-image-custom]'),fallback=document.querySelector('[data-image-default]');
    if(!select)return; /* Form promo tidak punya panel Gambar Konten (gambar diatur lewat template). */
    var show=function(){var opt=select.selectedOptions[0];custom.hidden=!select.value;fallback.hidden=!!select.value;if(select.value)custom.src=opt.dataset.url;};
    select.addEventListener('change',show);
    document.querySelector('[data-image-change]').addEventListener('click',function(){select.focus();if(select.showPicker)try{select.showPicker();}catch(e){}});
    document.querySelector('[data-image-clear]').addEventListener('click',function(){select.value='';show();});
})();</script>
