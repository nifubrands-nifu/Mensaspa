<?php $__env->startSection('title','Your booking'); ?>
<?php $__env->startSection('body'); ?>
<div class="pub"><div class="pub__wrap">
  <header><img src="/brand/logo-horizontal-dark.png" alt="<?php echo e($spaName); ?>"></header>
  <div class="card">
    <?php if(session('status')): ?><div class="flash ok"><?php echo e(session('status')); ?></div><?php endif; ?>
    <?php if($errors->any()): ?><div class="flash bad"><?php echo e($errors->first()); ?></div><?php endif; ?>
    <div class="row between"><h2 class="display">Booking <?php echo e($a->ref); ?></h2><span class="chip <?php echo e(in_array($a->status,['confirmed','booked'])?'chip-ok':($a->status==='pending'?'chip-warn':'chip-bad')); ?>"><?php echo e($a->status === 'pending' ? 'Waiting for deposit' : str_replace('_',' ',ucfirst($a->status))); ?></span></div>
    <p style="font-size:18px"><b><?php echo e($a->starts_at->format('l j F Y, H:i')); ?></b></p>
    <?php $__currentLoopData = $a->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div style="padding:8px 0;border-bottom:1px solid var(--line)"><b><?php echo e($i->name); ?></b><div class="muted"><?php echo e($i->starts_at->format('H:i')); ?> · <?php echo e($i->duration_min); ?> min · with <?php echo e($i->staff?->name); ?></div></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <p style="margin-top:12px">Total <b><?php echo e(money($a->totalCents())); ?></b><?php if($a->deposit_cents): ?> · Deposit <?php echo e(money($a->deposit_paid_cents)); ?> of <?php echo e(money($a->deposit_cents)); ?> paid <?php endif; ?></p>
    <?php if($a->status === 'pending'): ?><p class="muted">Your slot is held for 30 minutes while the deposit is paid. <a href="/book">Start again</a> if it expires.</p><?php endif; ?>
    <?php if(in_array($a->status,['pending','booked','confirmed'])): ?>
      <form method="post" action="/book/<?php echo e($a->ref); ?>/cancel" style="margin-top:14px"><?php echo csrf_field(); ?><input type="hidden" name="t" value="<?php echo e($token); ?>"><button class="btn danger" data-confirm="Cancel this booking?">Cancel booking</button><span class="muted"> Free until <?php echo e($cancelHours); ?> hours before.</span></form>
    <?php endif; ?>
    <p style="margin-top:18px"><a href="/book">Make another booking</a></p>
  </div>
</div></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/booking/show.blade.php ENDPATH**/ ?>