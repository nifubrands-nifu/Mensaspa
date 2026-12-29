<?php $__env->startSection('heading', $s->name.': weekly hours'); ?>
<?php $__env->startSection('actions'); ?><a class="btn" href="<?php echo e(route('admin.resource.index','staff')); ?>">Back to staff</a><?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
<div class="cols"><div>
<form method="post" class="card"><?php echo csrf_field(); ?>
  <p class="muted">Set up to two ranges a day (for a split shift). Leave a day empty for a day off. If nothing is set at all, the business opening hours apply to this person.</p>
  <div class="sched-grid">
  <?php $__currentLoopData = $days; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d => $name): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php $r = ($rows[$d] ?? collect())->values(); ?>
    <b><?php echo e($name); ?></b>
    <div class="row"><input type="time" name="d<?php echo e($d); ?>_1_from" value="<?php echo e(isset($r[0]) ? substr($r[0]->starts_at,0,5) : ''); ?>" style="width:auto"> to <input type="time" name="d<?php echo e($d); ?>_1_to" value="<?php echo e(isset($r[0]) ? substr($r[0]->ends_at,0,5) : ''); ?>" style="width:auto"></div>
    <div class="row"><input type="time" name="d<?php echo e($d); ?>_2_from" value="<?php echo e(isset($r[1]) ? substr($r[1]->starts_at,0,5) : ''); ?>" style="width:auto"> to <input type="time" name="d<?php echo e($d); ?>_2_to" value="<?php echo e(isset($r[1]) ? substr($r[1]->ends_at,0,5) : ''); ?>" style="width:auto"></div>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  </div><button class="btn primary lg" style="margin-top:16px">Save weekly hours</button>
</form></div>
<div class="card"><h3>Time off and blocked time</h3>
  <form method="post" action="/admin/staff/<?php echo e($s->id); ?>/time-off"><?php echo csrf_field(); ?>
    <div class="grid2"><label class="f"><span>From</span><input type="datetime-local" name="starts_at" required></label><label class="f"><span>To</span><input type="datetime-local" name="ends_at" required></label></div>
    <div class="grid2"><label class="f"><span>Type</span><select name="type"><option value="leave">Leave</option><option value="sick">Sick</option><option value="training">Training</option><option value="blocked">Blocked</option></select></label><label class="f"><span>Note</span><input name="reason"></label></div>
    <button class="btn">Add</button></form>
  <h4 style="margin-top:18px">Coming up</h4>
  <?php $__empty_1 = true; $__currentLoopData = $timeOff; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><div class="row between" style="padding:6px 0;border-bottom:1px solid var(--line)"><span><?php echo e($t->starts_at->format('d M H:i')); ?> → <?php echo e($t->ends_at->format('d M H:i')); ?> <span class="chip"><?php echo e($t->type); ?></span> <?php echo e($t->reason); ?></span>
    <form method="post" action="/admin/staff/time-off/<?php echo e($t->id); ?>"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn sm danger">×</button></form></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><div class="muted">None.</div><?php endif; ?>
</div></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/admin/staff/schedule.blade.php ENDPATH**/ ?>