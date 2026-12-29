<?php $__env->startSection('heading', $r->title()); ?>
<?php $__env->startSection('actions'); ?><a class="btn primary" href="<?php echo e(route('admin.resource.create', $slug)); ?>">Add <?php echo e(strtolower($r->singular())); ?></a><?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
<?php if($r->help()): ?><p class="muted" style="max-width:760px"><?php echo e($r->help()); ?></p><?php endif; ?>
<form class="toolbar" method="get"><input type="search" name="q" value="<?php echo e($term); ?>" placeholder="Search"><button class="btn sm">Search</button><?php if($term): ?><a class="btn sm ghost" href="?">Clear</a><?php endif; ?>
  <?php if($slug==='expenses'): ?><a class="btn sm" href="?status=pending">Waiting for approval</a><?php endif; ?></form>
<div class="tablewrap"><table class="t"><thead><tr><?php $__currentLoopData = $r->columns(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><th><?php echo e($c['label']); ?></th><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><th></th></tr></thead><tbody>
<?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
<tr><?php $__currentLoopData = $r->columns(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><td><?php echo \App\Support\Cell::render($row, $c); ?></td><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<td class="r nowrap">
  <?php $__currentLoopData = $r->rowLinks(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><a class="btn sm" href="<?php echo e(route($l['route'], $row->id)); ?>"><?php echo e($l['label']); ?></a><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  <?php if($slug==='expenses' && $row->status==='pending' && auth()->user()->hasPerm('expenses.approve')): ?>
    <form method="post" action="<?php echo e(route('admin.resource.index','expenses')); ?>/<?php echo e($row->id); ?>/approve" style="display:inline"><?php echo csrf_field(); ?><button class="btn sm green">Approve</button></form>
    <form method="post" action="<?php echo e(route('admin.resource.index','expenses')); ?>/<?php echo e($row->id); ?>/reject" style="display:inline"><?php echo csrf_field(); ?><button class="btn sm danger">Reject</button></form>
  <?php endif; ?>
  <a class="btn sm" href="<?php echo e(route('admin.resource.edit', [$slug, $row->id])); ?>">Edit</a>
</td></tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="<?php echo e(count($r->columns()) + 1); ?>" class="empty">Nothing here yet.</td></tr><?php endif; ?>
</tbody></table></div>
<?php echo e($rows->links()); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/admin/resource/index.blade.php ENDPATH**/ ?>