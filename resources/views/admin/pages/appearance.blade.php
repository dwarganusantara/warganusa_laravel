<?php
$colors=config('dwn.colors');
$logo=old('logo',$appearance['logo']); $leaves=old('leaves',$appearance['leaves']);
$tabs=[
    'identitas'=>['Warna & Identitas','star'],
    'gambar'=>['Gambar per Halaman','image'],
];
/* Pilihan warna siap pakai; "Modern Islami" sama dengan warna bawaan. */
$themes=[
    'Modern Islami'=>$colors,
    'Profesional'=>['green'=>'#1f5fbf','deep'=>'#123a73','gold'=>'#e0a526','ink'=>'#0f2440','cream'=>'#f6f8fc'],
    'Minimalis'=>['green'=>'#2d6a4f','deep'=>'#1b4332','gold'=>'#b08d57','ink'=>'#1f2933','cream'=>'#ffffff'],
];
?>
<link rel="stylesheet" href="<?=versioned_asset('assets/appearance.css')?>">
<script src="<?=versioned_asset('assets/appearance.js')?>" defer></script>
<h1 class="appearance-title">Tampilan Website</h1>

<form method="post" action="<?=e(app_url('admin/tampilan'))?>" id="appearance-form"><?=csrf_field()?><?=method_field('PUT')?>
<div class="settings-tabs appearance-tabs" role="tablist" aria-label="Pengaturan tampilan" data-ct3-tabs>
    <?php foreach($tabs as $id=>[$label,$icon]): $active=$id==='identitas'; ?>
        <button type="button" role="tab" id="appearance-tab-<?=$id?>" aria-controls="appearance-panel-<?=$id?>" aria-selected="<?=$active?'true':'false'?>" tabindex="<?=$active?'0':'-1'?>" data-tab="<?=$id?>"><?=icon($icon)?><?=e($label)?></button>
    <?php endforeach; ?>
</div>

<div class="look-grid" role="tabpanel" id="appearance-panel-identitas" aria-labelledby="appearance-tab-identitas" data-tab-panel="identitas">
    <section class="panel look-colors">
        <div class="panel-heading"><span class="panel-icon plain"><?=icon('star')?></span><div><h2>Warna &amp; Identitas</h2><p>Tentukan warna utama, gaya, dan identitas visual website Anda.</p></div></div>
        <div class="appearance-colors"><?php foreach(config('dwn.color_labels') as $key=>$label): $value=old('colors.'.$key,$appearance['colors'][$key]); ?><label><?=e($label)?><input type="color" name="colors[<?=e($key)?>]" value="<?=e($value)?>" data-color="<?=e($key)?>"><small data-color-hex="<?=e($key)?>"><?=e($value)?></small></label><?php endforeach; ?></div>
        <div class="look-logo">
            <span class="panel-icon plain"><?=icon('image')?></span>
            <div><b>Logo Website</b><small>Unggah logo PNG/SVG lewat <a class="text-link" href="<?=e(app_url('admin/media'))?>">Media</a>, lalu pilih di sini.</small></div>
            <span class="look-logo-preview"><img id="logo-preview" src="<?=e($logo?asset_url('storage/'.$logo):asset_url('assets/logo-mark-latest.png'))?>" data-default="<?=e(asset_url('assets/logo-mark-latest.png'))?>" alt=""></span>
            <label class="sr-only" for="logo-select">Logo</label>
            <select name="logo" id="logo-select"><option value="">Logo terbaru bawaan</option><?php foreach($media as $item): ?><option value="<?=e($item->path)?>" data-url="<?=e(asset_url('storage/'.$item->path))?>"<?=$logo===$item->path?' selected':''?>><?=e($item->name)?></option><?php endforeach; ?></select>
            <label class="sr-only" for="leaves-select">Ornamen daun</label>
            <select name="leaves" id="leaves-select" title="Ornamen daun"><option value="1"<?=$leaves==1?' selected':''?>>Ornamen daun: tampil</option><option value="0"<?=$leaves==0?' selected':''?>>Ornamen daun: sembunyi</option></select>
        </div>
    </section>
    <section class="panel look-themes">
        <div class="panel-heading"><span class="panel-icon plain"><?=icon('eye')?></span><div><h2>Contoh Tampilan</h2><p>Pilih variasi warna siap pakai, lalu simpan.</p></div></div>
        <div class="theme-options"><?php foreach($themes as $name=>$palette): ?>
            <button type="button" class="theme-option" data-theme='<?=e(json_encode($palette))?>' style="<?php foreach($palette as $k=>$v) echo '--t-'.e($k).':'.e($v).';'; ?>">
                <span class="theme-thumb" aria-hidden="true"><i class="t-bar"></i><i class="t-title"></i><i class="t-line"></i><i class="t-btn"></i><i class="t-art"></i></span>
                <span class="theme-name"><?=e($name)?></span><span class="theme-check" aria-hidden="true"><?=icon('check')?></span>
            </button>
        <?php endforeach; ?></div>
        <div class="theme-sample"><span>CONTOH TAMPILAN</span><h2>Digital Warga <em>Nusantara</em></h2><span class="sample-button">Konsultasi Sekarang →</span></div>
    </section>
</div>

<?php
// Pilihan "ilustrasi bawaan": hanya ilustrasi dari slot biasa (bukan slot gambar tetap Beranda).
$sourceOptions=[];
foreach(config('dwn.slot_groups') as [, , , $groupSlots,$imageOnly]) if(!$imageOnly) $sourceOptions+=$groupSlots;
// Slot yang tidak tampil di website disembunyikan; grup yang kosong ikut disembunyikan.
$unused=array_flip(config('dwn.unused_slots')?:[]);
$artGroups=[]; $hiddenSlots=[];
foreach(config('dwn.slot_groups') as $gid=>$group) {
    foreach($group[3] as $slot=>$label) if(isset($unused[$slot])) { $hiddenSlots[]=$slot; unset($group[3][$slot]); }
    if($group[3]) $artGroups[$gid]=$group;
}
?>
<section class="panel appearance-art" role="tabpanel" id="appearance-panel-gambar" aria-labelledby="appearance-tab-gambar" data-tab-panel="gambar" hidden>
    <p>Unggah gambar baru melalui <a class="text-link" href="<?=e(app_url('admin/media'))?>" target="_blank" rel="noopener">Media &amp; Galeri ↗</a>, lalu pilih di sini. Hero katalog <b>Produk</b> dan hero <b>Kontak</b> diganti dari editor halamannya di <a class="text-link" href="<?=e(app_url('admin/konten'))?>">Halaman Website</a>; gambar tiap produk dari editor produknya. Gunakan ilustrasi tanpa teks utama, karena tulisan pada PNG/JPG tidak bisa diedit.</p>
    <nav class="art-group-tabs" role="tablist" aria-label="Halaman">
        <?php $firstGroup=TRUE; foreach($artGroups as $gid=>[$gLabel,$gIcon]): ?>
        <button type="button" role="tab" id="art-tab-<?=e($gid)?>" aria-controls="art-group-<?=e($gid)?>" aria-selected="<?=$firstGroup?'true':'false'?>" tabindex="<?=$firstGroup?'0':'-1'?>" data-art-group><?=icon($gIcon)?><?=e($gLabel)?></button>
        <?php $firstGroup=FALSE; endforeach; ?>
    </nav>
    <?php $firstGroup=TRUE; foreach($artGroups as $gid=>[$gLabel,$gIcon,$gNote,$groupSlots,$imageOnly]): ?>
    <div class="art-group" role="tabpanel" id="art-group-<?=e($gid)?>" aria-labelledby="art-tab-<?=e($gid)?>"<?=$firstGroup?'':' hidden'?>>
        <p class="art-group-note"><?=icon('bulb')?><?=e($gNote)?></p>
        <div class="art-editor-grid">
        <?php foreach($groupSlots as $slot=>$label):
            $item=($appearance['art'][$slot]??[])+['source'=>$slot,'image'=>NULL,'fit'=>'cover','x'=>50,'y'=>50];
            $source=old('art.'.$slot.'.source',$item['source']); $image=old('art.'.$slot.'.image',$item['image']); $fit=old('art.'.$slot.'.fit',$item['fit']);
            if(!$imageOnly&&!isset($sourceOptions[$source])) $source=$slot; ?>
        <details class="art-editor<?=$imageOnly?' art-editor-simple':''?>"><summary><?=e($label)?></summary><div class="art-editor-body">
            <?php if($imageOnly): $default=config('dwn.slot_files')[$slot]??''; $defaultUrl=$default!==''&&is_file(public_path($default))?asset_url($default):''; ?>
            <div class="art art-simple-preview"><img src="<?=e($image?asset_url('storage/'.$image):$defaultUrl)?>" data-default="<?=e($defaultUrl)?>" alt="" loading="lazy" decoding="async"></div>
            <input type="hidden" name="art[<?=e($slot)?>][source]" value="<?=e($slot)?>">
            <input type="hidden" name="art[<?=e($slot)?>][fit]" value="cover"><input type="hidden" name="art[<?=e($slot)?>][x]" value="50"><input type="hidden" name="art[<?=e($slot)?>][y]" value="50">
            <label>Gambar pengganti<select name="art[<?=e($slot)?>][image]" data-art-image><option value="">Gunakan gambar bawaan</option><?php foreach($media as $file): ?><option value="<?=e($file->path)?>" data-url="<?=e(asset_url('storage/'.$file->path))?>"<?=$image===$file->path?' selected':''?>><?=e($file->name)?></option><?php endforeach; ?></select></label>
            <?php else: ?>
            <?=art($slot)?>
            <label>Ilustrasi bawaan<select name="art[<?=e($slot)?>][source]" data-art-source><?php foreach($sourceOptions as $option=>$option_label): ?><option value="<?=e($option)?>"<?=$source===$option?' selected':''?>><?=e($option_label)?></option><?php endforeach; ?></select></label>
            <label>Gambar pengganti<select name="art[<?=e($slot)?>][image]" data-art-image><option value="">Gunakan ilustrasi bawaan di atas</option><?php foreach($media as $file): ?><option value="<?=e($file->path)?>" data-url="<?=e(asset_url('storage/'.$file->path))?>"<?=$image===$file->path?' selected':''?>><?=e($file->name)?></option><?php endforeach; ?></select></label>
            <label>Penyesuaian gambar unggahan<select name="art[<?=e($slot)?>][fit]" data-art-fit><option value="cover"<?=$fit==='cover'?' selected':''?>>Isi area (potong bagian luar)</option><option value="contain"<?=$fit==='contain'?' selected':''?>>Tampilkan gambar utuh</option></select></label>
            <div class="form-grid"><label>Posisi horizontal (0–100%)<input type="number" min="0" max="100" name="art[<?=e($slot)?>][x]" value="<?=e(old('art.'.$slot.'.x',$item['x']))?>" data-art-x required></label><label>Posisi vertikal (0–100%)<input type="number" min="0" max="100" name="art[<?=e($slot)?>][y]" value="<?=e(old('art.'.$slot.'.y',$item['y']))?>" data-art-y required></label></div>
            <?php endif; ?>
        </div></details>
        <?php endforeach; ?>
        </div>
    </div>
    <?php $firstGroup=FALSE; endforeach; ?>
    <?php foreach($hiddenSlots as $slot): $item=($appearance['art'][$slot]??[])+['source'=>$slot,'image'=>NULL,'fit'=>'cover','x'=>50,'y'=>50]; foreach(['source','image','fit','x','y'] as $k): ?><input type="hidden" name="art[<?=e($slot)?>][<?=$k?>]" value="<?=e((string)$item[$k])?>"><?php endforeach; endforeach; ?>
</section>

<div class="appearance-save"><div><button class="btn-outline-green" type="submit" form="appearance-reset"><?=icon('clock')?> Reset ke Default</button><button class="btn" type="submit"><?=icon('check')?> Simpan &amp; Terapkan</button></div></div>
</form>
<form method="post" action="<?=e(app_url('admin/tampilan/reset'))?>" id="appearance-reset" data-confirm="Kembalikan warna, logo, dan ilustrasi ke tampilan bawaan? Konten halaman dan media tetap tersimpan." hidden><?=csrf_field()?></form>
<script type="application/json" id="art-presets"><?=json_encode(config('dwn.art'),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script>
<span id="mockup-base" data-url="<?=e(asset_url('assets/mockups'))?>" hidden></span>
