<?php $__env->startSection('heading','Inbox'); ?>
<?php $__env->startSection('actions'); ?><a class="btn" href="<?php echo e(route('admin.comms.log')); ?>">Message log</a><?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
<form class="toolbar" method="get"><input type="search" name="q" value="<?php echo e($term); ?>" placeholder="Search a name, number or words"><button class="btn sm">Search</button></form>
<div class="tablewrap"><table class="t"><tbody>
<?php $__empty_1 = true; $__currentLoopData = $threads; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr style="cursor:pointer" onclick="location.href='<?php echo e(route('admin.comms.thread',$m->contact)); ?>'"><td style="width:60px"><span class="chip <?php echo e($m->channel==='whatsapp'?'chip-ok':'chip-blue'); ?>"><?php echo e($m->channel==='whatsapp'?'WA':'SMS'); ?></span></td>
<td><b><?php echo e($m->contact_name ?: '+'.$m->contact); ?></b><?php if(($unread[$m->contact] ?? 0)): ?><span class="chip chip-bad"><?php echo e($unread[$m->contact]); ?> new</span><?php endif; ?><div class="muted"><?php echo e($m->direction==='out'?'You: ':''); ?><?php echo e(\Illuminate\Support\Str::limit($m->body,110)); ?></div></td><td class="r muted nowrap"><?php echo e($m->created_at->diffForHumans()); ?></td></tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td class="empty">No conversations yet.</td></tr><?php endif; ?></tbody></table></div>
<?php echo e($threads->links()); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/admin/comms/inbox.blade.php ENDPATH**/ ?>