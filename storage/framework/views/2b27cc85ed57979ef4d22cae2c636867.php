<?php $__env->startSection('title','Appointments'); ?>
<?php $__env->startSection('content'); ?>
<div class="book">
  <div class="book__bar">
    <a class="btn sm" href="/pos">Menu</a>
    <button class="btn sm" id="prev">‹</button><button class="btn sm" id="today">Today</button><button class="btn sm" id="next">›</button>
    <input type="date" id="date" style="width:auto;min-height:36px">
    <h2 id="title"></h2><span style="flex:1"></span>
    <div class="legend"><span><i class="swatch" style="background:#9aa5b8"></i> Pending</span><span><i class="swatch" style="background:#00B8D9"></i> Booked</span><span><i class="swatch" style="background:#2E9E48;"></i> In the till</span></div>
    <?php if (\Illuminate\Support\Facades\Blade::check('perm', 'appointments.manage')): ?><button class="btn primary" id="newBooking">New booking</button><?php endif; ?>
  </div>
  <div class="cal" id="cal"></div>
</div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?>
<script>window.CAN_MANAGE=<?php echo e(auth()->user()->hasPerm('appointments.manage') ? 'true':'false'); ?>;window.CAN_SELL=<?php echo e(auth()->user()->hasPerm('pos.sell') ? 'true':'false'); ?>;</script>
<script src="/js/appointments.js"></script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.pos', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/pos/appointments.blade.php ENDPATH**/ ?>