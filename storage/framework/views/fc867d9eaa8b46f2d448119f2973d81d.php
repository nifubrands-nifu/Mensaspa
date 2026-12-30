<?php $__env->startSection('title','Menu'); ?>
<?php $__env->startSection('content'); ?>
<?php $u = auth()->user(); ?>
<div class="pos-body">
  <div class="row between" style="margin-bottom:18px">
    <div><div class="eyebrow"><?php echo e(now()->format('l j F')); ?></div><h1 class="display" style="font-size:30px">Hello, <?php echo e(explode(' ', $u->name)[0]); ?></h1></div>
    <div class="row">
      <?php if($shift): ?><span class="chip chip-ok">Till open since <?php echo e($shift->opened_at->format('H:i')); ?></span><?php else: ?><span class="chip chip-off">No till shift open</span><?php endif; ?>
      <?php if($clock): ?><span class="chip chip-blue">Clocked in <?php echo e($clock->clock_in_at->format('H:i')); ?></span><?php else: ?><span class="chip chip-off">Not clocked in</span><?php endif; ?>
    </div>
  </div>
  <div class="home-grid">
    <?php if (\Illuminate\Support\Facades\Blade::check('perm', 'pos.sell')): ?>
    <a class="hbtn c2" href="/pos/sale"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg><div><b>New sale</b><br><small>Treatments and products</small></div></a>
    <a class="hbtn c3" href="/pos/tickets"><span class="badge"><?php echo e($openCount); ?></span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h10"/></svg><div><b>Open tickets</b><br><small>Held and unpaid</small></div></a>
    <?php endif; ?>
    <?php if (\Illuminate\Support\Facades\Blade::check('perm', 'appointments.view')): ?>
    <a class="hbtn c1" href="/pos/appointments"><span class="badge"><?php echo e($today); ?></span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg><div><b>Appointments</b><br><small>Today's book</small></div></a>
    <?php endif; ?>
    <?php if (\Illuminate\Support\Facades\Blade::check('perm', 'sessions.run')): ?>
    <a class="hbtn c5" href="/pos/live"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2M9 2h6"/></svg><div><b>Room board</b><br><small>Timers, rooms, extra time</small></div></a>
    <?php endif; ?>
    <?php if (\Illuminate\Support\Facades\Blade::check('perm', 'customers.manage')): ?>
    <a class="hbtn c9" href="/pos/clients"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></svg><div><b>Clients</b><br><small>Find, add, loyalty</small></div></a>
    <?php endif; ?>
    <?php if (\Illuminate\Support\Facades\Blade::check('perm', 'pos.sell')): ?>
    <a class="hbtn c4" href="/pos/shift"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/></svg><div><b>Till shift</b><br><small>Float, cash, close</small></div></a>
    <?php endif; ?>
    <a class="hbtn c6" href="/me"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 17l6-6 4 4 8-9"/></svg><div><b>My page</b><br><small>Hours and earnings</small></div></a>
    <button class="hbtn c10" id="clockBtn" type="button"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><div><b><?php echo e($clock ? 'Clock out' : 'Clock in'); ?></b><br><small><?php echo e($clock ? 'End my day' : 'Start my day'); ?></small></div></button>
    <?php if (\Illuminate\Support\Facades\Blade::check('perm', 'reports.view')): ?>
    <a class="hbtn c8" href="/admin"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/></svg><div><b>Back office</b><br><small>Reports, staff, stock</small></div></a>
    <?php endif; ?>
  </div>
</div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?>
<script>
document.getElementById('clockBtn').onclick=async()=>{
  <?php if($clock): ?>
  if(!await confirmBox('Clock out','Finish your day and clock out?','Clock out'))return;
  try{const r=await api('POST','/api/attendance/clock-out',{});toast('Clocked out. '+r.worked+' h worked.'+(r.open_tickets?' You still have '+r.open_tickets+' open ticket(s).':''),'ok');setTimeout(()=>location.reload(),900)}catch(e){}
  <?php else: ?>
  toast('Clock in with your PIN on the clock screen.');setTimeout(()=>location.href='/clock',700);
  <?php endif; ?>
};
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.pos', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/pos/home.blade.php ENDPATH**/ ?>