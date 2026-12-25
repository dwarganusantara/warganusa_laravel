<?php
/* Form Tambah/Edit Video Demo — struktur sama dengan editor konten (ct3-hero, ct3-tabs, editor3d-form, publish-panel). */
$art3d=static function(string $name): string { return e(asset_url('assets/dash3d/'.$name.'.png')); };
$is_new=$video->id===NULL;
$action=$is_new?app_url('admin/video-demo'):app_url('admin/video-demo/'.$video->id);
$back=app_url('admin/video-demo');
$dt=static function($value): string { return $value?date('Y-m-d\TH:i',strtotime($value)):''; };
$invalid=static function(string $field): string { return field_error($field)?' aria-invalid="true" aria-describedby="err-'.$field.'"':''; };
$err=static function(string $field): string { $m=field_error($field); return $m?'<small class="field-error" id="err-'.$field.'">'.e($m).'</small>':''; };
$source=old('video_source',$video->video_source);
$status=old('publication_status',$video->publication_status);
$poster=old('poster_path',$video->poster_path);
$youtube=old('youtube_url',$video->youtube_video_id?'https://www.youtube.com/watch?v='.$video->youtube_video_id:'');
$product_id=(string)old('product_id',(string)$video->product_id);
$product_urls=[];
foreach($products as $p) $product_urls[$p->id]=(string)$p->url;
$current_video=!$is_new&&$video->video_source==='upload_mp4'&&$video->video_path?asset_url('storage/'.$video->video_path):'';
[$state,$state_label]=$is_new?['new','Belum disimpan']:\App\Services\VideoMetadata::state($video);
?>
<section class="ct3-hero editor3d-hero vd3-form-hero">
    <img class="vd3-topic-art" src="<?=$art3d('stat-media')?>" width="112" height="112" alt="" aria-hidden="true">
    <div class="ct3-hero-text">
        <span class="ct3-eyebrow"><?=icon($is_new?'video':'pencil')?><?=$is_new?'Video Baru':'Video Demo'?></span>
        <h1><?=e($is_new?'Tambah Video Demo':$video->title)?></h1>
        <p><?=$is_new?'Lengkapi produk, video, dan thumbnail. Video tersimpan sebagai Draft sampai Anda menerbitkannya.':'Perbarui informasi, media, dan jadwal tayang video di Beranda.'?></p>
    </div>
    <a class="ct3-live" href="<?=e(app_url().'#video-demo')?>" target="_blank" rel="noopener"><?=icon('eye')?>Lihat Beranda</a>
    <img class="ct3-hero-art" src="<?=e(asset_url('assets/admin-page-hero-v1.webp'))?>" width="330" height="220" alt="" aria-hidden="true">
</section>

<form action="<?=e($action)?>" method="post" enctype="multipart/form-data" class="editor-grid content-editor ct3-editor editor3d-form vd3-editor" data-vd-form data-consult="<?=e($wa)?>" data-max-video="<?=(int)$cfg['max_video_mb']?>" data-max-poster="<?=(int)$cfg['max_poster_mb']?>" data-product-urls="<?=e(json_encode($product_urls))?>"><?=csrf_field()?><?php if(!$is_new): ?><?=method_field('PUT')?><?php endif; ?>
    <div class="editor-column">
        <div class="ct3-tabs" role="tablist" aria-label="Bagian form video" data-ct3-tabs>
            <?php foreach([['info','Informasi','Produk, judul & status','cp-tab-edit'],['media','Media &amp; Link','Video, thumbnail & URL demo','cp-tab-media'],['publish','Publikasi','Jadwal & pratinjau','act-promo']] as $n=>[$id,$label,$hint,$ic]): ?>
            <button type="button" role="tab" id="ct3-tab-<?=$id?>" aria-controls="ct3-panel-<?=$id?>" aria-selected="<?=$n===0?'true':'false'?>" tabindex="<?=$n===0?'0':'-1'?>" data-tab="<?=$id?>">
                <i class="ct3-num" aria-hidden="true"><?=sprintf('%02d',$n+1)?></i><span class="ct3-tab-art"><img src="<?=$art3d($ic)?>" alt="" aria-hidden="true"></span><span><b><?=$label?></b><small><?=$hint?></small></span>
            </button>
            <?php endforeach; ?>
        </div>

        <div class="ct3-panel" role="tabpanel" id="ct3-panel-info" aria-labelledby="ct3-tab-info" data-tab-panel="info">
            <section class="panel editor-main">
                <div class="panel-heading"><img class="ct3-head-art" src="<?=$art3d('act-edit')?>" alt="" aria-hidden="true"><div><h2>Informasi Video</h2><p>Produk terkait, judul, dan status tayang.</p></div><a class="text-link" href="<?=e($back)?>">← Kembali ke Daftar</a></div>
                <div class="vd3-grid">
                    <label>Produk <span class="req">*</span><span class="field-icon"><?=icon('layers')?><select name="product_id" required data-vd-product<?=$invalid('product_id')?>>
                        <option value="">— Pilih produk —</option>
                        <?php foreach($products as $p): ?><option value="<?=(int)$p->id?>"<?=$product_id===(string)$p->id?' selected':''?>><?=e($p->title)?></option><?php endforeach; ?>
                    </select></span><?=$err('product_id')?></label>
                    <label>Urutan tampil<span class="field-icon"><?=icon('sliders')?><input type="number" name="display_order" min="1" max="9999" value="<?=e(old('display_order',(string)$video->display_order))?>"<?=$invalid('display_order')?>></span><small class="field-hint">Angka kecil tampil lebih dulu.</small><?=$err('display_order')?></label>
                    <label class="vd3-span">Judul video <span class="req">*</span><span class="field-icon"><b class="field-glyph" aria-hidden="true">T</b><input name="title" maxlength="120" required value="<?=e(old('title',$video->title))?>" placeholder="Contoh: Cara mencatat iuran warga di RT/RW Digital" data-vd-title<?=$invalid('title')?>></span><small class="field-hint" data-count-for="title"></small><?=$err('title')?></label>
                    <label class="vd3-span">Deskripsi pendek<span class="field-icon"><?=icon('file')?><input name="short_description" maxlength="180" value="<?=e(old('short_description',(string)$video->short_description))?>" placeholder="Satu kalimat singkat (opsional)"<?=$invalid('short_description')?>></span><small class="field-hint" data-count-for="short_description"></small><?=$err('short_description')?></label>
                    <fieldset class="vd3-span vd3-fieldset"><legend>Status</legend>
                        <div class="vd3-radios">
                            <?php foreach(\App\Services\VideoMetadata::STATUSES as $key=>$label): ?><label class="vd3-radio"><input type="radio" name="publication_status" value="<?=$key?>"<?=$status===$key?' checked':''?>><span><?=icon(['draft'=>'pencil','published'=>'play','inactive'=>'pause'][$key])?><?=e($label)?></span></label><?php endforeach; ?>
                        </div>
                        <small class="field-hint">Tayang hanya bila video, thumbnail, dan URL demo lengkap.</small><?=$err('publication_status')?>
                    </fieldset>
                </div>
            </section>
        </div>

        <div class="ct3-panel" role="tabpanel" id="ct3-panel-media" aria-labelledby="ct3-tab-media" data-tab-panel="media" hidden>
            <section class="panel">
                <div class="panel-heading"><img class="ct3-head-art" src="<?=$art3d('act-media')?>" alt="" aria-hidden="true"><div><h2>Media &amp; Link</h2><p>Sumber video, thumbnail, dan tujuan tombol "Coba Aplikasi".</p></div></div>
                <div class="vd3-media-grid">
                    <div class="vd3-stack">
                        <fieldset class="vd3-fieldset"><legend>Sumber video <span class="req">*</span></legend>
                            <div class="vd3-radios">
                                <label class="vd3-radio"><input type="radio" name="video_source" value="upload_mp4"<?=$source==='upload_mp4'?' checked':''?> data-vd-source><span><?=icon('upload')?>Upload MP4</span></label>
                                <label class="vd3-radio"><input type="radio" name="video_source" value="youtube"<?=$source==='youtube'?' checked':''?> data-vd-source><span><?=icon('play')?>Link YouTube</span></label>
                            </div><?=$err('video_source')?>
                        </fieldset>
                        <div data-source-panel="upload_mp4">
                            <label class="vd3-upload" for="vd-video-file"><?=icon('video')?><span><b data-video-name><?=$current_video?'Ganti video MP4':'Pilih video MP4'?></b><small>MP4 (H.264/AAC), maks. <?=(int)$cfg['max_video_mb']?> MB, 20–60 detik, potret 9:16.<?php if($current_video): ?> Kosongkan bila tidak ingin mengganti<?=$video->duration_seconds?' (durasi saat ini '.e(video_duration_label($video->duration_seconds)).')':''?>.<?php endif; ?></small></span></label>
                            <input id="vd-video-file" class="sr-only" type="file" name="video_file" accept="video/mp4" data-vd-video-file<?=$invalid('video_file')?>><?=$err('video_file')?>
                        </div>
                        <label data-source-panel="youtube">Link YouTube / Shorts<span class="field-icon"><?=icon('link')?><input type="url" name="youtube_url" value="<?=e($youtube)?>" placeholder="https://youtube.com/shorts/xxxxxxxxxxx" data-vd-youtube<?=$invalid('youtube_url')?>></span><small class="field-hint">Hanya youtube.com, youtu.be, atau youtube.com/shorts (video publik/unlisted).</small><?=$err('youtube_url')?></label>

                        <div>
                            <span class="vd3-label">Thumbnail / poster <span class="req">*</span> <small class="label-note">(wajib sebelum terbit)</small></span>
                            <label class="vd3-upload" for="vd-poster-file"><?=icon('upload')?><span><b data-poster-name>Unggah poster baru</b><small>JPG/PNG/WebP, maks. <?=(int)$cfg['max_poster_mb']?> MB, rasio 9:16 (mis. 720 × 1280 px). Otomatis masuk Media Library.</small></span></label>
                            <input id="vd-poster-file" class="sr-only" type="file" name="poster_file" accept="image/jpeg,image/png,image/webp" data-vd-poster-file<?=$invalid('poster_file')?>><?=$err('poster_file')?>
                            <?php if($media): ?>
                            <details class="vd3-library"<?=$poster?' open':''?>>
                                <summary><?=icon('image')?>atau pilih dari Media Library (<?=count($media)?>)</summary>
                                <div class="vd3-library-grid" role="radiogroup" aria-label="Poster dari Media Library">
                                    <label class="vd3-pick vd3-pick-none"><input type="radio" name="poster_path" value=""<?=!$poster?' checked':''?> data-vd-poster-pick><span>Tanpa poster</span></label>
                                    <?php foreach($media as $m): ?><label class="vd3-pick" title="<?=e($m->name)?>"><input type="radio" name="poster_path" value="<?=e($m->path)?>"<?=$poster===$m->path?' checked':''?> data-vd-poster-pick data-url="<?=e(asset_url('storage/'.$m->path))?>"><img src="<?=e(asset_url('storage/'.$m->path))?>" alt="<?=e($m->name)?>" loading="lazy" decoding="async"></label><?php endforeach; ?>
                                </div>
                            </details><?=$err('poster_path')?>
                            <?php endif; ?>
                        </div>

                        <label>URL tombol "Coba Aplikasi"<span class="field-icon"><?=icon('globe')?><input type="url" name="demo_url" value="<?=e(old('demo_url',(string)$video->demo_url))?>" placeholder="Kosongkan untuk memakai URL demo produk" data-vd-demo<?=$invalid('demo_url')?>></span><small class="field-hint">Default: <b data-vd-product-url>—</b>. Hanya https dan domain <?=e(implode(', ',$cfg['demo_domains']))?>.</small><?=$err('demo_url')?></label>
                    </div>
                    <div class="vd3-preview-col">
                        <span class="vd3-label">Pratinjau</span>
                        <div class="vd3-preview">
                            <img data-vd-preview-img alt="" hidden>
                            <span class="vd3-preview-empty" data-vd-preview-empty><?=icon('image')?>Belum ada poster</span>
                            <button type="button" class="vd3-preview-play" data-vd-preview-play aria-label="Putar pratinjau video"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13l11-6.5z"/></svg></button>
                        </div>
                        <small class="field-hint">Klik Play untuk menguji video sebelum menyimpan.</small>
                    </div>
                </div>
            </section>
        </div>

        <div class="ct3-panel" role="tabpanel" id="ct3-panel-publish" aria-labelledby="ct3-tab-publish" data-tab-panel="publish" hidden>
            <section class="panel">
                <div class="panel-heading"><img class="ct3-head-art" src="<?=$art3d('act-promo')?>" alt="" aria-hidden="true"><div><h2>Jadwal Tayang</h2><p>Opsional. Kosongkan untuk tayang tanpa batas waktu (WIB).</p></div></div>
                <div class="vd3-grid">
                    <label>Mulai tayang<span class="field-icon"><?=icon('calendar')?><input type="datetime-local" name="published_from" value="<?=e(old('published_from',$dt($video->published_from)))?>"<?=$invalid('published_from')?>></span><small class="field-hint">Kosong = langsung saat diterbitkan.</small><?=$err('published_from')?></label>
                    <label>Akhir tayang<span class="field-icon"><?=icon('clock')?><input type="datetime-local" name="published_until" value="<?=e(old('published_until',$dt($video->published_until)))?>"<?=$invalid('published_until')?>></span><small class="field-hint">Harus sesudah mulai tayang.</small><?=$err('published_until')?></label>
                </div>
            </section>
            <section class="panel">
                <div class="panel-heading"><img class="ct3-head-art" src="<?=$art3d('stat-page')?>" alt="" aria-hidden="true"><div><h2>Pratinjau Tampilan</h2><p>Tata letak kartu di Beranda. Kartu abu-abu mewakili video lain.</p></div>
                    <div class="vd3-device-bar" role="group" aria-label="Ukuran pratinjau">
                        <button type="button" data-device="phone" aria-pressed="true"><?=icon('phone')?>HP</button>
                        <button type="button" data-device="tablet" aria-pressed="false"><?=icon('tablet')?>Tablet</button>
                        <button type="button" data-device="desktop" aria-pressed="false"><?=icon('monitor')?>Desktop</button>
                    </div>
                </div>
                <div class="vd3-device-frame is-phone" data-device-frame>
                    <ul class="hv-track vd3-device-track" aria-hidden="true">
                        <?php for($i=0;$i<4;$i++): ?><li class="hv-card<?=$i?' vd3-ghost-card':''?>"><span class="hv-thumb"><img class="hv-poster" data-vd-mock-img alt="" hidden><span class="hv-play"><svg viewBox="0 0 24 24"><path d="M8 5.5v13l11-6.5z"/></svg></span></span><span class="hv-body"><span class="hv-chip"><i></i><b data-vd-mock-product><?=$i?'Video lain':'Produk'?></b></span><b class="hv-title" data-vd-mock-title><?=$i?'…':'Judul video'?></b><span class="hv-watch"><?=icon('play')?>Tonton Video</span></span></li><?php endfor; ?>
                    </ul>
                </div>
            </section>
        </div>
    </div>

    <aside class="editor-aside">
        <section class="panel publish-panel">
            <div class="panel-heading"><img class="ct3-head-art" src="<?=$art3d('status-bell')?>" alt="" aria-hidden="true"><div><h2>Publikasi</h2><span class="badge vd3-state vd3-state-<?=e($state)?>"><?=e($state_label)?></span></div></div>
            <?php if($is_new): ?><p class="image-note">Simpan sebagai Draft untuk melengkapi nanti, atau terbitkan bila video &amp; thumbnail sudah siap.</p>
            <?php else: ?><div class="product-updated"><?=icon('calendar')?><span>Terakhir diubah<b><?=e(date('d M Y, H:i',strtotime($video->updated_at)))?> WIB</b></span></div><?php endif; ?>
            <button class="btn publish-save" type="submit" name="intent" value="publish"><?=icon('send')?> Simpan &amp; Terbitkan</button>
            <?php if(!$is_new): ?><button class="btn-outline-green publish-view" type="submit" name="intent" value="save"><?=icon('check')?> Simpan Sesuai Status</button><?php endif; ?>
            <button class="btn-outline-green publish-view" type="submit" name="intent" value="draft"><?=icon('pencil')?> Simpan Draft</button>
            <?php if(!$is_new): ?><button class="publish-delete" type="submit" form="delete-video"><?=icon('trash')?> Hapus Video</button><?php endif; ?>
        </section>
        <section class="panel media-side media-tips">
            <div class="panel-heading"><img class="ct3-head-art" src="<?=$art3d('cp-guide-book')?>" alt="" aria-hidden="true"><h2>Tips Video Demo</h2></div>
            <ul class="check-points">
                <li><?=icon('check')?>Video pendek 20–60 detik, potret 9:16.</li>
                <li><?=icon('check')?>Thumbnail dari screenshot produk sendiri.</li>
                <li><?=icon('check')?>Gunakan data dummy, tanpa NIK / data pasien / data pajak asli.</li>
                <li><?=icon('check')?>Uji link "Coba Aplikasi" sebelum menerbitkan.</li>
            </ul>
        </section>
    </aside>
</form>
<?php if(!$is_new): ?><form id="delete-video" action="<?=e(app_url('admin/video-demo/'.$video->id.'/hapus'))?>" method="post" hidden data-confirm="Hapus video &quot;<?=e($video->title)?>&quot;? Video tidak lagi tampil di website."><?=csrf_field()?><?=method_field('DELETE')?></form><?php endif; ?>
<script>
(function(){
    var del=document.getElementById('delete-video');
    if(del)del.addEventListener('submit',function(e){if(!confirm(del.dataset.confirm))e.preventDefault();});
    var form=document.querySelector('[data-vd-form]'); if(!form)return;
    var $=function(s){return form.querySelector(s);}, $$=function(s){return [].slice.call(form.querySelectorAll(s));};
    var urls=JSON.parse(form.dataset.productUrls||'{}'), product=$('[data-vd-product]'), productUrl=$('[data-vd-product-url]');
    var currentVideo=<?=json_encode($current_video,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>, objectVideo='';
    var mockProduct=$$('[data-vd-mock-product]')[0], mockTitle=$$('[data-vd-mock-title]')[0];
    function syncProduct(){var u=urls[product.value]||'';productUrl.textContent=u||'— (produk belum punya URL demo)';mockProduct.textContent=product.value?product.options[product.selectedIndex].textContent:'Produk';}
    product.addEventListener('change',syncProduct);syncProduct();
    $$('[data-count-for]').forEach(function(c){var i=form.elements[c.dataset.countFor];var f=function(){c.textContent=i.value.length+' / '+i.maxLength+' karakter';};i.addEventListener('input',f);f();});
    var title=$('[data-vd-title]');var t=function(){mockTitle.textContent=title.value||'Judul video';};title.addEventListener('input',t);t();
    function syncSource(){var v=(form.querySelector('[data-vd-source]:checked')||{}).value;$$('[data-source-panel]').forEach(function(p){p.hidden=p.dataset.sourcePanel!==v;});}
    $$('[data-vd-source]').forEach(function(r){r.addEventListener('change',syncSource);});syncSource();
    var img=$('[data-vd-preview-img]'),empty=$('[data-vd-preview-empty]'),mock=$$('[data-vd-mock-img]')[0],posterFile=$('[data-vd-poster-file]'),posterName=$('[data-poster-name]');
    function setPoster(u){img.hidden=!u;empty.hidden=!!u;mock.hidden=!u;if(u){img.src=u;mock.src=u;}}
    function pickedPoster(){var p=form.querySelector('[data-vd-poster-pick]:checked');return p&&p.dataset.url?p.dataset.url:'';}
    var maxPoster=+form.dataset.maxPoster*1048576,maxVideo=+form.dataset.maxVideo*1048576;
    posterFile.addEventListener('change',function(){var f=posterFile.files[0];if(!f){posterName.textContent='Unggah poster baru';setPoster(pickedPoster());return;}
        if(f.size>maxPoster){alert('Poster maksimal '+form.dataset.maxPoster+' MB.');posterFile.value='';return;}
        posterName.textContent=f.name;setPoster(URL.createObjectURL(f));});
    $$('[data-vd-poster-pick]').forEach(function(r){r.addEventListener('change',function(){if(!posterFile.files.length)setPoster(pickedPoster());});});
    setPoster(pickedPoster());
    var videoFile=$('[data-vd-video-file]'),videoName=$('[data-video-name]');
    videoFile.addEventListener('change',function(){var f=videoFile.files[0];if(objectVideo){URL.revokeObjectURL(objectVideo);objectVideo='';}
        if(f&&f.size>maxVideo){alert('Ukuran video maksimal '+form.dataset.maxVideo+' MB.');videoFile.value='';return;}
        if(f){objectVideo=URL.createObjectURL(f);videoName.textContent=f.name;}});
    function youtubeId(u){var m=String(u).trim().match(/^https?:\/\/(?:www\.|m\.)?(?:youtube\.com\/(?:watch\?(?:.*&)?v=|shorts\/|embed\/|live\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);return m?m[1]:'';}
    /* Pratinjau memakai pemutar modal yang sama dengan Beranda (assets/video-demo.js). */
    $('[data-vd-preview-play]').addEventListener('click',function(){
        var src=(form.querySelector('[data-vd-source]:checked')||{}).value, data={title:title.value||'Pratinjau video',product:product.value?product.options[product.selectedIndex].textContent:'',poster:img.hidden?'':img.src,demo:$('[data-vd-demo]').value||urls[product.value]||''};
        if(src==='youtube'){data.youtube=youtubeId($('[data-vd-youtube]').value);if(!data.youtube){alert('Isi link YouTube yang valid terlebih dahulu.');return;}}
        else{data.src=objectVideo||currentVideo;if(!data.src){alert('Pilih file MP4 terlebih dahulu.');return;}}
        if(window.DWNVideoDemo)window.DWNVideoDemo.open(data,this);
    });
    var frame=document.querySelector('[data-device-frame]'),devices=[].slice.call(document.querySelectorAll('[data-device]'));
    devices.forEach(function(b){b.addEventListener('click',function(){frame.className='vd3-device-frame is-'+b.dataset.device;devices.forEach(function(o){o.setAttribute('aria-pressed',String(o===b));});});});
})();
</script>
