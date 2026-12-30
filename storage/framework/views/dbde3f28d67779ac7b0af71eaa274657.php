<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?php echo e($o->number); ?> · <?php echo e(setting('business_name', 'MensaSpa')); ?></title>
<style>
*{box-sizing:border-box}body{margin:0;background:#eef1f4;color:#111;font:13px/1.38 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}.receipt{width:<?php echo e((int)setting('receipt_paper_width','80')); ?>mm;max-width:100%;margin:22px auto;background:#fff;padding:7mm 5mm;box-shadow:0 1px 8px #0001}.brand{text-align:center;margin:0 0 18px}.brand img{display:block;max-width:42mm;max-height:20mm;object-fit:contain;margin:0 auto 5px}.brand h1{font:700 21px/1.2 Arial,sans-serif;margin:0}.center{text-align:center}.muted{color:#666}.rule{border:0;border-top:1px dashed #999;margin:11px 0}.row{display:flex;justify-content:space-between;gap:8px;align-items:flex-start}.row>span:last-child{text-align:right;white-space:nowrap}.item{margin:8px 0}.item-name{overflow-wrap:anywhere}.total{font-weight:800;font-size:16px}.qr-section{text-align:center;margin:10px 0}.qr-section svg{display:block;width:36mm;height:36mm;max-width:100%;margin:7px auto}.qr-section.feedback svg{width:36mm;height:36mm}.qr-url{font-size:8px;line-height:1.35;overflow-wrap:anywhere}.qr-label{font-weight:700}.qr-url{font-size:9px;overflow-wrap:anywhere}.footer{text-align:center;margin-top:12px}.actions{display:flex;justify-content:center;gap:8px;margin:15px auto}.actions button{border:1px solid #ddd;border-radius:8px;padding:10px 16px;background:#fff;font-weight:700}.actions .primary{background:#17243a;color:#fff}@media print{body{background:#fff}.receipt{margin:0;padding:3mm 3mm;width:<?php echo e((int)setting('receipt_paper_width','80')); ?>mm;max-width:none;box-shadow:none}.actions{display:none}@page{size:<?php echo e((int)setting('receipt_paper_width','80')); ?>mm auto;margin:0}}
</style></head><body>
<?php
$logo = brand_image_url(setting('receipt_brand_logo') ?: setting('spa_logo') ?: setting('booking_brand_logo') ?: setting('feedback_brand_logo'));
$when = $o->closed_at ?? $o->opened_at;
?>
<main class="receipt" id="receipt">
  <header class="brand">
    <?php if(setting('receipt_show_logo', true) && $logo): ?><img src="<?php echo e($logo); ?>" alt="<?php echo e(setting('business_name','MensaSpa')); ?> logo" onerror="this.style.display='none'"><?php endif; ?>
    <h1><?php echo e(setting('business_name','MensaSpa')); ?></h1>
    <?php if(setting('business_address')): ?><div><?php echo e(setting('business_address')); ?></div><?php endif; ?>
    <?php if(setting('business_phone')): ?><div><?php echo e(setting('business_phone')); ?></div><?php endif; ?>
    <?php if(setting('tax_pin')): ?><div>PIN <?php echo e(setting('tax_pin')); ?></div><?php endif; ?>
  </header>
  <hr class="rule">
  <div class="row"><span><?php echo e($o->status === 'paid' ? 'RECEIPT' : 'BILL (not paid)'); ?> <?php echo e($o->number); ?></span><span><?php echo e($when?->format('d M Y H:i')); ?></span></div>
  <div class="row"><span>Client: <?php echo e($o->customer?->name ?? 'Walk-in'); ?></span><span><?php echo e($o->cashier?->name); ?></span></div>
  <hr class="rule">
  <?php $__currentLoopData = $o->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div class="item"><div class="row"><span class="item-name"><?php echo e($i->qty); ?>× <?php echo e($i->name); ?><?php echo e($i->variant_name ? ' ('.$i->variant_name.')' : ''); ?></span><span><?php echo e(money($i->unit_price_cents * $i->qty)); ?></span></div>
    <?php if($i->staff): ?><div class="muted">by <?php echo e($i->staff->name); ?></div><?php endif; ?>
    <?php if($i->discount_cents): ?><div class="row muted"><span>Discount</span><span>-<?php echo e(money($i->discount_cents)); ?></span></div><?php endif; ?></div>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  <hr class="rule">
  <div class="row"><span>Subtotal</span><span><?php echo e(money($o->subtotal_cents)); ?></span></div>
  <?php if($o->discount_cents): ?><div class="row"><span>Discounts</span><span>-<?php echo e(money($o->discount_cents)); ?></span></div><?php endif; ?>
  <?php if($o->service_charge_cents): ?><div class="row"><span>Service charge</span><span><?php echo e(money($o->service_charge_cents)); ?></span></div><?php endif; ?>
  <?php if($o->tax_cents): ?><div class="row"><span><?php echo e(setting('tax_inclusive') ? 'Includes ' : ''); ?><?php echo e(setting('tax_label','VAT')); ?></span><span><?php echo e(money($o->tax_cents)); ?></span></div><?php endif; ?>
  <?php if($o->rounding_cents): ?><div class="row"><span>Rounding</span><span><?php echo e(money($o->rounding_cents)); ?></span></div><?php endif; ?>
  <?php if($o->tip_cents): ?><div class="row"><span>Tip</span><span><?php echo e(money($o->tip_cents)); ?></span></div><?php endif; ?>
  <div class="row total"><span>TOTAL</span><span><?php echo e(money($o->payableCents())); ?></span></div>
  <hr class="rule">
  <?php $__currentLoopData = $o->payments->where('status','succeeded'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pay): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div class="row"><span><?php echo e(ucfirst($pay->provider)); ?><?php echo e($pay->receipt ? ' '.$pay->receipt : ''); ?></span><span><?php echo e(money($pay->amount_cents)); ?></span></div>
    <?php if($pay->change_cents): ?><div class="row"><span>Change</span><span><?php echo e(money($pay->change_cents)); ?></span></div><?php endif; ?>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  <?php if($o->points_earned): ?><hr class="rule"><div class="center">Points earned: <?php echo e($o->points_earned); ?><?php if($o->customer): ?> · Balance <?php echo e($o->customer->points_balance); ?><?php endif; ?></div><?php endif; ?>
  <?php if(setting('receipt_show_etims_qr', true) && $etims && $etims->status === 'sent'): ?>
    <hr class="rule"><section class="qr-section"><div class="qr-label">KRA eTIMS TAX RECEIPT</div>
      <div>Receipt no. <?php echo e($etims->rcpt_no); ?></div><div>Control unit <?php echo e($etims->sdc_id); ?></div>
      <?php if($qr): ?><?php echo $qr; ?><?php else: ?><div class="qr-url"><?php echo e($etims->qr_url); ?></div><?php endif; ?>
    </section>
  <?php endif; ?>
  <?php if(setting('receipt_show_feedback_qr', true) && $o->status === 'paid' && setting('feedback_enabled',true)): ?>
    <hr class="rule"><section class="qr-section feedback"><div class="qr-label">Rate your visit</div><?php if($fbQr): ?><?php echo $fbQr; ?><?php endif; ?><div class="qr-url"><?php echo e($fbUrl); ?></div></section>
  <?php endif; ?>
  <?php if($walletUrl && $walletQr): ?>
    <hr class="rule"><section class="qr-section"><div class="qr-label">YOUR CUSTOMER WALLET</div>
      <?php echo $walletQr; ?>

      <div>Scan to view your loyalty points, gift cards and bookings.</div>
      <div class="qr-url"><?php echo e($walletUrl); ?></div>
    </section>
  <?php endif; ?>
  <hr class="rule"><div class="footer"><?php echo e(setting('receipt_footer') ?: 'Thank you. See you soon.'); ?></div>
</main>
<div class="actions"><button type="button" onclick="window.print()">Browser print</button><form id="directReceiptPrint" method="post" action="<?php echo e(route('receipt.print',$o)); ?>"><?php echo csrf_field(); ?><button class="primary" type="submit">Send to configured printer</button></form></div>
</body></html>
<?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/receipt/show.blade.php ENDPATH**/ ?>