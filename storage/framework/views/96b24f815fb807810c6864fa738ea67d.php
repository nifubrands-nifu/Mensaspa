<?php $__env->startSection('heading','Dashboard'); ?>
<?php $__env->startSection('content'); ?>
<div class="stats">
  <div class="stat"><div class="label">Sales today</div><div class="v"><?php echo e(money($today['sales_cents'])); ?></div><div class="s"><?php echo e($today['orders']); ?> sales · average <?php echo e(money($today['avg_cents'])); ?></div></div>
  <div class="stat"><div class="label">Appointments today</div><div class="v"><?php echo e($today['appointments']); ?></div><div class="s"><?php echo e($today['online']); ?> online · <?php echo e($today['no_shows']); ?> no-shows</div></div>
  <div class="stat"><div class="label">Sales this month</div><div class="v"><?php echo e(money($month['sales_cents'])); ?></div><div class="s"><?php echo e($month['orders']); ?> sales · tips <?php echo e(money($month['tips_cents'])); ?></div></div>
  <div class="stat"><div class="label">New clients this month</div><div class="v"><?php echo e($month['new_clients']); ?></div><div class="s"><?php echo e($openTickets); ?> open ticket(s) now</div></div>
</div>
<div class="cols">
  <div>
    <div class="card" style="margin-bottom:18px"><h3>Sales, last 14 days</h3>
      <div class="bars" style="margin-bottom:26px"><?php $__currentLoopData = $days; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="<?php echo e($loop->last ? 'today' : ''); ?>" style="height:<?php echo e(max(2, round($d['cents'] / $maxDay * 100))); ?>%" title="<?php echo e($d['label']); ?>: <?php echo e(money($d['cents'])); ?>"><span><?php echo e($d['short']); ?></span></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div></div>
    <div class="card"><h3>Top treatments this month</h3>
      <table class="t"><tbody><?php $__empty_1 = true; $__currentLoopData = $topServices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr><td><?php echo e($s['name']); ?></td><td><?php echo e($s['qty']); ?>×</td><td class="r"><?php echo e(money($s['cents'])); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td class="muted">No sales yet this month.</td></tr><?php endif; ?></tbody></table></div>
  </div>
  <div>
    <?php if($pendingBookings || $pendingExpenses || $draftPayouts): ?>
    <div class="card" style="margin-bottom:18px"><h3>Needs you</h3>
      <?php if($pendingBookings): ?><div><a href="/pos/appointments"><?php echo e($pendingBookings); ?> online booking(s) waiting for a deposit</a></div><?php endif; ?>
      <?php if($pendingExpenses): ?><div><a href="<?php echo e(route('admin.resource.index','expenses')); ?>?status=pending"><?php echo e($pendingExpenses); ?> expense(s) to approve</a></div><?php endif; ?>
      <?php if($draftPayouts): ?><div><a href="<?php echo e(route('admin.payouts')); ?>"><?php echo e($draftPayouts); ?> payout(s) to pay</a></div><?php endif; ?></div>
    <?php endif; ?>
    <div class="card" style="margin-bottom:18px"><h3>Next bookings today</h3><?php $__empty_1 = true; $__currentLoopData = $upcoming; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><div style="padding:6px 0;border-bottom:1px solid var(--line)"><b><?php echo e($a->starts_at->format('H:i')); ?></b> <?php echo e($a->customer_name); ?><div class="muted"><?php echo e($a->items->pluck('name')->implode(', ')); ?> · <?php echo e($a->items->first()?->staff?->name); ?></div></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><div class="muted">Nothing more today.</div><?php endif; ?></div>
    <div class="card" style="margin-bottom:18px"><h3>Till shifts open</h3><?php $__empty_1 = true; $__currentLoopData = $openShifts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><div><a href="<?php echo e(route('admin.shifts.show',$s)); ?>"><?php echo e($s->staff?->name); ?></a> since <?php echo e($s->opened_at->format('H:i')); ?></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><div class="muted">None.</div><?php endif; ?></div>
    <div class="card" style="margin-bottom:18px"><h3>Running low</h3><?php $__empty_1 = true; $__currentLoopData = $low; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><div class="row between"><a href="<?php echo e(route('admin.inventory.show',$p)); ?>"><?php echo e($p->name); ?></a><span class="chip chip-warn"><?php echo e($p->stock_qty + 0); ?> <?php echo e($p->unit); ?></span></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><div class="muted">Stock is fine.</div><?php endif; ?></div>
    <?php if($birthdays->count()): ?><div class="card"><h3>Birthdays today</h3><?php $__currentLoopData = $birthdays; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div><?php echo e($c->name); ?> <?php echo e($c->phone); ?></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div><?php endif; ?>
  </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/admin/dashboard.blade.php ENDPATH**/ ?>