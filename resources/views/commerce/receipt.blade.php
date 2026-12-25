<?php
// Kuitansi / invoice lunas (desain A4). Dibuka dari tautan WhatsApp/email "Lihat & Unduh Kuitansi".
$brand=$settings['brand']??'Digital Warga Nusantara';
$tagline=$settings['tagline']??'Teknologi untuk Masyarakat yang Lebih Baik';
$customer=$snapshot['customer']??[];
$product=$snapshot['product']['name']??'Layanan Digital';
$package=$snapshot['package']??[];
$bulan=['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$tgl=static function($dt) use($bulan): string { $t=strtotime((string)$dt)?:time(); return date('j',$t).' '.$bulan[(int)date('n',$t)].' '.date('Y',$t); };
$tglShort=static function($dt): string { $t=strtotime((string)$dt)?:time(); return date('j',$t).' '.['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'][(int)date('n',$t)].' '.date('Y',$t); };
$prodIcon=[
    'rt-rw'=>'<path d="M4 30 32 8l28 22v26H4Z" fill="#f6e2a8"/><path d="M0 32 32 6l32 26" fill="none" stroke="#d9762f" stroke-width="6" stroke-linejoin="round"/><rect x="14" y="36" width="10" height="9" fill="#3f7f9b"/><rect x="40" y="36" width="10" height="9" fill="#3f7f9b"/><rect x="27" y="42" width="10" height="14" fill="#7a4a24"/>',
    'tpu'=>'<ellipse cx="32" cy="58" rx="30" ry="5" fill="#6cc04a"/><circle cx="10" cy="34" r="10" fill="#3ea53a"/><circle cx="54" cy="32" r="11" fill="#3ea53a"/><path d="M18 56V26a14 14 0 0 1 28 0v30Z" fill="#c9cfd3"/><path d="M22 54V27a10 10 0 0 1 20 0v27Z" fill="#e4e8ea"/><path d="M14 56h36v4H14Z" fill="#9aa3a8"/>',
    'digital-warung'=>'<path d="M8 26h48v30H8Z" fill="#fff3cf"/><path d="M4 12h56l-4 14H8Z" fill="#e07a2a"/><path d="M4 26c0 4 7 4 7 0 0 4 7 4 7 0 0 4 7 4 7 0 0 4 7 4 7 0 0 4 7 4 7 0 0 4 7 4 7 0 0 4 7 4 7 0 0 4 7 4 7 0" fill="#f6b81c"/><rect x="14" y="34" width="14" height="22" fill="#7a4a24"/><rect x="34" y="34" width="16" height="12" fill="#3f7f9b"/>',
    'klinik-hewan'=>'<ellipse cx="32" cy="42" rx="14" ry="12" fill="#14833f"/><circle cx="16" cy="26" r="6" fill="#14833f"/><circle cx="26" cy="16" r="6" fill="#14833f"/><circle cx="38" cy="16" r="6" fill="#14833f"/><circle cx="48" cy="26" r="6" fill="#14833f"/>',
][$snapshot['product']['slug']??'']??'<rect x="10" y="6" width="44" height="52" rx="6" fill="#fff"/><path d="M18 20h28M18 30h28M18 40h18" stroke="#14833f" stroke-width="5" stroke-linecap="round"/>';
$rp=static function($v): string { return 'Rp '.number_format((float)$v,0,',','.'); };
$paidAt=$payment->verified_at??$invoice->paid_at??$invoice->updated_at;
$amount=(float)($payment->verified_amount??$invoice->total);
$org=trim((string)($customer['organization']??''));
$city=trim((string)($customer['city']??''));
$recipient=$org!==''?$org:(string)$invoice->customer_name;
$billing=(string)($package['billing_type']??'monthly');
$period=['monthly'=>['1 Bulan','(sejak aktivasi)'],'annual'=>['12 Bulan','(sejak aktivasi)'],'one_time'=>['Sekali bayar',''],'service_per_case'=>['Per layanan','']][$billing]??['-',''];
$notes=['Pembayaran untuk layanan '.$product.(!empty($package['name'])?' – '.$package['name']:'').'.'];
if(!empty($package['promo_months'])) $notes[]='Tarif promo berlaku selama '.(int)$package['promo_months'].' bulan pertama sejak aktivasi; kuitansi ini mencakup bulan pertama.';
$notes[]='Diverifikasi pada '.$tgl($paidAt).', '.date('H:i',strtotime((string)$paidAt)).' WIB.';
// Kontak footer dari master Admin → Pengaturan (email & WhatsApp); 08xx / 628xx dinormalkan ke 628xx.
$phone=(string)(officer_wa_phone($settings)??'');
$waDisplay=$phone!==''?'0'.preg_replace('/^62(\d{3})(\d{4})(\d+)$/','$1-$2-$3',$phone):'';
$supportEmail=trim((string)($settings['email']??''));
$check='<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="#14833f"/><path d="m7 12.5 3.2 3.2L17 9" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$file='Kuitansi-'.preg_replace('/[^A-Za-z0-9-]/','',(string)$invoice->invoice_no);
?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title><?=e($file)?></title><link rel="icon" href="<?=e(asset_url('assets/favicon.svg'))?>">
<style>
*{box-sizing:border-box}html{-webkit-print-color-adjust:exact;print-color-adjust:exact}
body{margin:0;background:#e9efeb;font-family:"Segoe UI",Roboto,Helvetica,Arial,sans-serif;color:#13261c}
.bar{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;padding:16px}
.bar a,.bar button{display:inline-flex;align-items:center;gap:8px;border:0;border-radius:999px;padding:11px 20px;font:700 15px/1 inherit;font-family:inherit;cursor:pointer;text-decoration:none}
.bar .pri{background:#0d6b34;color:#fff}.bar .sec{background:#fff;color:#0d6b34;border:1.5px solid #0d6b34}
.bar svg{width:18px;height:18px}
.sheet{position:relative;width:210mm;min-height:297mm;margin:0 auto 32px;background:#fff;overflow:hidden;box-shadow:0 12px 40px #0d3b2026;display:flex;flex-direction:column}
.top{position:relative;height:134px;background:linear-gradient(100deg,#064d27 0%,#0c6b33 55%,#19903f 100%);padding:26px 56px;display:flex;align-items:center;gap:18px}
.top::after{content:"";position:absolute;left:-5%;right:-5%;bottom:-80px;height:100px;background:#fff;border-radius:50% 50% 0 0/100% 100% 0 0;box-shadow:0 -10px 0 #f2b01e}
.top::before{content:"";position:absolute;right:-60px;top:-80px;width:360px;height:220px;border-radius:50%;border:16px solid #f2b01e;opacity:.85}
.top img{position:relative;z-index:1;width:92px;height:auto;margin-top:-18px}
.brand{position:relative;z-index:1;margin-top:-18px}.brand b{display:block;font-size:30px;line-height:1.02;color:#fff;letter-spacing:-.5px}.brand b span{color:#ffc928}.brand small{display:block;margin-top:6px;color:#e6f3ea;font-size:13px}
.body{position:relative;padding:4px 48px 0;flex:1}
.head{display:grid;grid-template-columns:1fr 210px;align-items:center;gap:12px}
h1{margin:0;font-size:40px;letter-spacing:-.5px;color:#0b3d22;font-weight:900}
.pill{display:inline-block;margin:8px 0 12px 70px;padding:8px 34px;border-radius:999px;background:linear-gradient(#ffd65a,#f5b519);font-weight:800;font-size:17px;color:#2a1d00;letter-spacing:.3px}
.meta{border-right:1.5px solid #dfe7e2;padding-right:20px;margin-right:10px}
.meta div{display:grid;grid-template-columns:28px 120px 14px 1fr;align-items:center;font-size:17px;padding:3px 0}
.meta svg{width:22px;height:22px;color:#14833f}.meta b{font-weight:600}
.badge-l{display:inline-block;padding:4px 18px;border-radius:999px;background:#d6f2dc;color:#0d6b34;font-weight:800}
.medal{width:185px;height:auto}
.box{display:grid;grid-template-columns:1fr 1px 1fr;gap:20px;align-items:center;margin-top:14px;padding:14px 22px;border-radius:16px;background:#eef7f1;border:1px solid #dcebe1}
.box .sep{align-self:stretch;background:#cfe0d5}
.who{display:flex;align-items:center;gap:16px}.who i{flex:none;width:62px;height:62px;border-radius:50%;background:#d5ecdc;display:grid;place-items:center}.who i svg{width:34px;height:34px;color:#14833f}
.who small,.ct small{display:block;font-weight:700;font-size:14px}.who b{display:block;font-size:24px;line-height:1.15;color:#0b2416;margin:2px 0}.who span{color:#46564d;font-size:15px}
.ct{display:flex;gap:12px}.ct svg{flex:none;width:22px;height:22px;color:#14833f;margin-top:2px}.ct p{margin:4px 0 0;font-size:14.5px;line-height:1.5;color:#33433a;word-break:break-word}
h2{display:flex;align-items:center;gap:12px;margin:16px 0 10px;font-size:23px;color:#0b3d22}h2 svg{width:30px;height:30px;color:#0d6b34}
table{width:100%;border-collapse:separate;border-spacing:0;border:1px solid #d5e2da;border-radius:12px;overflow:hidden;font-size:15px}
th{background:#0d6b34;color:#fff;padding:11px 10px;font-size:15px;font-weight:700}th+th,td+td{border-left:1px solid #d5e2da}th:first-child{border-left:0}
td{padding:10px 12px;vertical-align:middle}td.c{text-align:center}
td b{display:block;font-size:18px}td small{color:#46564d;font-size:14px}
ul{list-style:none;margin:0;padding:0}li{display:flex;gap:8px;align-items:center;padding:2px 0}li svg{flex:none;width:17px;height:17px}
.amt{display:inline-block;padding:6px 10px;border-radius:10px;background:#fff1c2;color:#6b4300;font-weight:800;font-size:17px;white-space:nowrap}
.total{display:grid;grid-template-columns:1fr 1.5px 1fr;align-items:center;margin-top:12px;padding:12px 26px;border-radius:14px;background:linear-gradient(#fff6d3,#ffeaa6);border:1.5px solid #f2c64a}
.total span{text-align:center;font-size:24px;font-weight:800}.total i{align-self:stretch;background:#d6aa37}.total strong{text-align:center;font-size:38px;color:#0b2416}.total strong small{font-size:26px;color:#0d6b34}
.note{display:flex;gap:16px;margin-top:12px;padding:12px 22px;border-radius:14px;background:#eef7f1}.note>svg{flex:none;width:44px;height:44px;color:#0d6b34}.note b{font-size:17px}.note li{font-size:15.5px;align-items:flex-start}.note li svg{margin-top:3px}
.thanks{position:relative;margin:16px 0 0;padding:16px 300px 16px 48px;min-height:118px;background:linear-gradient(100deg,#064d27,#0c6b33 60%,#1a8f3e);border-radius:28px 28px 0 0;display:flex;align-items:center;gap:24px;color:#fff;overflow:hidden}
.thanks .hs{flex:none;width:86px;height:86px;border-radius:50%;background:radial-gradient(#ffd451,#f0a90f);border:5px solid #11843d;box-shadow:0 0 0 3px #ffc928;display:grid;place-items:center}.thanks .hs svg{width:52px;height:52px}
.thanks div{border-left:2px solid #ffffff55;padding-left:24px}.thanks b{display:block;font-size:34px;font-weight:900}.thanks p{margin:4px 0 0;font-size:17px;line-height:1.35;color:#eaf6ee}
.thanks .town{position:absolute;right:24px;bottom:0;width:250px;height:auto;opacity:.95}
.foot{display:flex;justify-content:center;gap:34px;flex-wrap:wrap;padding:12px 30px 24px;font-size:15px;background:#fff;position:relative}
.foot span{display:inline-flex;align-items:center;gap:8px}.foot a{color:inherit;text-decoration:none}.foot svg{width:22px;height:22px;color:#0d6b34}
.foot::after{content:"";position:absolute;left:-5%;right:-5%;bottom:-64px;height:80px;border-radius:50% 50% 0 0/100% 100% 0 0;background:#0c6b33;box-shadow:0 -8px 0 #f2b01e}
.tile,.ds,.pr-ic,.pr-l{display:none}
.who .sub+.sub::before{content:" · "}.ctl{margin-top:4px}.ctl li{gap:7px;font-size:14.5px;color:#33433a;padding:1px 0;word-break:break-word}.ctl li svg{width:15px;height:15px;color:#14833f}
@media screen and (max-width:820px){
 body{background:#fff}.sheet{width:100%;min-height:0;box-shadow:none}
 .bar{gap:8px;padding:10px 12px;flex-wrap:nowrap}.bar a,.bar button{padding:9px 13px;font-size:13px;white-space:nowrap}.bar svg{width:15px;height:15px}
 .top{height:auto;padding:12px 18px 30px;gap:10px}.top::before{right:-120px;top:-120px;width:260px;height:180px;border-width:12px}
 .top::after{height:36px;bottom:-20px;box-shadow:0 -5px 0 #f2b01e}
 .top img{width:50px;margin:0}.brand{margin:0}.brand b{font-size:19px}.brand small{font-size:10.5px;margin-top:3px}
 .body{padding:12px 14px 0}
 .head{grid-template-columns:1fr 104px;gap:6px;align-items:center}.head>div{display:contents}
 h1{grid-column:1;font-size:27px;line-height:1.05}.pill{grid-column:1;justify-self:start;margin:6px 0 0;padding:6px 14px;font-size:12px}
 .medal{display:block;grid-column:2;grid-row:1/3;width:104px}
 .meta{grid-column:1/-1;display:grid;grid-template-columns:1.75fr 1.15fr 1fr;margin:10px 0 0;padding:8px 2px;border:1px solid #dfe7e2;border-radius:12px;box-shadow:0 2px 8px #0d3b200d}
 .meta div{grid-template-columns:18px 1fr;grid-template-rows:auto auto;column-gap:5px;padding:0 6px;font-size:10.5px;align-items:center}
 .meta div+div{border-left:1px solid #dfe7e2}.meta svg{grid-row:1/3;width:18px;height:18px}.meta .co{display:none}
 .meta b{font-weight:500;color:#46564d}.meta .mv{font-weight:700;font-size:10.6px;white-space:nowrap;letter-spacing:-.2px;line-height:1.3}.dl{display:none}.ds{display:inline}
 .badge-l{padding:2px 8px;font-size:11px;white-space:nowrap}
 .box{grid-template-columns:1.15fr 1px 1fr;gap:10px;margin-top:10px;padding:10px 12px;border-radius:12px;background:#fff;box-shadow:0 2px 8px #0d3b200d}
 .who{gap:9px}.who i{width:42px;height:42px}.who i svg{width:22px;height:22px}
 .who small,.ct small{font-size:11px}.who b{font-size:16px}.who .sub{font-size:11px;display:block;line-height:1.35}.who .sub::before{content:none!important}.kp{display:none}.who small,.ct small{font-size:12px}
 .ct{gap:0}.ct>svg{display:none}.ctl li{font-size:11px;gap:5px;overflow-wrap:anywhere;word-break:normal}.ctl li svg{width:13px;height:13px}
 h2.dl-h{display:inline-flex;margin:12px 0 0;padding:6px 34px 6px 14px;font-size:15px;color:#fff;background:linear-gradient(90deg,#0b5e2d,#16883f);clip-path:polygon(0 0,86% 0,100% 100%,0 100%);border-radius:10px 0 0 0}h2.dl-h svg{width:20px;height:20px;color:#fff}
 .tbl{overflow:visible}table{display:block;min-width:0;border:1px solid #dfe7e2;border-radius:0 12px 12px 12px;font-size:12px;box-shadow:0 2px 8px #0d3b200d}thead{display:none}tbody{display:block}
 tr{display:grid;grid-template-columns:78px 1fr 96px;column-gap:10px;padding:10px;background:#f6fbf8}
 td{display:block;padding:0;border:0!important;text-align:left!important}
 td.no{grid-column:1;grid-row:1/3;align-self:center}td.no b{display:none}
 .tile{display:block;width:78px;height:78px;border-radius:12px;background:linear-gradient(#e8f6ec,#cdeccf);box-shadow:0 2px 6px #0d3b201a;padding:8px}.tile svg{width:100%;height:100%}
 td:nth-child(2){grid-column:2;grid-row:1}td:nth-child(2) b{font-size:18px;color:#0b3d22}
 .pk{display:inline-block;margin:2px 0 4px;padding:1px 9px;border-radius:999px;background:#d6efdd;color:#0d4f28!important;font-weight:600;font-size:11px!important}
 td:nth-child(3){grid-column:2;grid-row:2}td:nth-child(3) li{font-size:11.5px;gap:5px;padding:1px 0}td:nth-child(3) li svg{width:14px;height:14px}
 td.pr{grid-column:3;grid-row:1/3;align-self:center;border-left:1px solid #d5e2da!important;padding-left:9px;font-size:17px;font-weight:800;color:#0b2416}
 .pr-ic{display:block;width:18px;height:18px;color:#14833f}.pr-l{display:block;font-size:10.5px;font-weight:700;color:#33433a;margin:2px 0}td.pr small{font-weight:400;font-size:10.5px}
 td.tt{display:none}
 .total{grid-template-columns:auto 1.5px 1fr;gap:12px;margin-top:10px;padding:7px 7px 7px 16px;border-radius:12px;background:linear-gradient(90deg,#0a4f27,#0f6e35);border:0}
 .total span{font-size:16px;color:#fff;text-align:left}.total i{background:#f2b01e;height:24px;align-self:center}
 .total strong{font-size:23px;padding:5px 10px;border-radius:999px;background:linear-gradient(#ffe066,#f5b519);color:#0b2416}.total strong small{font-size:23px;color:#0b2416}
 .note{gap:10px;margin-top:10px;padding:9px 12px;border-radius:12px}.note>svg{width:30px;height:30px}.note b{font-size:14px}.note li{font-size:11.5px;gap:6px}.note li svg{width:14px;height:14px;margin-top:1px}
 .thanks{margin:12px 10px 0;padding:12px 116px 12px 12px;min-height:0;gap:10px;border-radius:16px}
 .thanks .hs{width:52px;height:52px;border-width:3px;box-shadow:0 0 0 2px #ffc928}.thanks .hs svg{width:30px;height:30px}
 .thanks div{border-left:2px solid #ffc92888;padding-left:10px}.thanks b{font-size:19px}.thanks p{font-size:11px;margin-top:2px}
 .thanks .town{display:block;width:110px;right:6px}
 .foot{flex-wrap:nowrap;justify-content:space-between;gap:6px;padding:9px 10px 20px;font-size:9.8px}.foot span{gap:3px;white-space:nowrap}.foot>*+*{border-left:1px solid #dfe7e2;padding-left:6px}.foot svg{width:13px;height:13px}
 .foot::after{bottom:-70px}
}@page{size:A4;margin:0}
@media print{body{background:#fff}.bar{display:none}.sheet{margin:0;box-shadow:none;width:210mm;height:297mm;min-height:0}}
</style></head>
<body>
<div class="bar">
    <button type="button" class="pri" data-print><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m-5-5 5 5 5-5M4 20h16"/></svg>Unduh PDF</button>
    <button type="button" class="sec" data-print><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6M6 17H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7" rx="1"/></svg>Cetak</button>
    <a class="sec" href="<?=e(app_url('invoice/'.$token))?>">Lihat Detail Invoice</a>
</div>

<main class="sheet">
    <header class="top">
        <img src="<?=e(asset_url('assets/dwn-emblem.png'))?>" alt="">
        <div class="brand"><b>Digital Warga<br><span>Nusantara</span></b><small><?=e($tagline)?></small></div>
    </header>

    <div class="body">
        <section class="head">
            <div>
                <h1>INVOICE PEMBAYARAN</h1>
                <span class="pill">BUKTI PEMBAYARAN RESMI</span>
                <div class="meta">
                    <div><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M6 2h8l5 5v15H6Z"/><path d="M14 2v5h5M9 12h7M9 16h7"/></svg><b>No. Invoice</b><span class="co">:</span><span class="mv"><?=e($invoice->invoice_no)?></span></div>
                    <div><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg><b>Tanggal</b><span class="co">:</span><span class="mv"><span class="dl"><?=e($tgl($paidAt))?></span><span class="ds"><?=e($tglShort($paidAt))?></span></span></div>
                    <div><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9.5"/><path d="m7.5 12.5 3 3 6-6.5"/></svg><b>Status</b><span class="co">:</span><span class="mv"><span class="badge-l">LUNAS</span></span></div>
                </div>
            </div>
            <svg class="medal" viewBox="0 0 220 230" aria-label="Lunas">
                <defs><radialGradient id="g1" cx="40%" cy="35%"><stop offset="0" stop-color="#ffe680"/><stop offset=".6" stop-color="#f6b81c"/><stop offset="1" stop-color="#d98a06"/></radialGradient></defs>
                <path d="M30 70c-14 18-12 46 2 62M190 70c14 18 12 46-2 62" fill="none" stroke="#f2b01e" stroke-width="5" stroke-linecap="round"/>
                <path d="M72 150 52 220l28-14 18 22 14-62ZM148 150l20 70-28-14-18 22-14-62Z" fill="#127a39"/>
                <g transform="translate(110 92)"><?php for($i=0;$i<24;$i++): ?><circle r="12" cx="<?=round(70*cos($i*M_PI/12),1)?>" cy="<?=round(70*sin($i*M_PI/12),1)?>" fill="#f2b01e"/><?php endfor; ?><circle r="72" fill="url(#g1)"/><circle r="56" fill="none" stroke="#fff3b8" stroke-width="3" opacity=".8"/></g>
                <path d="m82 78 20 20 38-40" fill="none" stroke="#fff" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M18 112h184l-14 22 14 22H18l14-22Z" fill="#0f7436"/><path d="M34 118h152v32H34Z" fill="#139242"/>
                <text x="110" y="145" text-anchor="middle" font-family="Segoe UI,Arial" font-weight="900" font-size="34" fill="#fff">LUNAS</text>
            </svg>
        </section>

        <section class="box">
            <div class="who"><i><svg viewBox="0 0 24 24"><circle cx="12" cy="7.5" r="4.5" fill="currentColor"/><path d="M3 21.5a9 9 0 0 1 18 0Z" fill="currentColor"/></svg></i>
                <div><small>Kepada Yth.</small><b><?=e($recipient)?></b><?php foreach(array_filter([$org!==''?(string)$invoice->customer_name:'',$city]) as $sub): ?><span class="sub"><?=e($sub)?></span><?php endforeach; ?></div></div>
            <span class="sep"></span>
            <div class="ct"><svg viewBox="0 0 24 24"><path d="M12 2a8 8 0 0 1 8 8c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 8-8Z" fill="currentColor"/><circle cx="12" cy="10" r="3" fill="#fff"/></svg>
                <div><small>Kontak<span class="kp"> Pelanggan :</span></small><ul class="ctl">
                    <?php if($city!==''): ?><li><svg viewBox="0 0 24 24"><path d="M12 2a8 8 0 0 1 8 8c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 8-8Z" fill="currentColor"/><circle cx="12" cy="10" r="3" fill="#fff"/></svg><?=e($city)?></li><?php endif; ?>
                    <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6 8.5 7 8.5-7"/></svg><?=e((string)$invoice->email)?></li>
                    <?php if(!empty($invoice->wa_number)): ?><li><svg viewBox="0 0 32 32"><path d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3Zm0 23.6a10.6 10.6 0 0 1-5.4-1.5l-.4-.2-3.9 1 1-3.8-.2-.4A10.6 10.6 0 1 1 16 26.6Zm5.8-7.9c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7 0a8.7 8.7 0 0 1-4.3-3.8c-.3-.6.3-.5.9-1.7.1-.2 0-.4 0-.5l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.6 3.6 0 0 0-1.1 2.7 6.3 6.3 0 0 0 1.3 3.3 14.4 14.4 0 0 0 5.5 4.9c2 .9 2.9 1 3.9.8a3.4 3.4 0 0 0 2.2-1.6 2.8 2.8 0 0 0 .2-1.6c-.1-.2-.3-.3-.6-.4Z" fill="currentColor"/></svg><?=e((string)$invoice->wa_number)?></li><?php endif; ?>
                </ul></div></div>
        </section>

        <h2 class="dl-h"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="m12 3 9 4.5-9 4.5-9-4.5Z"/><path d="m3 12 9 4.5 9-4.5M3 16.5 12 21l9-4.5"/></svg>Detail Layanan</h2>
        <div class="tbl"><table>
            <thead><tr><th style="width:48px">No</th><th>Layanan / Paket</th><th>Deskripsi</th><th>Periode Layanan</th><th>Total</th></tr></thead>
            <tbody><tr>
                <td class="c no"><b>1</b><span class="tile"><svg viewBox="0 0 64 64" aria-hidden="true"><?=$prodIcon?></svg></span></td>
                <td data-label="Layanan / Paket"><div><b><?=e($product)?></b><small class="pk"><?=e($package['name']??'-')?></small></div></td>
                <td data-label="Deskripsi"><ul><li><?=$check?>Aplikasi <?=e($product)?></li><li><?=$check?>Hosting &amp; Maintenance</li><li><?=$check?>Dukungan Teknis</li></ul></td>
                <td class="c pr" data-label="Periode Layanan"><div><svg class="pr-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg><span class="pr-l">Periode Layanan</span><?=e($period[0])?><?php if($period[1]!==''): ?><br><small><?=e($period[1])?></small><?php endif; ?></div></td>
                <td class="c tt" data-label="Total"><span class="amt"><?=e($rp($amount))?></span></td>
            </tr></tbody>
        </table></div>

        <section class="total"><span>Total Pembayaran</span><i></i><strong><small>Rp</small> <?=e(number_format($amount,0,',','.'))?></strong></section>

        <section class="note"><svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"><path d="M10 4h18l10 10v20"/><path d="M10 4v38h18"/><path d="M28 4v10h10M16 22h14M16 29h10"/><circle cx="36" cy="38" r="8" fill="#14833f" stroke="#fff" stroke-width="2.5"/><path d="m32.5 38 2.5 2.5 4.5-5" stroke="#fff" stroke-width="2.6" stroke-linecap="round"/></svg>
            <div><b>Keterangan:</b><ul><?php foreach($notes as $n): ?><li><?=$check?><span><?=e($n)?></span></li><?php endforeach; ?></ul></div></section>
    </div>

    <section class="thanks">
        <span class="hs"><svg viewBox="0 0 64 64" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 28l10-10 10 4 8-4 6 2 8-4 14 12"/><path d="M14 18l-8 18 6 4M50 22l8 16-8 6"/><path d="M24 22l-8 10c-1.5 2 1 4.5 3 3l8-6 14 12c2 1.5 4-1 2.5-2.5"/><path d="M41.5 38.5c1.5 1.5-.5 4-2.5 2.5l-5-4M37 42c1.5 1.5-.5 4-2.5 2.5L30 41M32.5 45.5c1.2 1.5-.6 3.6-2.4 2.4L26 45"/></svg></span>
        <div><b>Terima Kasih</b><p>Pembayaran telah kami terima.<br>Tim kami akan segera memproses aktivasi layanan Anda.</p></div>
        <?php if(($snapshot['product']['slug']??'')==='tpu'): ?>
        <svg class="town" viewBox="0 0 260 120" aria-hidden="true">
            <ellipse cx="130" cy="118" rx="140" ry="14" fill="#5fbf4a"/><path d="M112 120 124 84h12l12 36Z" fill="#eadfb8"/>
            <circle cx="28" cy="58" r="26" fill="#3ea53a"/><circle cx="46" cy="40" r="20" fill="#56b847"/><rect x="30" y="74" width="6" height="40" fill="#6b4a2b"/>
            <circle cx="232" cy="56" r="26" fill="#3ea53a"/><circle cx="214" cy="40" r="20" fill="#56b847"/><rect x="226" y="72" width="6" height="42" fill="#6b4a2b"/>
            <path d="M70 112V92h22v20M168 112V92h22v20" fill="#efe6c8"/><path d="M70 96h22M168 96h22" stroke="#cbbd8f" stroke-width="3"/>
            <path d="M92 112V58h14v54M154 112V58h14v54" fill="#f6efd6"/><path d="M88 58h22v-8H88ZM150 58h22v-8h-22Z" fill="#d9c98f"/>
            <path d="M106 66a24 24 0 0 1 48 0v8h-48Z" fill="#f6efd6"/><path d="M110 74a20 20 0 0 1 40 0v38h-40Z" fill="#2f4a3a"/>
            <path d="M114 112V76M122 112V72M130 112V70M138 112V72M146 112V76" stroke="#5a7a66" stroke-width="2"/>
            <path d="M100 50h60l-30-14Z" fill="#d9c98f"/><rect x="122" y="40" width="16" height="7" rx="1" fill="#14833f"/>
        </svg>
        <?php else: ?>
        <svg class="town" viewBox="0 0 260 120" aria-hidden="true">
            <ellipse cx="130" cy="118" rx="140" ry="14" fill="#5fbf4a"/>
            <circle cx="22" cy="74" r="20" fill="#3ea53a"/><rect x="20" y="86" width="4" height="26" fill="#6b4a2b"/>
            <circle cx="240" cy="70" r="22" fill="#3ea53a"/><rect x="238" y="84" width="4" height="28" fill="#6b4a2b"/>
            <path d="M40 72 72 46l32 26v40H40Z" fill="#f6e2a8"/><path d="M34 74 72 40l38 34" fill="none" stroke="#c9692c" stroke-width="9" stroke-linejoin="round"/><rect x="50" y="80" width="14" height="12" fill="#3f7f9b"/><rect x="78" y="80" width="14" height="12" fill="#3f7f9b"/><rect x="65" y="94" width="13" height="18" fill="#7a4a24"/>
            <path d="M104 112V52h56v60Z" fill="#fff3cf"/><path d="M98 54 132 26l34 28" fill="#2f5e7a"/><rect x="112" y="62" width="14" height="12" fill="#3f7f9b"/><rect x="138" y="62" width="14" height="12" fill="#3f7f9b"/><rect x="112" y="82" width="14" height="12" fill="#3f7f9b"/><rect x="138" y="82" width="14" height="12" fill="#3f7f9b"/><rect x="125" y="96" width="14" height="16" fill="#1f4a2e"/>
            <path d="M160 74 190 50l30 24v38h-60Z" fill="#f9d77e"/><path d="M154 76 190 44l36 32" fill="none" stroke="#e07a2a" stroke-width="9" stroke-linejoin="round"/><rect x="170" y="82" width="13" height="12" fill="#3f7f9b"/><rect x="197" y="82" width="13" height="12" fill="#3f7f9b"/><rect x="184" y="96" width="12" height="16" fill="#7a4a24"/>
        </svg>
        <?php endif; ?>
    </section>

    <footer class="foot">
        <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18"/></svg>www.warganusa.com</span>
        <?php if($supportEmail!==''): ?><a href="mailto:<?=e($supportEmail)?>"><span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6 8.5 7 8.5-7"/></svg><?=e($supportEmail)?></span></a><?php endif; ?>
        <?php if($waDisplay!==''): ?><a href="https://wa.me/<?=e($phone)?>" target="_blank" rel="noopener"><span><svg viewBox="0 0 32 32"><path d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3Zm0 23.6a10.6 10.6 0 0 1-5.4-1.5l-.4-.2-3.9 1 1-3.8-.2-.4A10.6 10.6 0 1 1 16 26.6Zm5.8-7.9c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7 0a8.7 8.7 0 0 1-4.3-3.8c-.3-.6.3-.5.9-1.7.1-.2 0-.4 0-.5l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.6 3.6 0 0 0-1.1 2.7 6.3 6.3 0 0 0 1.3 3.3 14.4 14.4 0 0 0 5.5 4.9c2 .9 2.9 1 3.9.8a3.4 3.4 0 0 0 2.2-1.6 2.8 2.8 0 0 0 .2-1.6c-.1-.2-.3-.3-.6-.4Z" fill="currentColor"/></svg><?=e($waDisplay)?></span></a><?php endif; ?>
    </footer>
</main>
<script>
document.querySelectorAll('[data-print]').forEach(function(b){b.addEventListener('click',function(){window.print();});});
<?php if($autoPrint): ?>window.addEventListener('load',function(){setTimeout(function(){window.print();},400);});<?php endif; ?>
</script>
</body></html>
