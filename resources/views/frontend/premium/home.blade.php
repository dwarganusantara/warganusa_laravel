<?php
/* Beranda: hero, kartu solusi (dari produk CMS), alasan memilih, dan ajakan demo. Teks dari Pengaturan > Beranda. */
$split=static function(string $value): array { return array_map('trim',explode('|',$value,2)); };
$lines=config('dwn.title_lines')[$page->title]??[$page->title,''];
if(mb_strtolower(trim((string)$page->title))===mb_strtolower(trim((string)$settings['brand']))) $lines=['Teknologi untuk Masyarakat yang','Lebih Baik'];
[$productsTitle,$productsAccent]=$split($settings['home_products_title'])+[1=>''];
// Judul hero: desktop "… Masyarakat yang / Lebih Baik"; HP/tablet "Teknologi untuk / Masyarakat Lebih Baik".
$heroHead=trim((string)$lines[0]); $heroYang='';
if(preg_match('/^(.*\S)\s+(yang)$/iu',$heroHead,$m)) { $heroHead=$m[1]; $heroYang=$m[2]; }
$heroWords=preg_split('/\s+/u',$heroHead); $heroLast=(string)array_pop($heroWords); $heroFirst=implode(' ',$heroWords);
// Deskripsi singkat kartu untuk HP/tablet (mockup mobile).
$shortName=['rt-rw'=>'RT/RW Digital','tpu'=>'TPU Digital','digital-warung'=>'Warung Digital','klinik-hewan'=>'My Vets','aplikasi-pajak-ku'=>'Pajak Ku','kalkulator-pajak'=>'Kalkulator Dokter'];
$shortDesc=['rt-rw'=>'Administrasi dan layanan warga.','tpu'=>'Pendataan dan layanan pemakaman.','digital-warung'=>'Kasir dan laporan usaha.','klinik-hewan'=>'Klinik hewan dan pet shop.','aplikasi-pajak-ku'=>'Pendampingan lapor SPT.','kalkulator-pajak'=>'Perhitungan pajak dokter.'];
$tones=['green','orange','blue','purple','teal','peach'];
$slugTones=['rt-rw'=>'green','tpu'=>'orange','digital-warung'=>'blue','klinik-hewan'=>'purple','aplikasi-pajak-ku'=>'teal','kalkulator-pajak'=>'peach'];
$whyArt=['why-laptop','why-shield','why-layers','why-headset'];
$whyMobile=['Mudah Digunakan','Aman & Transparan','Fleksibel','Pendampingan'];
// Gambar kartu & hero bisa diganti di Admin > Tampilan (grup Beranda); bawaan dari assets/home.
$cardArt=static function($product): string {
    $url=art_url('home-card-'.$product->slug,'assets/home/card-'.$product->slug.'.png');
    if($url!=='') return '<img class="solution-art solution-art-'.e($product->slug).'" src="'.e($url).'" alt="" loading="lazy" decoding="async">';
    if(!empty($product->image)) return '<img class="solution-art solution-art-upload" src="'.e(asset_url('storage/'.$product->image)).'" alt="" loading="lazy" decoding="async">';
    return '<span class="solution-art solution-art-icon">'.icon(product_icon($product)).'</span>';
};
?>
<section class="home-hero">
    <div class="home-hero-visual">
        <img class="home-hero-art" src="<?=e(art_url('home-hero','assets/home/hero-ecosystem-v2.png'))?>" width="1500" height="1000" alt="Peta layanan <?=e($settings['brand'])?>: RT/RW Digital, TPU Digital, Warung Digital, My Vets, Pajak Ku, dan Kalkulator Pajak" fetchpriority="high" decoding="sync">
        <div class="home-service-labels" aria-hidden="true">
            <span class="service-label-rtrw"><?=icon('home')?><b>RT/RW<small>Digital</small></b></span>
            <span class="service-label-tpu"><?=icon('pin')?><b>TPU<small>Digital</small></b></span>
            <span class="service-label-warung"><?=icon('store')?><b>Warung<small>Digital</small></b></span>
            <span class="service-label-vets"><?=icon('paw')?><b>My Vets</b></span>
            <span class="service-label-pajak"><?=icon('file')?><b>Pajak Ku</b></span>
            <span class="service-label-kalkulator"><?=icon('calculator')?><b>Kalkulator<small>Pajak</small></b></span>
        </div>
    </div>
    <div class="wrap home-hero-inner">
        <div class="home-hero-copy">
            <span class="home-hero-label"><i></i><?=e($settings['home_hero_subtitle'])?></span>
            <h1><?=e($heroFirst)?><br class="hero-br-m"> <?=e($heroLast)?><?php if($heroYang!==''): ?><span class="hero-yang"> <?=e($heroYang)?></span><?php endif; ?><?php if($lines[1]!==''): ?><br class="hero-br-d"> <em><?=e($lines[1])?><svg class="home-hero-spark" viewBox="0 0 40 40" aria-hidden="true"><path d="M8 26 2 30M10 16 3 13M20 8l-2-7"/></svg></em><?php endif; ?></h1>
            <p><span class="home-only-d"><?=e($settings['home_about_text'])?></span><span class="home-only-m">Aplikasi praktis untuk warga, usaha, dan layanan.</span></p>
            <div class="home-hero-actions">
                <a class="home-btn" href="#solusi">Jelajahi Produk<?=icon('arrow')?></a>
                <a class="home-btn home-btn-outline" href="<?=e(page_url('produk'))?>">Coba Demo<?=icon('arrow')?></a>
            </div>
        </div>
    </div>
</section>

<section class="wrap home-solutions" id="solusi">
    <div class="home-heading">
        <span class="home-heading-line" aria-hidden="true"></span>
        <h2><span class="home-only-d"><?=e($productsTitle)?><?php if($productsAccent!==''): ?> <em><?=e($productsAccent)?></em><?php endif; ?></span><span class="home-only-m">Pilih Aplikasi</span></h2>
        <span class="home-heading-line" aria-hidden="true"></span>
        <p><span class="home-only-d"><?=e($settings['home_about_title'])?></span><span class="home-only-m"><?=count($products)?> solusi tersedia</span></p>
    </div>
    <div class="solution-grid">
        <?php foreach($products as $index=>$product): $detail=app_url('produk/'.$product->slug); $meta=product_catalog_meta($product,$settings); ?>
        <article class="solution-card tone-<?=$slugTones[$product->slug]??$tones[$index%count($tones)]?>">
            <span class="solution-icon"><?=icon(product_icon($product))?></span>
            <h3><a href="<?=e($detail)?>"><span class="home-only-d"><?=e($meta['name'])?></span><span class="home-only-m"><?=e($shortName[$product->slug]??$meta['name'])?></span></a></h3>
            <p><span class="home-only-d"><?=e($meta['description'])?></span><span class="home-only-m"><?=e($shortDesc[$product->slug]??str_limit((string)$meta['description'],22))?></span></p>
            <span class="solution-go" aria-hidden="true">Lihat Detail<?=icon('arrow')?></span>
            <?=$cardArt($product)?>
        </article>
        <?php endforeach; ?>
    </div>
</section>

@include('frontend.premium.video_demo')

<section class="wrap home-why"aria-labelledby="why-title">
    <div class="home-heading home-why-heading"><span class="home-heading-line" aria-hidden="true"></span><h2 id="why-title"><span class="home-only-d"><?=e(str_replace('|','',$settings['home_why_title']))?></span><span class="home-only-m">Kenapa Kami?</span></h2><span class="home-heading-line" aria-hidden="true"></span></div>
    <ul class="home-why-grid">
        <?php foreach(array_slice($settings['home_why_items'],0,4) as $index=>[$title,$text]): ?>
        <li title="<?=e($text)?>"><img class="home-why-art" src="<?=versioned_asset('assets/home/'.$whyArt[$index%4].'.png')?>" width="90" height="86" alt="" loading="lazy"><span><b><span class="home-only-d"><?=e($title)?></span><span class="home-only-m"><?=e($whyMobile[$index]??$title)?></span></b><small class="sr-only"><?=e($text)?></small></span></li>
        <?php endforeach; ?>
    </ul>
</section>

<?php [$ctaTitle,$ctaAccent]=$split($settings['home_cta_title'])+[1=>'']; ?>
<section class="wrap home-cta">
    <div class="home-cta-card">
        <img class="home-cta-art" src="<?=versioned_asset('assets/home/cta-landmark.jpg')?>" width="456" height="118" alt="" loading="lazy">
        <div class="home-cta-copy">
            <h2><span class="home-only-d"><?=e($ctaTitle)?><?php if($ctaAccent!==''): ?> <em><?=e($ctaAccent)?></em><?php endif; ?></span><span class="home-only-m">Punya kebutuhan aplikasi?<br>Mari diskusikan bersama.</span></h2>
            <?php if(trim((string)$settings['home_cta_text'])!==''): ?><p><?=e($settings['home_cta_text'])?></p><?php endif; ?>
        </div>
        <a class="home-btn home-btn-gold" href="<?=e($wa)?>" target="_blank" rel="noopener">Konsultasi Gratis<?=icon('arrow')?></a>
    </div>
</section>
