<?php $__env->startSection('title','My page'); ?>
<?php $__env->startSection('content'); ?>
<div class="pos-body">
  <div class="row between" style="margin-bottom:16px"><h1 class="display">My page</h1><a class="btn" href="/pos">Menu</a></div>
  <div class="stats">
    <div class="stat"><div class="label">Earned today</div><div class="v"><?php echo e(money($earnings['today'])); ?></div></div>
    <div class="stat"><div class="label">Not yet paid out</div><div class="v"><?php echo e(money($unpaid)); ?></div><div class="s">Commission, tips and service charge</div></div>
    <div class="stat"><div class="label">Hours today</div><div class="v"><?php echo e($hoursToday); ?></div></div>
    <div class="stat"><div class="label">Hours this month</div><div class="v"><?php echo e($hoursMonth); ?></div></div>
  </div>
  <div class="cols">
    <div class="card"><h3>This month</h3>
      <dl class="kv"><dt>Service commission</dt><dd><?php echo e(money($earnings['service'])); ?></dd><dt>Product commission</dt><dd><?php echo e(money($earnings['product'])); ?></dd><dt>Tips</dt><dd><?php echo e(money($earnings['tips'])); ?></dd><dt>Service charge share</dt><dd><?php echo e(money($earnings['service_charge'])); ?></dd></dl>
      <h3 style="margin-top:18px">Latest earnings</h3>
      <div class="tablewrap"><table class="t"><tbody><?php $__empty_1 = true; $__currentLoopData = $recent; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr><td><?php echo e($c->earned_at->format('d M H:i')); ?></td><td><?php echo e(ucfirst(str_replace('_',' ',$c->kind))); ?></td><td><?php echo e($c->order?->number); ?></td><td class="r"><?php echo e(money($c->amount_cents)); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td class="muted">Nothing yet.</td></tr><?php endif; ?></tbody></table></div>
    </div>
    <div>
      <div class="card" style="margin-bottom:16px"><h3>My next bookings</h3><?php $__empty_1 = true; $__currentLoopData = $upcoming; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><div style="padding:8px 0;border-bottom:1px solid var(--line)"><b><?php echo e($i->starts_at->format('D H:i')); ?></b> <?php echo e($i->appointment->customer_name); ?><div class="muted"><?php echo e($i->name); ?></div></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><div class="muted">No bookings coming up.</div><?php endif; ?></div>
      <div class="card" style="margin-bottom:16px"><h3>My product use, last 30 days</h3><?php $__empty_1 = true; $__currentLoopData = $myUsage; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><div class="row between" style="padding:5px 0"><span><?php echo e($r['product']); ?> <span class="muted">(<?php echo e($r['treatments']); ?> treatments)</span></span><span><?php echo e($r['avg']); ?> <?php echo e($r['unit']); ?> <span class="muted">usual <?php echo e($r['std']); ?></span></span></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><div class="muted">Nothing recorded yet.</div><?php endif; ?></div>
      <div class="card"><h3>Recent payouts</h3><?php $__empty_1 = true; $__currentLoopData = $payouts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><div class="row between" style="padding:6px 0"><span><?php echo e($p->paid_at->format('d M Y')); ?></span><b><?php echo e(money($p->net_cents)); ?></b></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><div class="muted">None yet.</div><?php endif; ?></div>
    </div>
  </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.pos', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\resources\views/pos/me.blade.php ENDPATH**/ ?>