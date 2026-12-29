<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?php echo e($o->number); ?></title><link rel="stylesheet" href="/css/spa.css"></head>
<body style="background:#f1f4f8">
<div class="rcpt">
  <h2><?php echo e(setting('business_name')); ?></h2>
  <div class="c"><?php echo e(setting('business_address')); ?><br><?php echo e(setting('business_phone')); ?><?php if(setting('tax_pin')): ?><br>PIN <?php echo e(setting('tax_pin')); ?><?php endif; ?></div><hr>
  <div class="l"><span><?php echo e($o->status === 'paid' ? 'RECEIPT' : 'BILL (not paid)'); ?> <?php echo e($o->number); ?></span></div>
  <div class="l"><span><?php echo e(($o->closed_at ?? $o->opened_at)->format('d M Y H:i')); ?></span><span><?php echo e($o->cashier?->name); ?></span></div>
  <?php if($o->customer): ?><div>Client: <?php echo e($o->customer->name); ?></div><?php endif; ?><hr>
  <?php $__currentLoopData = $o->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div class="l"><span><?php echo e($i->qty); ?>× <?php echo e($i->name); ?><?php echo e($i->variant_name ? ' ('.$i->variant_name.')' : ''); ?></span><span><?php echo e(money($i->unit_price_cents * $i->qty)); ?></span></div>
    <?php if($i->staff): ?><div class="muted">  by <?php echo e($i->staff->name); ?></div><?php endif; ?>
    <?php if($i->discount_cents): ?><div class="l"><span>  discount</span><span>-<?php echo e(money($i->discount_cents)); ?></span></div><?php endif; ?>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><hr>
  <div class="l"><span>Subtotal</span><span><?php echo e(money($o->subtotal_cents)); ?></span></div>
  <?php if($o->discount_cents): ?><div class="l"><span>Discounts</span><span>-<?php echo e(money($o->discount_cents)); ?></span></div><?php endif; ?>
  <?php if($o->service_charge_cents): ?><div class="l"><span>Service charge</span><span><?php echo e(money($o->service_charge_cents)); ?></span></div><?php endif; ?>
  <?php if($o->tax_cents): ?><div class="l"><span><?php echo e(setting('tax_inclusive') ? 'Includes ' : ''); ?><?php echo e(setting('tax_label')); ?></span><span><?php echo e(money($o->tax_cents)); ?></span></div><?php endif; ?>
  <?php if($o->rounding_cents): ?><div class="l"><span>Rounding</span><span><?php echo e(money($o->rounding_cents)); ?></span></div><?php endif; ?>
  <?php if($o->tip_cents): ?><div class="l"><span>Tip</span><span><?php echo e(money($o->tip_cents)); ?></span></div><?php endif; ?>
  <div class="l" style="font-size:15px;font-weight:700"><span>TOTAL</span><span><?php echo e(money($o->payableCents())); ?></span></div><hr>
  <?php $__currentLoopData = $o->payments->where('status','succeeded'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pay): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div class="l"><span><?php echo e(ucfirst($pay->provider)); ?><?php echo e($pay->receipt ? ' '.$pay->receipt : ''); ?></span><span><?php echo e(money($pay->amount_cents)); ?></span></div>
    <?php if($pay->change_cents): ?><div class="l"><span>Change</span><span><?php echo e(money($pay->change_cents)); ?></span></div><?php endif; ?>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  <?php if($o->points_earned): ?><hr><div class="c">Points earned: <?php echo e($o->points_earned); ?><?php if($o->customer): ?> · Balance <?php echo e($o->customer->points_balance); ?><?php endif; ?></div><?php endif; ?>
  <?php if($etims): ?><hr><div class="c">KRA eTIMS <?php echo e($etims->status === 'sent' ? '' : '(sending...)'); ?></div>
    <?php if($etims->status === 'sent'): ?><div class="l"><span>Receipt no.</span><span><?php echo e($etims->rcpt_no); ?></span></div><div class="l"><span>Control unit</span><span><?php echo e($etims->sdc_id); ?></span></div><div class="l"><span>Internal data</span><span style="word-break:break-all;text-align:right"><?php echo e($etims->intrl_data); ?></span></div><div class="l"><span>Signature</span><span style="word-break:break-all;text-align:right"><?php echo e($etims->rcpt_sign); ?></span></div><?php if($qr): ?><div style="display:flex;justify-content:center;margin-top:8px"><?php echo $qr; ?></div><?php endif; ?> <?php endif; ?> <?php endif; ?>
  <?php if($o->status === 'paid' && setting('feedback_enabled', true)): ?><hr><div class="c">Rate your visit<br><?php if($fbQr): ?><div style="display:flex;justify-content:center;margin:6px 0"><?php echo $fbQr; ?></div><?php endif; ?><span style="font-size:10px;word-break:break-all"><?php echo e($fbUrl); ?></span></div><?php endif; ?>
  <hr><div class="c"><?php echo e(setting('receipt_footer')); ?></div>
  <div class="noprint c" style="margin-top:14px"><button class="btn" onclick="window.print()">Print</button></div>
</div>
<?php if(request('print')): ?><script>window.onload=()=>window.print()</script><?php endif; ?>
</body></html>
<?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/receipt/show.blade.php ENDPATH**/ ?>