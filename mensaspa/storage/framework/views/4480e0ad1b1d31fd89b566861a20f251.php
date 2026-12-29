<?php $__env->startSection('title','Rooms'); ?>
<?php $__env->startSection('content'); ?>
<div class="pos-body" style="max-width:1400px"><div class="row between"><h1 class="display">Room board</h1><div class="row"><a class="btn" href="/pos">Menu</a><a class="btn" href="/pos/appointments">Appointment book</a></div></div>
<div id="board" class="board" style="padding:14px 0"></div></div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?><script src="/js/live.js"></script><?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.pos', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\resources\views/pos/live.blade.php ENDPATH**/ ?>