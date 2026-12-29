<?php $__env->startSection('heading','Settings'); ?>
<?php $__env->startSection('content'); ?>
<form method="post" style="max-width:860px"><?php echo csrf_field(); ?>
<?php $__currentLoopData = $schema; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group => $fields): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
  <div class="pcard"><header><h3><?php echo e($group); ?></h3></header><div class="grid2">
  <?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $def): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php $v = setting($key); ?>
    <?php if($def[1] === 'bool'): ?><label class="check" style="grid-column:1/-1"><input type="checkbox" name="<?php echo e($key); ?>" value="1" <?php echo e($v ? 'checked' : ''); ?>> <?php echo e($def[0]); ?></label>
    <?php elseif($def[1] === 'select'): ?><label class="f"><span><?php echo e($def[0]); ?></span><select name="<?php echo e($key); ?>"><?php $__currentLoopData = $def[2]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o => $lab): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($o); ?>" <?php echo e((string)$v === (string)$o ? 'selected' : ''); ?>><?php echo e($lab); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
    <?php elseif($def[1] === 'money'): ?><label class="f"><span><?php echo e($def[0]); ?></span><input type="number" step="0.01" name="<?php echo e($key); ?>" value="<?php echo e($v / 100); ?>"></label>
    <?php elseif($def[1] === 'bands'): ?><label class="f" style="grid-column:1/-1"><span><?php echo e($def[0]); ?></span><textarea name="<?php echo e($key); ?>" rows="6" style="font-family:var(--font-mono)"><?php $__currentLoopData = (array)$v; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$w,$pc]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo e($w === null ? '' : number_format($w/100,2,'.','').','); ?><?php echo e($pc); ?>

<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></textarea></label>
    <?php else: ?><label class="f"><span><?php echo e($def[0]); ?></span><input type="<?php echo e($def[1] === 'number' ? 'number' : ($def[1] === 'time' ? 'time' : 'text')); ?>" step="any" name="<?php echo e($key); ?>" value="<?php echo e($v); ?>"></label><?php endif; ?>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div></div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<button class="btn primary lg">Save settings</button>
</form>
<p class="muted" style="margin-top:18px">Loyalty rules live under Loyalty › Programme. Payment providers live under System › Payments.</p>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/admin/settings.blade.php ENDPATH**/ ?>