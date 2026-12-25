<?php
$mission=$settings['about_mission'];
// Ringkasan: satu paragraf per blok teks (dipisah baris kosong/baris baru) agar mudah dibaca.
$introParagraphs=array_values(array_filter(array_map('trim',preg_split('/\R+/u',(string)$settings['about_intro_text'])),'strlen'));
$quote=trim((string)$settings['about_quote']);
?>
<div class="wrap about-page">
    <section class="about-intro" id="siapa-kami">
        <div class="about-intro-frame"><img class="about-intro-art" src="<?=e(asset_url('assets/about-team-v1.webp'))?>" width="1200" height="614" alt="Tim Digital Warga Nusantara berdiskusi menggunakan laptop" loading="eager" decoding="async"></div>
        <div class="about-intro-copy">
            <h2><?=e($settings['about_intro_title'])?></h2>
            <i class="about-ornament" aria-hidden="true"></i>
            <div class="about-intro-text" id="about-intro-text"><?php foreach($introParagraphs as $paragraph): ?><p><?=e($paragraph)?></p><?php endforeach; ?></div>
            <?php if(count($introParagraphs)>1): ?><button type="button" class="about-intro-more" aria-expanded="false" aria-controls="about-intro-text" data-label="Baca selengkapnya"><span>Baca selengkapnya</span><?=icon('chevron')?></button><?php endif; ?>
        </div>
        <?php if($quote!==''): ?><figure class="about-quote about-intro-quote"><blockquote><p><?=e($quote)?></p></blockquote></figure><?php endif; ?>
    </section>

    <?php $values=$settings['core_values']; $valueIcons=value_icons(array_column($values,0)); ?>
    <section class="about-pillars" aria-label="Visi dan misi" data-cp-tabs data-tab="visi">
        <?php /* HP: tab Visi / Misi / Nilai (desktop tetap dua kartu). */ ?>
        <div class="cp-tabbar" role="tablist" aria-label="Visi, misi, dan nilai">
            <button type="button" role="tab" data-tab-btn="visi" aria-selected="true"><span class="about-box-icon about-3d-icon about-3d-star" aria-hidden="true"></span>Visi</button>
            <button type="button" role="tab" data-tab-btn="misi" aria-selected="false"><span class="about-box-icon about-3d-icon about-3d-target" aria-hidden="true"></span>Misi</button>
            <button type="button" role="tab" data-tab-btn="nilai" aria-selected="false"><?=icon('layers')?>Nilai</button>
        </div>
        <article class="about-box about-box-vision">
            <header class="about-pillar-heading">
                <span class="about-box-icon about-3d-icon about-3d-star" aria-hidden="true"></span>
                <h2>Visi</h2>
            </header>
            <p><?=e($settings['about_vision'])?></p>
        </article>
        <article class="about-box about-box-mission">
            <header class="about-pillar-heading">
                <span class="about-box-icon about-3d-icon about-3d-target" aria-hidden="true"></span>
                <h2>Misi</h2>
            </header>
                <?php if(count($mission)===1): ?><p><?=e($mission[0])?></p>
                <?php else:
                    // Ikon tiap misi ditebak dari isinya; urutan cadangan bila tidak ada yang cocok.
                    $missionIcon=static function(string $text,int $i): string {
                        $t=strtolower($text);
                        foreach(['aplikasi'=>'laptop','transformasi'=>'rocket','pelayanan'=>'bolt','layanan'=>'bolt','terjangkau'=>'handshake','solusi'=>'handshake','inovasi'=>'bulb','berkelanjutan'=>'bulb','administrasi'=>'clipboard','transparan'=>'shield'] as $needle=>$ic) if(strpos($t,$needle)!==false) return $ic;
                        return ['star','target','heart','users','globe'][$i%5];
                    }; ?>
                <ul class="mission-icons"><?php foreach($mission as $i=>$item): ?><li><span class="mission-ic" aria-hidden="true"><?=icon($missionIcon($item,$i))?></span><?=e($item)?></li><?php endforeach; ?></ul><?php endif; ?>
        </article>
        <article class="about-box cp-values-panel" aria-label="Nilai">
            <header class="about-pillar-heading"><h2>Nilai</h2></header>
            <ul><?php foreach($values as [$title,$text]): ?><li><span><b><?=e($title)?></b> — <?=e($text)?></span></li><?php endforeach; ?></ul>
        </article>
    </section>

    <section class="about-principles" id="nilai">
        <h2 class="about-values-title"><span><?=e($settings['about_values_title'])?></span></h2>
        <div class="about-principle-grid about-principle-count-<?=min(count($values),6)?>">
            <?php foreach($values as $index=>[$title,$text]): $vi=$valueIcons[$index]; ?>
            <article class="about-value about-value-<?=$index%3?>">
                <?php if($vi['sprite']): ?><span class="about-value-icon about-3d-icon about-3d-<?=e($vi['sprite'])?>" aria-hidden="true"></span>
                <?php else: ?><span class="about-value-icon about-3d-icon about-3d-badge" aria-hidden="true"><span class="about-badge-tile"><?=icon($vi['icon'])?></span></span><?php endif; ?>
                <div><h3><?=e($title)?></h3><p><?=e($text)?></p></div>
            </article>
            <?php endforeach; ?>
        </div>
    </section>
</div>
<script>/* Ringkasan Company Profile di HP. */
document.querySelectorAll('[data-cp-tabs]').forEach(function(box){box.querySelectorAll('[data-tab-btn]').forEach(function(btn){btn.addEventListener('click',function(){box.dataset.tab=btn.dataset.tabBtn;box.querySelectorAll('[data-tab-btn]').forEach(function(b){b.setAttribute('aria-selected',b===btn?'true':'false')});});});});
document.querySelectorAll('.about-intro-more').forEach(function(btn){btn.addEventListener('click',function(){var open=btn.closest('.about-intro-copy').classList.toggle('is-open');btn.setAttribute('aria-expanded',open?'true':'false');btn.querySelector('span').textContent=open?'Tutup ringkasan':(btn.dataset.label||'Baca selengkapnya');});});
</script>
