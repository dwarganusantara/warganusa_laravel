<?php
$benefitCards=[
    ['Mudah Digunakan','Tampilan intuitif untuk berbagai pengguna.'],
    ['Aman & Terpercaya','Hak akses sesuai peran dan kebutuhan.'],
    ['Fleksibel','Fitur dapat disesuaikan.'],
    ['Laporan Praktis','Data lebih mudah dipantau.'],
    ['Berbagai Bidang','Solusi untuk komunitas dan usaha.'],
    ['Proses Lebih Efisien','Membantu pekerjaan lebih cepat.'],
    ['Pilihan Layanan','Paket sesuai kebutuhan.'],
    ['Pendampingan','Bantuan implementasi dan pengembangan.'],
];
?>
<div class="wrap benefits-content">
    <header class="benefits-heading"><i aria-hidden="true"></i><h2>Keunggulan Kami</h2></header>
    <section class="benefits-panel" aria-labelledby="benefits-list-title">
        <h2 id="benefits-list-title" class="sr-only">Daftar keunggulan layanan</h2>
        <div class="benefit-grid">
            <?php foreach($benefitCards as $index=>[$title,$description]): ?>
            <article class="benefit-card">
                <div class="benefit-visual" aria-hidden="true"><span class="benefit-icon benefit-icon-<?=$index?>"></span></div>
                <h3><?=e($title)?></h3><p><?=e($description)?></p>
            </article>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="benefits-support" aria-labelledby="support-title">
        <img class="benefits-support-team" src="<?=e(asset_url('assets/about-team-v1.webp'))?>" alt="Tim Digital Warga Nusantara berdiskusi bersama pengguna" loading="lazy" decoding="async">
        <div class="benefits-support-copy">
            <h2 id="support-title"><span class="kg-desk">Dikembangkan dengan<br><em>Memahami Kebutuhan Anda</em></span><span class="kg-nd">Dikembangkan<br><em>Sesuai Kebutuhan<span class="kg-dt"> Anda</span></em></span></h2>
            <div class="support-points">
                <div><?=icon('search')?><span>Analisis<span class="kg-rest"><br>Kebutuhan</span></span></div>
                <div><?=icon('layers')?><span>Implementasi<span class="kg-rest"><br>Bertahap</span></span></div>
                <div><?=icon('support')?><span>Dukungan<span class="kg-rest"><br>Lanjutan</span></span></div>
            </div>
        </div>
        <a class="benefits-support-cta" href="<?=e($wa)?>" target="_blank" rel="noopener"><?=icon('chat')?><span>Konsultasi Gratis</span></a>
    </section>
    <a class="benefits-mobile-cta" href="<?=e($wa)?>" target="_blank" rel="noopener">
        <?=icon('chat')?><span>Konsultasi Gratis</span>
    </a>
</div>
