<?php $__env->startSection('heading','Reports'); ?>
<?php $__env->startSection('content'); ?>
<div class="cards"><?php $__currentLoopData = $list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><a class="tcard" href="<?php echo e(route('admin.reports.show', $k)); ?>" style="text-decoration:none;color:inherit"><b><?php echo e($v[0]); ?></b><div class="muted" style="margin-top:6px">Open, filter by date, download CSV</div></a><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/admin/reports/index.blade.php ENDPATH**/ ?>