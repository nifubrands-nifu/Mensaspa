<?php $__env->startSection('heading','Payment methods'); ?>
<?php $__env->startSection('content'); ?>
<p class="muted" style="max-width:760px">Switch on the ways guests can pay. Mobile money and card payments need your own account with the provider. Keys are stored encrypted and never shown again; leave a secret empty to keep the one saved. The callback address below must be reachable from the internet (HTTPS) so providers can tell us when a guest has paid.</p>
<?php $__currentLoopData = $cards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<div class="pcard"><header><h3><?php echo e($c['label']); ?></h3><div class="row"><?php if($c['row']->last_test_at): ?><span class="chip <?php echo e($c['row']->last_test_ok ? 'chip-ok' : 'chip-bad'); ?>"><?php echo e($c['row']->last_test_message); ?></span><?php endif; ?><span class="chip <?php echo e($c['row']->enabled ? 'chip-ok' : 'chip-off'); ?>"><?php echo e($c['row']->enabled ? 'On' : 'Off'); ?></span></div></header>
  <form method="post" action="<?php echo e(route('admin.payments')); ?>/<?php echo e($c['code']); ?>"><?php echo csrf_field(); ?>
    <label class="check"><input type="checkbox" name="enabled" value="1" <?php echo e($c['row']->enabled ? 'checked' : ''); ?>> Accept <?php echo e($c['label']); ?> at the till<?php echo e(!empty($c['tender']['deposit_ok']) ? ' and for booking deposits' : ''); ?></label>
    <?php if($c['schema']): ?><div class="grid2"><?php $__currentLoopData = $c['schema']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <label class="f"><span><?php echo e($f['label']); ?><?php echo e(!empty($f['required']) ? ' *' : ''); ?></span>
      <?php if($f['type'] === 'select'): ?><select name="<?php echo e($f['key']); ?>"><?php $__currentLoopData = $f['options']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option <?php echo e(($c['settings'][$f['key']] ?? ($f['default'] ?? '')) === $o ? 'selected' : ''); ?>><?php echo e($o); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
      <?php elseif($f['type'] === 'textarea'): ?><textarea name="<?php echo e($f['key']); ?>" rows="4" style="font-family:var(--font-mono);font-size:12px"><?php echo e($c['settings'][$f['key']] ?? ''); ?></textarea>
      <?php elseif($f['type'] === 'secret'): ?><input type="password" name="<?php echo e($f['key']); ?>" autocomplete="off" placeholder="<?php echo e(!empty($c['settings'][$f['key']]) ? '•••••• saved' : ''); ?>">
      <?php else: ?><input type="text" name="<?php echo e($f['key']); ?>" value="<?php echo e($c['settings'][$f['key']] ?? ($f['default'] ?? '')); ?>"><?php endif; ?>
      <?php if(!empty($f['help'])): ?><div class="help"><?php echo e($f['help']); ?></div><?php endif; ?></label><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
      <div class="help" style="margin-bottom:12px">Callback address: <code><?php echo e($c['webhook']); ?></code></div><?php endif; ?>
    <div class="row"><button class="btn primary">Save</button>
      <?php if($c['schema']): ?><button class="btn" formaction="<?php echo e(route('admin.payments')); ?>/<?php echo e($c['code']); ?>/test">Test saved connection</button><?php endif; ?>
      <?php if($c['code'] === 'mpesa'): ?><button class="btn" formaction="<?php echo e(route('admin.payments')); ?>/mpesa/action/register_c2b">Register paybill/till URLs (C2B)</button><?php endif; ?>
      <?php if($c['code'] === 'pesapal'): ?><button class="btn" formaction="<?php echo e(route('admin.payments')); ?>/pesapal/action/register_ipn">Register IPN</button><?php endif; ?></div>
  </form></div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/admin/payments.blade.php ENDPATH**/ ?>