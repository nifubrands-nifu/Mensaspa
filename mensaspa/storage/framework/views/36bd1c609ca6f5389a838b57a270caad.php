<?php $__env->startSection('heading','Leaderboard'); ?>
<?php $__env->startSection('actions'); ?><a class="btn" href="/display/leaderboard" target="_blank">Wall-screen view</a><?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?><p class="muted">Earnings are commission, tips and service-charge shares. Refunds are already taken off. Show it on a wall screen: pair a device as "Wall screen" under Paired devices.</p><div id="lb"></div><?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?><script src="/js/leaderboard.js"></script><?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/admin/leaderboard.blade.php ENDPATH**/ ?>