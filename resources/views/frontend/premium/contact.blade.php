<?php
$invalid=static function(string $field,string $extra=''){ return field_error($field)!==NULL?' aria-invalid="true"'.$extra:''; };
$error=static function(string $field,string $extra=''){ $message=field_error($field); return $message!==NULL?'<small class="field-error"'.$extra.'>'.e($message).'</small>':''; };
$requested=function(string $key){ $value=old($key,request()->query($key)); return is_string($value)?$value:''; };
$success=session('success');
$mapQuery=trim((string)($settings['location']??'')) ?: 'Indonesia';
$mapUrl=trim((string)($settings['map_url']??'')) ?: 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($mapQuery);
$heroTitle=trim((string)$page->title) ?: 'Mari Terhubung';
$titleWords=preg_split('/\s+/', $heroTitle) ?: [$heroTitle];
$titleAccent=array_pop($titleWords);
$titleMain=implode(' ', $titleWords);
$heroImage=$page->image ? asset_url('storage/'.$page->image) : versioned_asset('assets/contact/contact-hero-v2.jpg');
$phonePic=trim($phoneLabel.' '.(!empty($settings['pic'])?'('.$settings['pic'].')':''));
$art=static function(string $name): string { return versioned_asset('assets/contact/'.$name); };
// FAQ dari tabel website_faqs (Admin > FAQ Website); kosong = section disembunyikan.
$faqs=$faqs??[];
?>
<section class="contact-hero contact-hero-v2">
    <img class="contact-hero-image" src="<?=e($heroImage)?>" alt="" fetchpriority="high" decoding="async">
    <div class="wrap contact-hero-inner">
        <div class="contact-hero-copy">
            <span class="contact-kicker">Kontak Kami</span>
            <h1 class="contact-desktop-title"><?php if($titleMain!==''): ?><?=e($titleMain)?> <?php endif; ?><em><?=e($titleAccent)?></em></h1>
            <h1 class="contact-mobile-title">Mari<br><em>Diskusi!</em></h1>
            <p class="contact-mobile-subtitle">Solusi digital sesuai<br>kebutuhan Anda.</p>
        </div>
    </div>
</section>

<div class="contact-page wrap">
    <?php if($success): ?><div class="alert success" role="status" tabindex="-1" id="form-result"><?=icon('check')?><span><?=e($success)?></span></div><?php endif; ?>
    <?php if(form_errors()): ?><div class="alert error" role="alert" tabindex="-1" id="form-result"><b>Mohon periksa kembali isian Anda.</b><ul><?php foreach(form_error_list() as $message): ?><li><?=e($message)?></li><?php endforeach; ?></ul></div><?php endif; ?>

    <section class="contact-cards" aria-label="Informasi kontak">
        <a href="<?=e($wa)?>" target="_blank" rel="noopener" class="contact-card">
            <img class="contact-card-art" src="<?=$art('ic-wa.png')?>" alt="" aria-hidden="true"><span class="contact-card-line"></span>
            <span><small>WhatsApp</small><strong><?=e($phonePic)?></strong></span>
        </a>
        <a href="mailto:<?=e($settings['email'])?>" class="contact-card">
            <img class="contact-card-art" src="<?=$art('ic-mail.png')?>" alt="" aria-hidden="true"><span class="contact-card-line"></span>
            <span><small>Email</small><strong><?=e($settings['email'])?></strong></span>
        </a>
        <div class="contact-card">
            <img class="contact-card-art" src="<?=$art('ic-pin.png')?>" alt="" aria-hidden="true"><span class="contact-card-line"></span>
            <span><small>Lokasi</small><strong><?=e($mapQuery)?></strong></span>
        </div>
    </section>

    <nav class="contact-mobile-nav" aria-label="Bagian halaman kontak">
        <a href="#contact-form-panel"><?=icon('send')?><span>Kirim Pesan</span></a>
        <a href="#contact-map-panel"><?=icon('pin')?><span>Kantor &amp; FAQ</span></a>
    </nav>

    <div class="contact-layout">
        <section class="contact-panel contact-form-panel" id="contact-form-panel">
            <div class="contact-section-title"><img src="<?=$art('ic-form.png')?>" alt="" aria-hidden="true"><div><h2>Ceritakan Kebutuhan Anda</h2><p>Isi formulir, kami akan menghubungi Anda.</p></div><i></i></div>
            <form action="<?=e(page_url('kontak'))?>" method="post" class="contact-form"><?=csrf_field()?>
                <div class="form-grid">
                    <label>Nama Lengkap <b>*</b><span class="field"><?=icon('users')?><input name="name" autocomplete="name" value="<?=e(old('name'))?>" required maxlength="100" placeholder="Contoh: Bapak Ahmad"<?=$invalid('name',' aria-describedby="error-name"')?>></span><?=$error('name',' id="error-name"')?></label>
                    <label>Nomor WhatsApp <b>*</b><span class="field"><?=icon('chat')?><input name="phone" type="tel" autocomplete="tel" value="<?=e(old('phone'))?>" required maxlength="25" placeholder="Contoh: 08xxxxxxxxxx"<?=$invalid('phone')?>></span><?=$error('phone')?></label>
                    <label>Instansi / Lingkungan <b>*</b><span class="field"><?=icon('home')?><input name="organization" autocomplete="organization" value="<?=e(old('organization'))?>" required maxlength="150" placeholder="Contoh: RT 009 / RW 008"<?=$invalid('organization')?>></span><?=$error('organization')?></label>
                    <label>Email <small>(opsional)</small><span class="field"><?=icon('mail')?><input name="email" type="email" autocomplete="email" value="<?=e(old('email'))?>" maxlength="150" placeholder="Contoh: nama@email.com"<?=$invalid('email')?>></span><?=$error('email')?></label>
                    <label>Produk yang Diminati <b>*</b><span class="field"><?=icon('layers')?><select name="product" required<?=$invalid('product')?>><option value="">Pilih produk</option><?php foreach(product_options($products) as $option): ?><option<?=$requested('product')===$option?' selected':''?>><?=e($option)?></option><?php endforeach; ?></select></span><?=$error('product')?></label>
                    <label>Paket Layanan <b>*</b><span class="field"><?=icon('layers')?><select name="package" required<?=$invalid('package')?>><option value="">Pilih paket layanan</option><?php foreach(package_options($promos) as $option): ?><option<?=$requested('package')===$option?' selected':''?>><?=e($option)?></option><?php endforeach; ?></select></span><?=$error('package')?></label>
                </div>
                <label class="message-label">Pesan / Kebutuhan <b>*</b><span class="field field-area"><?=icon('chat')?><textarea name="message" rows="3" required minlength="10" maxlength="500" data-counter="message-count" placeholder="Ceritakan kebutuhan digital Anda secara singkat..."<?=$invalid('message')?>><?=e(old('message'))?></textarea></span><small class="message-count" id="message-count" aria-live="polite">0/500</small><?=$error('message')?></label>
                <div class="honey" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
                <label class="checkbox"><input type="checkbox" name="consent" value="1" required<?=old('consent')?' checked':''?>><span>Saya setuju data saya digunakan untuk menindaklanjuti permintaan ini.</span></label>
                <button class="btn contact-submit" type="submit"><?=icon('send')?>Kirim Pesan<?=icon('arrow')?></button>
            </form>
        </section>

        <section class="contact-panel contact-map-panel" id="contact-map-panel">
            <div class="contact-section-title"><img src="<?=$art('ic-pin-small.png')?>" alt="" aria-hidden="true"><div><h2>Jangkauan &amp; Konsultasi</h2></div><i></i><button type="button" class="cm-toggle" aria-expanded="false" aria-label="Buka Jangkauan &amp; Konsultasi" data-cm-toggle><?=icon('chevron')?></button></div>
            <a class="contact-map-art" href="<?=e($mapUrl)?>" target="_blank" rel="noopener" title="Buka <?=e($mapQuery)?> di Google Maps"><img src="<?=$art('contact-map.jpg')?>" width="382" height="248" alt="Ilustrasi peta jangkauan layanan di <?=e($mapQuery)?>" loading="lazy"></a>
            <div class="contact-mobile-location"><strong><?=e($mapQuery)?></strong><span>Alamat &amp; petunjuk arah</span></div>
            <ul class="contact-reach">
                <li><?=icon('laptop')?>Konsultasi online untuk seluruh Indonesia</li>
                <li><?=icon('clock')?><?=e($settings['service_hours']??'Sesuai kesepakatan')?></li>
            </ul>
            <a class="contact-directions" href="<?=e($mapUrl)?>" target="_blank" rel="noopener"><?=icon('pin')?>Lihat Petunjuk Arah<?=icon('arrow')?></a>
        </section>
    </div>

    <?php if($faqs): ?>
    <section class="contact-faq" id="faq" aria-labelledby="faq-heading" data-faq>
        <div class="contact-faq-title"><img src="<?=$art('ic-faq.png')?>" alt="" aria-hidden="true"><h2 id="faq-heading">Pertanyaan yang Sering Diajukan</h2><i></i><button type="button" class="cm-toggle" aria-expanded="false" aria-label="Buka Pertanyaan yang Sering Diajukan" data-cm-toggle><?=icon('chevron')?></button></div>
        <div class="contact-faq-list">
            <?php foreach($faqs as $faq): $panel='faq-panel-'.(int)$faq->id; ?>
            <div class="contact-faq-item">
                <h3 class="contact-faq-h"><button type="button" class="contact-faq-trigger" id="<?=$panel?>-btn" aria-expanded="false" aria-controls="<?=$panel?>"><span class="contact-faq-icon"><?=icon(\App\Http\Controllers\FaqController::icon_name($faq->icon))?></span><span class="contact-faq-q"><?=e($faq->question)?></span><?=icon('chevron')?></button></h3>
                <div class="contact-faq-panel" id="<?=$panel?>" role="region" aria-labelledby="<?=$panel?>-btn" hidden><p><?=nl2br(e($faq->answer))?></p></div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="contact-ready">
        <img class="contact-ready-art" src="<?=$art('cta-megaphone.png')?>" width="146" height="98" alt="" aria-hidden="true" loading="lazy">
        <?php if($faqs): ?>
        <div class="contact-ready-copy"><h2>Masih Ada Pertanyaan?</h2><p>Tim kami siap membantu memilih solusi digital yang tepat.</p></div>
        <a class="contact-ready-btn" href="<?=e($wa)?>" target="_blank" rel="noopener"><?=icon('chat')?>Konsultasi Gratis<?=icon('arrow')?></a>
        <?php else: ?>
        <div class="contact-ready-copy"><h2>Siap Memulai?</h2><p>Diskusikan kebutuhan Anda bersama kami.</p></div>
        <a class="contact-ready-btn" href="<?=e($wa)?>" target="_blank" rel="noopener"><?=icon('chat')?>Chat via WhatsApp<?=icon('arrow')?></a>
        <?php endif; ?>
    </section>
</div>
<script>/* HP: Jangkauan & FAQ dibuka-tutup lewat judulnya (desktop selalu terbuka). */
document.querySelectorAll('[data-cm-toggle]').forEach(function(btn){btn.addEventListener('click',function(){var box=btn.closest('section');var open=box.classList.toggle('is-open');btn.setAttribute('aria-expanded',open?'true':'false');});});
</script>
