<?php
$format_size=static function(int $bytes): string {
    if($bytes>=1048576) return number_format($bytes/1048576,1,',','.').' MB';
    return number_format(max(1,$bytes/1024),0,',','.').' KB';
};
$art=static function(string $name): string { return e(asset_url('assets/dash3d/'.$name.'.png')); };
$months=['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$id_date=static function(string $ts) use($months): string { $t=strtotime($ts); return date('d',$t).' '.$months[(int)date('n',$t)].' '.date('Y',$t); };
$sizes=[];
foreach($items as $item) $sizes[$item->id]=is_file(public_path('storage/'.$item->path))?filesize(public_path('storage/'.$item->path)):0;
$total=array_sum($sizes);
$count=count($items);
?>
<div class="md3">
<section class="md3-hero">
    <img class="md3-hero-art" src="<?=$art('md-hero-folder')?>" width="196" height="130" alt="" aria-hidden="true">
    <div class="md3-hero-text">
        <h1>Pustaka Media</h1>
        <p>Unggah gambar di sini, lalu pilih di editor konten atau menu Tampilan Website.</p>
    </div>
</section>

<section class="md3-stats" aria-label="Ringkasan media">
    <div class="md3-stat"><img src="<?=$art('md-stat-files')?>" alt="" aria-hidden="true"><div><strong><?=$count?></strong><small>File Media</small></div></div>
    <div class="md3-stat"><img src="<?=$art('md-stat-db')?>" alt="" aria-hidden="true"><div><strong><?=e($format_size($total))?></strong><small>Digunakan</small></div></div>
    <div class="md3-stat"><img src="<?=$art('md-stat-image')?>" alt="" aria-hidden="true"><div><b>JPG · PNG · WebP</b></div></div>
    <div class="md3-stat"><img src="<?=$art('md-stat-layers')?>" alt="" aria-hidden="true"><div><b>Maks. 4 MB / file</b></div></div>
</section>

<form class="md3-upload" action="<?=e(app_url('admin/media'))?>" method="post" enctype="multipart/form-data"><?=csrf_field()?>
    <label class="md3-drop" for="media-file">
        <img src="<?=$art('md-cloud')?>" width="108" height="76" alt="" aria-hidden="true">
        <span class="md3-drop-text"><b data-drop-title>Seret gambar ke sini</b> atau pilih file<small>Dimensi maks. 6000 × 6000 px</small></span>
        <span class="md3-upload-btn"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>Unggah File</span>
        <input id="media-file" name="image" type="file" accept="image/jpeg,image/png,image/webp" required>
    </label>
</form>

<section class="md3-gallery">
    <header class="md3-gallery-head">
        <h2><?=icon('image')?>Galeri Media <span class="md3-count"><?=$count?> file</span></h2>
        <?php if($items): ?>
        <div class="md3-tools">
            <label class="md3-search"><svg class="admin-svg" aria-hidden="true"><use href="#i-search"></use></svg><span class="sr-only">Cari media</span><input id="media-search" type="search" placeholder="Cari media..."></label>
            <label class="sr-only" for="media-sort">Urutkan</label>
            <select id="media-sort" class="md3-sort"><option value="new">Terbaru</option><option value="old">Terlama</option><option value="name">Nama A–Z</option><option value="size">Ukuran terbesar</option></select>
            <div class="md3-switch" role="group" aria-label="Tampilan galeri">
                <button type="button" data-media-view="grid" aria-pressed="true"><?=icon('grid')?>Grid</button>
                <button type="button" data-media-view="list" aria-pressed="false"><?=icon('sliders')?>Daftar</button>
            </div>
            <label class="md3-multi"><input type="checkbox" id="media-multi">Pilih beberapa</label>
        </div>
        <?php endif; ?>
    </header>

    <?php if(!$items): ?>
    <div class="md3-empty"><img src="<?=$art('md-hero-folder')?>" alt="" aria-hidden="true"><h3>Belum ada media</h3><p>Unggah gambar untuk dipakai di editor konten dan pengaturan tampilan.</p></div>
    <?php else: ?>
    <div class="md3-grid" id="media-grid">
        <?php foreach($items as $item): $url=asset_url('storage/'.$item->path); $ext=strtolower(pathinfo($item->path,PATHINFO_EXTENSION)); $ext=$ext==='jpeg'?'jpg':$ext; ?>
        <article class="md3-card" data-name="<?=e(mb_strtolower($item->name))?>" data-time="<?=e(strtotime($item->created_at))?>" data-size="<?=(int)$sizes[$item->id]?>" data-url="<?=e($url)?>">
            <label class="md3-check"><input type="checkbox" aria-label="Pilih <?=e($item->name)?>"></label>
            <a class="md3-thumb" href="<?=e($url)?>" target="_blank" rel="noopener"><img src="<?=e($url)?>" alt="<?=e($item->name)?>" loading="lazy" decoding="async"></a>
            <div class="md3-info">
                <h3 title="<?=e($item->name)?>"><?=icon('image')?><span><?=e($item->name)?></span></h3>
                <small><?=e($format_size($sizes[$item->id]))?> • <?=e($id_date($item->created_at))?></small>
            </div>
            <div class="md3-foot">
                <span class="md3-chip md3-chip-<?=e($ext)?>"><?=e($ext==='webp'?'WebP':strtoupper($ext))?></span>
                <details class="md3-menu">
                    <summary aria-label="Aksi untuk <?=e($item->name)?>">•••</summary>
                    <div>
                        <a href="<?=e($url)?>" target="_blank" rel="noopener"><?=icon('eye')?>Buka gambar</a>
                        <button type="button" data-copy="<?=e($url)?>"><?=icon('clipboard')?>Salin URL</button>
                        <a href="<?=e($url)?>" download><?=icon('download')?>Unduh</a>
                    </div>
                </details>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <p class="md3-noresult" hidden>Tidak ada media yang cocok dengan pencarian.</p>
    <?php endif; ?>
</section>

<div class="md3-bottom">
    <div class="md3-selectbar" hidden><b data-selected-count>0 dipilih</b><button type="button" data-copy-selected><?=icon('clipboard')?>Salin URL terpilih</button></div>
    <div class="md3-storage"><img src="<?=$art('md-db-small')?>" width="40" height="40" alt="" aria-hidden="true"><span><b>Penyimpanan: <?=e($format_size($total))?></b> dari <?=$count?> file</span></div>
</div>
</div>
<script>(function(){
    var input=document.getElementById('media-file'),drop=document.querySelector('.md3-drop'),form=document.querySelector('.md3-upload');
    /* Pilih atau lepas file langsung mengunggah. */
    input.addEventListener('change',function(){if(input.files.length){drop.querySelector('[data-drop-title]').textContent='Mengunggah '+input.files[0].name+'…';drop.classList.add('is-busy');form.submit();}});
    ['dragenter','dragover'].forEach(function(t){drop.addEventListener(t,function(e){e.preventDefault();drop.classList.add('is-over');});});
    ['dragleave','drop'].forEach(function(t){drop.addEventListener(t,function(e){e.preventDefault();drop.classList.remove('is-over');});});
    drop.addEventListener('drop',function(e){if(e.dataTransfer.files.length){input.files=e.dataTransfer.files;input.dispatchEvent(new Event('change'));}});
    var grid=document.getElementById('media-grid');if(!grid)return;
    var cards=[].slice.call(grid.children),search=document.getElementById('media-search'),sort=document.getElementById('media-sort'),empty=document.querySelector('.md3-noresult');
    search.addEventListener('input',function(){var q=search.value.trim().toLowerCase(),shown=0;cards.forEach(function(c){var ok=c.dataset.name.indexOf(q)!==-1;c.hidden=!ok;if(ok)shown++;});empty.hidden=shown>0;});
    sort.addEventListener('change',function(){var by=sort.value;cards.sort(function(a,b){return by==='name'?a.dataset.name.localeCompare(b.dataset.name,'id'):by==='old'?a.dataset.time-b.dataset.time:by==='size'?b.dataset.size-a.dataset.size:b.dataset.time-a.dataset.time;}).forEach(function(c){grid.appendChild(c);});});
    var views=[].slice.call(document.querySelectorAll('[data-media-view]'));
    views.forEach(function(b){b.addEventListener('click',function(){grid.classList.toggle('is-list',b.dataset.mediaView==='list');views.forEach(function(o){o.setAttribute('aria-pressed',String(o===b));});});});
    var flash=function(b,text){var old=b.innerHTML;b.classList.add('is-done');b.lastChild.nodeValue=text;setTimeout(function(){b.classList.remove('is-done');b.innerHTML=old;},1500);};
    var copy=function(text,b,done){if(!navigator.clipboard)return;navigator.clipboard.writeText(text).then(function(){flash(b,done);});};
    grid.addEventListener('click',function(e){var b=e.target.closest('[data-copy]');if(b)copy(b.dataset.copy,b,'Tersalin!');});
    /* Tutup menu ••• lain saat satu dibuka atau klik di luar. */
    document.addEventListener('click',function(e){[].forEach.call(document.querySelectorAll('.md3-menu[open]'),function(m){if(!m.contains(e.target))m.removeAttribute('open');});});
    /* Mode pilih beberapa: salin banyak URL sekaligus. */
    var multi=document.getElementById('media-multi'),bar=document.querySelector('.md3-selectbar'),countEl=bar.querySelector('[data-selected-count]'),copySel=bar.querySelector('[data-copy-selected]');
    var picked=function(){return cards.filter(function(c){return c.querySelector('.md3-check input').checked;});};
    var refresh=function(){var n=picked().length;countEl.textContent=n+' dipilih';copySel.disabled=!n;cards.forEach(function(c){c.classList.toggle('is-picked',c.querySelector('.md3-check input').checked);});};
    multi.addEventListener('change',function(){grid.classList.toggle('is-selecting',multi.checked);bar.hidden=!multi.checked;if(!multi.checked)cards.forEach(function(c){c.querySelector('.md3-check input').checked=false;});refresh();});
    grid.addEventListener('change',function(e){if(e.target.closest('.md3-check'))refresh();});
    grid.addEventListener('click',function(e){if(!multi.checked||e.target.closest('.md3-menu,.md3-check'))return;var card=e.target.closest('.md3-card');if(!card)return;e.preventDefault();var box=card.querySelector('.md3-check input');box.checked=!box.checked;refresh();});
    copySel.addEventListener('click',function(){copy(picked().map(function(c){return c.dataset.url;}).join('\n'),copySel,'Tersalin!');});
})();</script>
