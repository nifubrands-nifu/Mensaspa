<?php $__env->startSection('heading','Campaigns'); ?>
<?php $__env->startSection('actions'); ?>
<?php if (\Illuminate\Support\Facades\Blade::check('perm', 'comms.campaigns')): ?>
  <div class="comms-header-actions">
    <a class="btn primary" href="<?php echo e(route('admin.comms.campaigns.new')); ?>">New campaign</a>
  </div>
<?php endif; ?>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
<div class="tablewrap"><table class="t"><thead><tr><th>Campaign</th><th>Channel</th><th>Status</th><th class="r">Recipients</th><th class="r">Sent</th><th class="r">Delivered</th><th class="r">Failed</th><th></th></tr></thead><tbody>
<?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr><td><?php echo e($c->name); ?><div class="muted"><?php echo e($c->created_at->format('d M Y')); ?></div></td><td><?php echo e($c->channel); ?></td><td><span class="chip"><?php echo e($c->status); ?></span><?php if($c->scheduled_at && $c->status==='scheduled'): ?><div class="muted"><?php echo e($c->scheduled_at->format('d M H:i')); ?></div><?php endif; ?></td><td class="r"><?php echo e($c->total); ?></td><td class="r"><?php echo e($c->sent); ?></td><td class="r"><?php echo e($c->delivered); ?></td><td class="r"><?php echo e($c->failed); ?></td><td class="r"><a class="btn sm" href="<?php echo e(route('admin.comms.campaigns.show',$c)); ?>">Open</a></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="8" class="empty">No campaigns yet.</td></tr><?php endif; ?></tbody></table></div>
<?php echo e($rows->links()); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/admin/comms/campaigns.blade.php ENDPATH**/ ?>