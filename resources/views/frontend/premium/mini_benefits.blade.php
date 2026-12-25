<?php
$mini=[['shield','Mudah Digunakan','Tampilan sederhana dan ramah pengguna.'],['phone','Responsif Mobile','Akses melalui HP, tablet, atau laptop.'],['users','Pengelolaan Akses','Hak akses sesuai peran pengguna.'],['settings','Bisa Disesuaikan','Sesuai kebutuhan setiap lingkungan.'],['support','Dukungan Layanan','Implementasi dan pendampingan teknis.'],['leaf','Program CSR','Kontribusi bagi yang membutuhkan.']];
?>
<?php if($withHeading): ?><div class="strip-heading"><span class="eyebrow">KENAPA MEMILIH</span><h2>Digital Warga <em>Nusantara?</em></h2><p>Solusi praktis untuk kebutuhan digital lingkungan warga.</p></div><?php endif; ?>
<div class="mini-benefit-grid">
<?php foreach($mini as $index=>[$icon,$title,$description]): ?><article class="mini-benefit"><span class="icon-bubble tone-<?=$index?>"><?=icon($icon)?></span><div><h3><?=e($title)?></h3><p><?=e($description)?></p></div></article><?php endforeach; ?>
</div>
