<?php
$metrics=[
    ['Total Invoice',array_sum($invoiceCounts),'file','total'],
    ['Lunas',$invoiceCounts['paid']??0,'check','paid'],
    ['Menunggu bayar',($invoiceCounts['issued']??0)+($invoiceCounts['overdue']??0),'clock','waiting'],
];
$paymentStates=[
    'paid'=>['Lunas','check','paid'],
    'pending'=>['Perlu verifikasi','clipboard','waiting'],
    'issued'=>['Menunggu bayar','clock','waiting'],
    'overdue'=>['Lewat jatuh tempo','clock','muted'],
    'void'=>['Dibatalkan','x','muted'],
];
$orderStates=[
    'created'=>['Dibuat','muted'],
    'awaiting_payment'=>['Menunggu pembayaran','waiting'],
    'payment_received'=>['Pembayaran diterima','received'],
    'in_progress'=>['Sedang diproses','received'],
    'completed'=>['Selesai','received'],
    'cancelled'=>['Dibatalkan','muted'],
];
?>
<section class="content-hero order-hero">
    <div class="content-hero-text">
        <span class="content-hero-icon"><?=icon('clipboard')?></span>
        <div>
            <span class="content-hero-eyebrow">Checkout &amp; Rekonsiliasi</span>
            <h1>Pesanan &amp; Pembayaran</h1>
            <p>Verifikasi pembayaran dengan mencocokkan bukti transfer dan mutasi rekening.</p>
        </div>
    </div>
</section>

<section class="order-metrics" aria-label="Ringkasan semua invoice">
    <?php foreach($metrics as [$label,$count,$symbol,$tone]): ?>
    <div class="order-metric order-metric-<?=$tone?>">
        <span class="order-metric-icon"><?=icon($symbol)?></span>
        <div><span><?=e($label)?></span><strong><?=number_format($count,0,',','.')?> Invoice</strong></div>
    </div>
    <?php endforeach; ?>
</section>

<form class="panel inquiry-filter order-panel order-filter" method="get" action="<?=e(app_url('admin/orders'))?>">
    <label>Cari invoice / pelanggan
        <span class="field-icon"><?=icon('search')?><input type="search" name="q" value="<?=e($q)?>" placeholder="Invoice, order, nama, email"></span>
    </label>
    <label>Status
        <select name="status">
            <option value="">Semua</option>
            <?php foreach(['pending','issued','paid','overdue'] as $key): ?>
            <option value="<?=$key?>"<?=$status===$key?' selected':''?>><?=e($paymentStates[$key][0])?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="btn" type="submit"><?=icon('sliders')?>Terapkan</button>
    <a class="btn-outline-green order-bank-link" href="<?=e(app_url('admin/payment-settings'))?>"><?=icon('wallet')?>Rekening Pembayaran</a>
</form>

<section class="panel order-panel order-table" aria-label="Daftar invoice">
    <div class="table-scroll" tabindex="0" role="region" aria-label="Tabel pesanan dan pembayaran">
        <table>
            <thead><tr>
                <th scope="col">Invoice</th><th scope="col">Pelanggan</th><th scope="col">Nominal</th>
                <th scope="col">Pembayaran</th><th scope="col">Pesanan</th><th scope="col">Aksi</th>
            </tr></thead>
            <tbody>
                <?php foreach($items as $item):
                    $paymentKey=$item->invoice_status;
                    if(in_array($paymentKey,['issued','overdue'],TRUE)&&(int)$item->pending_count>0) $paymentKey='pending';
                    [$paymentLabel,$paymentIcon,$paymentTone]=$paymentStates[$paymentKey]??['Status tidak tersedia','clock','muted'];
                    [$orderLabel,$orderTone]=$orderStates[$item->order_status]??[$item->order_status,'muted'];
                ?>
                <tr>
                    <td><div class="order-cell"><span class="order-cell-icon"><?=icon('file')?></span><div><b><?=e($item->invoice_no)?></b><small><?=e($item->order_no)?></small></div></div></td>
                    <td><div class="order-cell"><span class="order-cell-icon"><?=icon('users')?></span><div><b><?=e($item->customer_name)?></b><small><?=e($item->email)?></small></div></div></td>
                    <td><div class="order-cell order-amount"><span class="order-cell-icon"><?=icon('wallet')?></span><b>Rp <?=number_format((float)$item->total,0,',','.')?></b></div></td>
                    <td><span class="order-pill order-pill-<?=$paymentTone?>"><?=icon($paymentIcon)?><?=e($paymentLabel)?></span></td>
                    <td><span class="order-pill order-pill-<?=$orderTone?>"><?=e($orderLabel)?></span></td>
                    <td><a class="btn-outline-green order-inspect" href="<?=e(app_url('admin/orders/'.$item->invoice_id))?>"><?=icon('eye')?>Periksa</a></td>
                </tr>
                <?php endforeach; ?>
                <?php if(!$items): ?><tr><td class="order-empty" colspan="6">Belum ada pesanan yang cocok.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
