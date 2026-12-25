<style id="cms-theme">
:root{<?php foreach($appearance['colors'] as $key=>$color): ?>--<?=e($key)?>:<?=e($color)?>;<?php endforeach; ?>}
.premium{background:var(--cream)}
.premium .premium-hero{background:var(--cream)}
.premium .btn:not(.btn-outline):not(.btn-gold){background:linear-gradient(115deg,var(--green),var(--deep));color:white}
.premium .btn-outline{border-color:var(--green);color:var(--deep)}
.premium .btn-gold{background:var(--gold);border-color:var(--gold)}
.premium .nav-link.active,.premium .floating-wa,.premium .check-list .icon{background:var(--green)}
.premium .hero-copy h1 em{background:none;color:var(--gold)}
.premium .product-heading h3,.premium .demo-copy h3{color:var(--gold)}
.premium .closing{background:var(--deep)}
.premium .closing-wave path:first-child{fill:var(--gold)}
.premium .closing-wave path:last-child{fill:var(--deep)}
.premium .closing-copy h2 em{color:var(--gold)}
.premium .hero-light{background:linear-gradient(90deg,var(--cream) 0,color-mix(in srgb,var(--cream) 96%,transparent) 27%,color-mix(in srgb,var(--cream) 47%,transparent) 40%,transparent 56%)}
.premium .art-custom>img{object-fit:var(--image-fit,cover);object-position:var(--image-x,50%) var(--image-y,50%)}
<?php if(!$appearance['leaves']): ?>.premium .botanical{display:none}<?php endif; ?>

</style>
