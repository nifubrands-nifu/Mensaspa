<div style="font-family:Arial,sans-serif;max-width:520px;margin:auto;color:#0B1633">
  <h2 style="color:#072D59"><?php echo e($kind === 'cancelled' ? 'Booking cancelled' : ($kind === 'reminder' ? 'See you soon' : 'Your booking is confirmed')); ?></h2>
  <p>Hi <?php echo e($a->customer_name); ?>,</p>
  <p><?php echo e($kind === 'cancelled' ? 'Your booking was cancelled.' : ($kind === 'reminder' ? 'A reminder of your visit.' : 'We have you booked in.')); ?></p>
  <p><b><?php echo e($a->starts_at->format('l j F Y, H:i')); ?></b><br>Reference <?php echo e($a->ref); ?></p>
  <ul><?php $__currentLoopData = $a->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($i->name); ?> · <?php echo e($i->duration_min); ?> min</li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
  <?php if($kind !== 'cancelled'): ?><p><a href="<?php echo e(url('/book/'.$a->ref.'?t='.$a->token)); ?>">View or cancel your booking</a></p><?php endif; ?>
  <p style="color:#7A879E"><?php echo e(setting('business_name')); ?> · <?php echo e(setting('business_phone')); ?><br><?php echo e(setting('business_address')); ?></p>
</div>
<?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/emails/booking.blade.php ENDPATH**/ ?>