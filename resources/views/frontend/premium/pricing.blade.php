<?php
$plans=[
    'csr'=>['icon'=>'handshake','fallback'=>'Rp 0 | Bayar Seikhlasnya'],
    'managed'=>['icon'=>'server','fallback'=>'Rp 299.000 | / bulan'],
    'full'=>['icon'=>'settings','fallback'=>'Sesuai Kebutuhan'],
];
// Harga diatur per paket: awalan (price_x_prefix), nominal (price_x), keterangan (price_x_note).
// Format lama "Mulai Rp 3.500.000 | Sekali Bayar" dalam satu field tetap dibaca.
$priceOf=static function($package) use($settings,$plans){
    $key='price_'.$package->slug;
    $raw=trim((string)($settings[$key]??''))?:($plans[$package->slug]['fallback']??'Sesuai Kebutuhan');
    $parts=array_map('trim',explode('|',$raw,2));
    $prefix=trim((string)($settings[$key.'_prefix']??''));
    $note=trim((string)($settings[$key.'_note']??''))?:($parts[1]??'');
    // "3500000" ditampilkan "3.500.000"; angka yang sudah bertitik dibiarkan.
    if(preg_match('/^(.*?)(?:\bRp\.?\s*)?(\d[\d.,]*)\s*(.*)$/u',$parts[0],$m)) return ['prefix'=>$prefix?:trim($m[1]),'amount'=>ctype_digit($m[2])?number_format((int)$m[2],0,',','.'):$m[2],'note'=>$note?:trim($m[3])];
    return ['prefix'=>$prefix,'amount'=>NULL,'text'=>$parts[0],'note'=>$note];
};
$badge=array_map('trim',explode('(',$settings['pricing_featured_badge'],2));
$cell=static function(string $value,string $tone): string {
    if($value===''||$value==='-'||$value==='–') return '<span class="price-dash" aria-label="Tidak termasuk">–</span>';
    if(preg_match('/^\[(.+)\]$/u',$value,$m)) return '<span class="price-pill price-pill-'.$tone.'">'.e($m[1]).'</span>';
    if(preg_match('/^v(?:\s+(.+))?$/iu',$value,$m)) return '<span class="price-check" role="img" aria-label="Termasuk">'.icon('check').'</span>'.(isset($m[1])?'<small>'.e($m[1]).'</small>':'');
    return e($value);
};
$tones=['csr','managed','full'];
$rowIcons=['file','globe','settings','support','layers','image','sliders','code','users','clipboard'];
$whyTitle=array_map('trim',explode('|',$settings['pricing_why_title'],2));
$compareWords=preg_split('/\s+/',trim($settings['pricing_compare_title']));
?>
<?php $isPromo=($pricingView??'regular')==='promo'; ?>
<div class="wrap pricing-page">
    <?php if($isPromo&&$promos):
        // Periode gabungan promo yang tayang (mulai paling awal – berakhir paling akhir), format ringkas untuk HP.
        $periodStarts=array_filter(array_map(static function($p) use($settings){ return promo_info($p,$settings)['start']; },$promos));
        $periodEnds=array_filter(array_map(static function($p) use($settings){ return promo_info($p,$settings)['end']; },$promos));
        $shortMonths=['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $shortDate=static function(string $d,bool $year) use($shortMonths){ $t=strtotime($d); return date('j',$t).' '.$shortMonths[(int)date('n',$t)].($year?' '.date('Y',$t):''); };
        $periodText='';
        if($periodStarts&&$periodEnds){ $s=min($periodStarts); $en=max($periodEnds); $periodText=$shortDate($s,date('Y',strtotime($s))!==date('Y',strtotime($en))).'–'.$shortDate($en,TRUE); }
        elseif($periodEnds) $periodText='Hingga '.$shortDate(max($periodEnds),TRUE);
        if($periodText!==''): ?>
    <p class="pr-m promo-period-line"><?=icon('calendar')?><?=e($periodText)?></p>
    <?php endif; endif; ?>
    <nav class="price-tabs" aria-label="Jenis paket">
        <a href="<?=e(app_url('paket-promo/promo-terbaru'))?>" class="<?=$isPromo?'active':''?>"<?=$isPromo?' aria-current="page"':''?>><?=icon('bolt')?><?=e($settings['pricing_promo_title'])?><?php if($promos): ?><b><?=count($promos)?></b><?php endif; ?></a>
        <a href="<?=e(page_url('harga'))?>" class="<?=$isPromo?'':'active'?>"<?=$isPromo?'':' aria-current="page"'?>><?=icon('layers')?><span class="pr-d"><?=e($settings['pricing_regular_title'])?></span><span class="pr-m">Paket Reguler</span></a>
    </nav>
    <?php if($isPromo): ?>
    <section class="promo-event" aria-label="<?=e($settings['pricing_promo_title'])?>">
        <?php if($notice=session('promo_checkout_notice')): ?><p role="status"><?=e($notice)?></p><?php endif; ?>
        <?php if(!$promos): ?>
        <div class="promo-empty"><span class="price-section-icon"><?=icon('bolt')?></span><h2>Belum ada promo yang berlangsung</h2><p>Nantikan penawaran event berikutnya. Sementara itu, lihat paket reguler kami yang berlaku sepanjang waktu.</p><a class="btn" href="<?=e(page_url('harga'))?>">Lihat <?=e($settings['pricing_regular_title'])?><?=icon('arrow')?></a></div>
        <?php endif; ?>
        <div class="promo-event-grid<?=count($promos)===1?' is-single':''?>">
        <?php foreach($promos as $promo): $info=promo_info($promo,$settings); $art=promo_art($promo,$info); $offer=$promoOffers[$promo->id]??NULL; $contact=page_url('kontak',['package'=>$promo->title]); ?>
            <article class="promo-card promo-card-v2 theme-<?=e($art['theme'])?>">
                <?php if($info['discount']): ?><span class="promo-card-ribbon"><small>Hemat</small><b><?=$info['discount']?>%</b></span><?php endif; ?>
                <?php if($promo->subtitle): ?><span class="promo-card-tag"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="8" cy="8" r="1.6"/></svg><?=e($promo->subtitle)?></span><?php endif; ?>
                <div class="promo-card-media"><img src="<?=e($art['url'])?>" alt="" loading="lazy" decoding="async"></div>
                <div class="promo-card-body">
                    <h3><?=e($promo->title)?></h3>
                    <?php if($info['price']!==''||$info['price_normal']!==''): ?>
                    <div class="promo-card-price">
                        <?php if($info['price_normal']!==''): ?><s aria-label="Harga normal <?=e(price_label($info['price_normal']))?>"><?=e(price_label($info['price_normal']))?></s><?php endif; ?>
                        <?php if($info['price']!==''): ?><strong><?=e(price_label($info['price']))?></strong><?php endif; ?>
                        <?php if($info['price_note']!==''): ?><span><?=e($info['price_note'])?></span><?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <p class="promo-card-period"><?=icon('calendar')?><?=e(promo_period($info))?></p>
                    <?php if($promo->body&&!$promo->features): ?><p class="promo-card-desc"><?=e($promo->body)?></p><?php endif; ?>
                    <?php if($promo->features): ?><ul class="price-plan-features promo-card-features"><?php foreach($promo->features as $feature): ?><li><?=icon('check')?><?=e($feature)?></li><?php endforeach; ?></ul><?php endif; ?>
                    <?php $hasDemo=trim((string)$promo->url)!==''; ?>
                    <div class="promo-card-actions">
                    <?php if($offer): ?>
                        <a class="btn btn-gold promo-card-btn" href="<?=e(app_url('checkout',['promo'=>$promo->slug]))?>">Pesan Promo<?=icon('arrow')?></a>
                    <?php else: ?>
                        <a class="btn btn-gold promo-card-btn promo-card-btn-alt" href="<?=e($contact)?>"><?=e($promo->label ?: 'Konsultasi Promo')?><?=icon('arrow')?></a>
                    <?php endif; ?>
                    <?php if($offer||$hasDemo): ?>
                        <div class="promo-card-links<?=($offer&&$hasDemo)?' is-pair':''?>">
                            <?php if($offer): ?><a class="promo-card-demo" href="<?=e($contact)?>"><?=icon('chat')?><span><?=e($promo->label?:'Konsultasi')?></span></a><?php endif; ?>
                            <?php if($hasDemo): ?><a class="promo-card-demo" href="<?=e($promo->url)?>" target="_blank" rel="noopener"><?=icon('play')?><span>Coba Demo</span><span class="sr-only"> <?=e($promo->title)?> (tab baru)</span></a><?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="promo-card-links is-empty" aria-hidden="true"><span class="promo-card-demo">&nbsp;</span></div>
                    <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
        <?php if(count($promos)>1): ?><div class="promo-dots" aria-hidden="true" data-promo-dots><?php foreach($promos as $i=>$promo): ?><i class="<?=$i===0?'is-active':''?>"></i><?php endforeach; ?></div>
        <script>/* HP: titik penanda carousel promo mengikuti posisi geser. */
        (function(){var g=document.querySelector('.promo-event-grid'),d=document.querySelectorAll('[data-promo-dots] i');if(!g||!d.length)return;g.addEventListener('scroll',function(){var c=g.children[0];if(!c)return;var i=Math.round(g.scrollLeft/(c.getBoundingClientRect().width+12));d.forEach(function(x,k){x.classList.toggle('is-active',k===i)});},{passive:true});})();
        </script><?php endif; ?>
        <?php if($promos&&trim((string)($settings['pricing_promo_note']??''))!==''): ?><p class="pr-m promo-note-line"><?=icon('bolt')?><?=e($settings['pricing_promo_note'])?></p><?php endif; ?>
        <?php if($promos&&trim((string)($settings['pricing_promo_terms']??''))!==''): ?>
        <details class="promo-terms"><summary><?=icon('file')?><b>Syarat Promo</b><?=icon('chevron')?></summary><p><?=e($settings['pricing_promo_terms'])?></p></details>
        <?php endif; ?>
    </section>
    <section class="promo-steps" aria-labelledby="promo-steps-title">
        <h2 id="promo-steps-title">Cara Mendapatkan Promo</h2>
        <ol>
            <?php foreach([['step-megaphone','Pilih Promo'],['step-headset',!empty($promoOffers)?'Pesan atau Konsultasi':'Hubungi Tim'],['step-clipboard',!empty($promoOffers)?'Transfer dan Konfirmasi':'Konfirmasi Layanan']] as [$img,$label]): ?>
            <li><img src="<?=versioned_asset('assets/promo/'.$img.'.png')?>" width="126" height="102" alt="" loading="lazy"><b><?=e($label)?></b></li>
            <?php endforeach; ?>
        </ol>
    </section>
    <?php else: ?>
    <?php if($promos): ?>
    <a class="promo-teaser" href="<?=e(app_url('paket-promo/promo-terbaru'))?>"><span class="price-section-icon"><?=icon('bolt')?></span><span><b><?=count($promos)?> promo<span class="pr-d"> event</span> sedang berlangsung</b><small><?=e(implode(' · ',array_filter(array_map(static function($p){ return $p->subtitle?:$p->title; },$promos))))?></small></span><em>Lihat Promo<?=icon('arrow')?></em></a>
    <?php endif; ?>
    <section class="price-plans">
    <?php foreach($packages as $package):
        $plan=$plans[$package->slug]??$plans['managed']; $price=$priceOf($package); $featured=$package->slug==='managed'; ?>
        <article class="price-plan price-plan-<?=e($package->slug)?><?=$featured?' price-plan-featured':''?>">
            <?php if($featured): ?><span class="price-plan-badge"><?=icon('star')?><b><?=e($badge[0])?></b><?php if(isset($badge[1])): ?> <small>(<?=e($badge[1])?></small><?php endif; ?></span><?php endif; ?>
            <div class="price-plan-top">
            <?php $planArt=['csr'=>'plan-csr','managed'=>'plan-managed','full'=>'plan-full'][$package->slug]??NULL; if($planArt): ?><img class="price-plan-art" src="<?=versioned_asset('assets/promo/'.$planArt.'.png')?>" alt="" loading="lazy"><?php endif; ?>
            <div class="price-plan-head<?=$planArt?' has-art':''?>">
                <span class="price-plan-icon"><?=icon($plan['icon'])?></span>
                <div><h2><?=e($package->title)?></h2><?php if($package->subtitle): ?><span class="price-plan-chip"><?=e($package->subtitle)?></span><?php endif; ?></div>
            </div>
            <div class="price-plan-amount">
                <?php if($price['amount']!==NULL): ?>
                <?php if($price['prefix']): ?><span class="price-prefix"><?=e($price['prefix'])?></span><?php endif; ?><span class="price-currency">Rp</span><strong><?=e($price['amount'])?></strong>
                <?php else: ?><strong class="price-text"><?=e($price['text'])?></strong><?php endif; ?>
                <?php if($price['note']): ?><span class="price-note"><?=e($price['note'])?></span><?php endif; ?>
            </div>
            <?php if($package->body): ?><p class="price-plan-desc"><?=e($package->body)?></p><?php endif; ?>
            </div>
            <ul class="price-plan-features"><?php foreach($package->features??[] as $feature): ?><li><?=icon('check')?><?=e($feature)?></li><?php endforeach; ?></ul>
            <?php $planLabel=$package->label ?: 'Konsultasi Paket'; $planShort=['csr'=>'Ajukan CSR','full'=>'Konsultasi'][$package->slug]??NULL; ?>
            <?php $buyable=$package->slug==='managed'; $planHref=$buyable?app_url('checkout',['package'=>$package->slug]):page_url('kontak',['package'=>$package->title]); ?>
            <a class="btn price-plan-btn<?=$featured?'':' btn-outline'?>" href="<?=e($planHref)?>"><?php if($buyable): ?>Pesan Sekarang<?php elseif($planShort): ?><span class="pr-d"><?=e($planLabel)?></span><span class="pr-m"><?=e($planShort)?></span><?php else: ?><?=e($planLabel)?><?php endif; ?><?=icon('arrow')?></a>
        </article>
    <?php endforeach; ?>
    </section>
    <?php if(count($packages)>1): ?><div class="promo-dots plan-dots" aria-hidden="true" data-plan-dots><?php foreach($packages as $i=>$package): ?><i class="<?=$i===0?'is-active':''?>"></i><?php endforeach; ?></div>
    <script>/* HP: titik penanda carousel paket. */
    (function(){var g=document.querySelector('.price-plans'),d=document.querySelectorAll('[data-plan-dots] i');if(!g||!d.length)return;g.addEventListener('scroll',function(){var c=g.children[0];if(!c)return;var i=Math.round(g.scrollLeft/(c.getBoundingClientRect().width+12));d.forEach(function(x,k){x.classList.toggle('is-active',k===i)});},{passive:true});})();
    </script><?php endif; ?>

    <section class="price-compare" aria-labelledby="price-compare-title">
        <div class="price-compare-intro">
            <span class="price-compare-art" aria-hidden="true"><?=icon('clipboard')?><span><?=icon('check')?></span></span>
            <h2 id="price-compare-title"><?=e(implode(' ',$compareWords))?></h2>
            <p><?=e($settings['pricing_compare_text'])?></p>
        </div>
        <details class="price-compare-fold" open>
        <summary class="pr-m price-compare-summary">
            <span class="price-compare-art" aria-hidden="true"><?=icon('clipboard')?><span><?=icon('check')?></span></span>
            <span class="price-compare-summary-text"><b>Rincian &amp; Syarat Paket</b><small><?=e(implode(' • ',array_map(static function($p){ return preg_replace('/\s*\/.*$/u','',$p->title); },array_slice($packages,0,3))))?></small></span>
            <?=icon('chevron')?>
        </summary>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Tabel perbandingan paket, geser untuk melihat seluruh kolom">
            <table class="price-table">
                <thead><tr><th scope="col">Lingkup Pekerjaan / Fitur</th><?php foreach(array_slice($packages,0,3) as $index=>$package): ?><th scope="col" class="price-col-<?=$tones[$index]?>"><?=e($package->title)?></th><?php endforeach; ?></tr></thead>
                <tbody>
                <?php foreach($settings['pricing_compare_rows'] as $index=>$row): ?>
                <tr><th scope="row"><?=icon($rowIcons[$index%count($rowIcons)])?><?=e($row[0])?></th><?php foreach($tones as $column=>$tone): ?><td class="price-col-<?=$tone?>"><?=$cell($row[$column+1],$tone)?></td><?php endforeach; ?></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        </details>
        <script>if(window.matchMedia('(max-width:900px)').matches)document.querySelector('.price-compare-fold').removeAttribute('open');</script>
    </section>
    <?php endif; ?>

    <?php if(!$isPromo): ?>
    <section class="price-start" aria-labelledby="price-start-title">
        <h2 id="price-start-title" class="price-section-heading">Cara Memulai</h2>
        <ol>
            <?php foreach([
                ['start-pilih','Pilih Paket','Tentukan layanan yang sesuai dengan kebutuhan Anda.'],
                ['start-konsul','Konsultasi Kebutuhan','Diskusikan detail kebutuhan, lingkup, dan tujuan Anda bersama tim kami.'],
                ['start-mulai','Mulai Implementasi','Kami siapkan, konfigurasikan, dan dampingi hingga siap digunakan.'],
            ] as $i=>[$img,$title,$text]): ?>
            <li><img src="<?=versioned_asset('assets/promo/'.$img.'.png')?>" width="104" height="104" alt="" loading="lazy"><div><span class="price-start-no"><?=sprintf('%02d',$i+1)?></span><b><span class="pr-d"><?=e($title)?></span><span class="pr-m"><?=e(['Konsultasi Kebutuhan'=>'Konsultasi & Sesuaikan','Mulai Implementasi'=>'Aktivasi Layanan'][$title]??$title)?></span></b><small><?=e($text)?></small></div></li>
            <?php endforeach; ?>
        </ol>
    </section>
    <?php endif; ?>
</div>
