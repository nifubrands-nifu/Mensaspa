<?php $__env->startSection('title','Book online'); ?>
<?php $__env->startSection('body'); ?>
<div class="pub" style="--brand:<?php echo e($brandColor); ?>"><div class="pub__wrap">
  <header><img src="<?php echo e($logo ?: '/brand/logo-horizontal-dark.png'); ?>" alt="<?php echo e($spaName); ?>"><span id="bizPhone"></span></header>
  <?php if(!$enabled): ?>
    <div class="card"><h2 class="display">Online booking is closed</h2><p>Please call us to book your visit.</p></div>
  <?php else: ?>
  <?php if($termsEnabled && $terms): ?><div class="card" style="margin-bottom:14px"><h3>Booking terms &amp; conditions</h3><div style="white-space:pre-line"><?php echo e($terms); ?></div><label class="check"><input id="termsAccept" type="checkbox"> I agree to these booking terms</label></div><?php endif; ?>
  <?php if($depositRequired): ?><p class="muted">A downpayment is required to secure your reservation.</p><?php endif; ?>
  <div class="steps" id="steps"><i class="on"></i><i></i><i></i><i></i></div>
  <div class="card" id="stage"><div class="empty">Loading...</div></div>
  <?php endif; ?>
</div></div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?>
<?php if($enabled): ?><script src="/js/booking.js"></script><?php endif; ?>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/booking/index.blade.php ENDPATH**/ ?>