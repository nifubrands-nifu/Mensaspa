<?php $__env->startSection('heading','Settings'); ?>
<?php $__env->startSection('content'); ?>
<div style="max-width:960px">
<div class="pcard" id="portal-branding"><header><h3>Tools · Spa portal branding</h3><p class="muted">Upload separate images for the staff login, public booking and customer feedback pages. Each portal has its own logo and colour settings; the default spa logo remains a fallback.</p></header>
<div class="grid2">
<?php $__currentLoopData = [['spa','Default spa logo','spa_logo'],['login','Staff login logo','login_brand_logo'],['login_background','Staff login spa image / background','login_brand_background'],['booking','Online booking portal logo','booking_brand_logo'],['feedback','Customer feedback portal logo','feedback_brand_logo']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$portal,$label,$settingKey]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<div class="pcard" style="margin:0"><b><?php echo e($label); ?></b><?php if(setting($settingKey)): ?><div style="padding:12px 0"><img src="<?php echo e(setting($settingKey)); ?>" alt="<?php echo e($label); ?> preview" style="max-width:100%;max-height:130px;object-fit:contain;border-radius:8px"></div><?php else: ?><p class="muted">No custom image uploaded yet.</p><?php endif; ?>
<form method="post" action="<?php echo e(route('admin.settings.branding')); ?>" enctype="multipart/form-data"><?php echo csrf_field(); ?><input type="hidden" name="portal" value="<?php echo e($portal); ?>"><label class="f"><span>Upload image (PNG/JPG/WebP, max 5 MB)</span><input type="file" name="logo" accept="image/png,image/jpeg,image/webp" required></label><button class="btn">Upload <?php echo e(strtolower($label)); ?></button></form></div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div><p class="muted">Branding is applied on the next page load. Booking and feedback each support their own accent colour below in settings.</p></div>
</div>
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
    <?php else: ?><label class="f"><span><?php echo e($def[0]); ?></span><input type="<?php echo e($def[1] === 'number' ? 'number' : ($def[1] === 'time' ? 'time' : ($def[1] === 'color' ? 'color' : 'text'))); ?>" step="any" name="<?php echo e($key); ?>" value="<?php echo e($def[1] === 'color' ? ($v ?: '#80634d') : $v); ?>"></label><?php endif; ?>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div></div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<button class="btn primary lg">Save settings</button>
</form>
<div class="pcard" style="max-width:860px"><header><h3>ESC/POS printer test</h3></header><p class="muted">Save your network printer IP and port first. This sends a short real test receipt directly to the configured ESC/POS printer (typically TCP port 9100). Browser-print mode uses the workstation print dialog instead.</p><form method="post" action="<?php echo e(route('admin.settings.printer-test')); ?>"><?php echo csrf_field(); ?><label class="f"><span>Printer IP / hostname</span><input name="printer_host" value="<?php echo e(setting('printer_host')); ?>" required></label><label class="f"><span>Port</span><input type="number" name="printer_port" value="<?php echo e(setting('printer_port', 9100)); ?>" min="1" max="65535" required></label><button class="btn">Send test receipt</button></form></div>
<p class="muted" style="margin-top:18px">Loyalty rules live under Loyalty › Programme. Payment providers live under System › Payments.</p>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/admin/settings.blade.php ENDPATH**/ ?>