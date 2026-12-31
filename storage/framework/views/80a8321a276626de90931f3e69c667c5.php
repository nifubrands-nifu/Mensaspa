<?php $__env->startSection('body'); ?>
<?php
  $nav = [
    'Overview' => [['admin','Dashboard',null],['admin.leaderboard','Leaderboard','leaderboard.view'],['admin.operations','Operations','operations.view'],['admin.feedback','Customer feedback','feedback.view'],['admin.sales','Sales','reports.view'],['admin.reports','Reports','reports.view']],
    'Appointments' => [['pos.appointments','Appointment book','appointments.view'],['admin.resource.index:customers','Clients','customers.manage'],['admin.rota','Staff rota','staff.manage']],
    'Services' => [['admin.resource.index:services','Services','services.manage'],['admin.resource.index:categories','Categories','services.manage'],['admin.resource.index:sections','Sections','services.manage'],['admin.resource.index:rooms','Rooms','services.manage'],['admin.resource.index:discounts','Discount presets','services.manage']],
    'Communications' => [['admin.comms.hub','Hub','comms.view'],['admin.comms.inbox','Inbox','comms.view'],['admin.comms.campaigns','Campaigns','comms.campaigns'],['admin.comms.templates','Templates','comms.manage'],['admin.comms.settings','Connect SMS and WhatsApp','comms.manage']],
    'People and pay' => [['admin.resource.index:staff','Staff','staff.manage'],['admin.attendance','Clock in and out','attendance.manage'],['admin.commissions','Commission','commissions.view'],['admin.payouts','Payouts','payroll.manage'],['admin.adjustments','Bonuses and advances','payroll.manage']],
    'Money' => [['admin.shifts','Till shifts','shifts.view_all'],['admin.resource.index:expenses','Expenses','expenses.manage'],['admin.resource.index:expense-categories','Expense categories','expenses.manage']],
    'Purchasing' => [['admin.purchasing','Purchase orders','purchasing.view'],['admin.purchasing.reorder','Reorder suggestions','purchasing.view'],['admin.purchasing.direct','Receive goods','purchasing.receive'],['admin.purchasing.bills','Supplier bills','purchasing.view']],
    'Stock' => [['admin.inventory','Inventory','inventory.manage'],['admin.stocktake','Stock counts','stock.take'],['admin.resource.index:products','Products','inventory.manage'],['admin.resource.index:suppliers','Suppliers','inventory.manage']],
    'Loyalty' => [['admin.loyalty','Programme','loyalty.manage'],['admin.resource.index:loyalty-tiers','Tiers','loyalty.manage'],['admin.gift-cards','Gift cards','customers.manage'],['admin.customer-experience-branding','Wallet & gift card designer','settings.manage']],
    'Tools' => [['admin.bulk-data','Bulk import / export','services.manage|staff.manage|inventory.manage|customers.manage|payroll.manage'],['admin.settings','Portal branding','settings.manage'],['admin.settings','Receipt Template Editor','settings.manage'],['admin.devices.printers','Printer Setup','settings.manage'],['admin.devices.attendance','Time attendance devices','attendance.manage']],
    'System' => [['admin.settings','Settings','settings.manage'],['admin.payments','Payments','payments.configure'],['admin.etims','KRA eTIMS','etims.view'],['admin.payment-log','Payment log','payments.configure'],['admin.mpesa','M-Pesa paybill payments','mpesa.reconcile'],['admin.access','Access and roles','roles.manage'],['admin.devices','Paired devices','devices.manage'],['admin.audit','Audit trail','audit.view'],['admin.help','Help',null]],
  ];
  if (auth()->user()?->role === 'owner') { $nav['System'][] = ['admin.data-cleanup','Owner data cleanup',null]; }
?>
<div class="shell">
  <aside class="side" id="side">
    <div class="brand"><a href="/admin"><img src="/brand/logo-horizontal-dark.png" alt="MensaSpa"></a></div>
    <nav>
      <a href="/pos">◀ Back to the till</a>
      <?php $__currentLoopData = $nav; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group => $items): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
          $vis = collect($items)->filter(fn($i)=>!$i[2] || auth()->user()->hasPerm($i[2]));
          $groupActive = false;
          foreach ($vis as [$checkRoute,$checkLabel,$checkPerm]) {
            [$checkName,$checkArg] = array_pad(explode(':',$checkRoute,2),2,null);
            if (($checkArg && request()->is('admin/'.$checkArg.'*')) || (!$checkArg && $checkName !== 'admin' && (request()->routeIs($checkName) || request()->routeIs($checkName.'.*'))) || ($checkName === 'admin' && request()->routeIs('admin.home'))) { $groupActive = true; break; }
          }
        ?>
        <?php if($vis->isNotEmpty()): ?>
          <details class="side-group" <?php echo e($groupActive ? 'open' : ''); ?>>
            <summary><?php echo e($group); ?><span class="side-chevron" aria-hidden="true">⌄</span></summary>
            <div class="side-group__items">
              <?php $__currentLoopData = $vis; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$route,$label,$perm]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                  [$rn,$arg] = array_pad(explode(':',$route,2),2,null);
                  $url = $arg ? route($rn,$arg) : route($rn === 'admin' ? 'admin.home' : $rn);
                  if ($label === 'Portal branding') { $url .= '#portal-branding'; }
                  if ($label === 'Receipt Template Editor') { $url .= '#receipt-template-editor'; }
                  $on = request()->url() === $url || ($arg && request()->is('admin/'.$arg.'*')) || (!$arg && $rn !== 'admin' && (request()->routeIs($rn) || request()->routeIs($rn.'.*')));
                ?>
                <a href="<?php echo e($url); ?>" class="<?php echo e($on ? 'on' : ''); ?>"><?php echo e($label); ?></a>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
          </details>
        <?php endif; ?>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </nav>
  </aside>
  <div class="main">
    <div class="main__top">
      <button class="btn sm burger" onclick="document.getElementById('side').classList.toggle('open')">☰</button>
      <h1><?php echo $__env->yieldContent('heading'); ?></h1>
      <span style="flex:1"></span>
      <?php echo $__env->yieldContent('actions'); ?>
      <span class="muted"><?php echo e(auth()->user()->name); ?> · <?php echo e(auth()->user()->roleLabel()); ?></span>
      <form method="post" action="/logout" style="margin:0"><?php echo csrf_field(); ?><button class="btn sm">Sign out</button></form>
    </div>
    <div class="main__body">
      <?php if(session('status')): ?><div class="flash ok"><?php echo e(session('status')); ?></div><?php endif; ?>
      <?php if(session('error')): ?><div class="flash bad"><?php echo e(session('error')); ?></div><?php endif; ?>
      <?php if($errors->any()): ?><div class="flash bad"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div><?php echo e($e); ?></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div><?php endif; ?>
      <?php echo $__env->yieldContent('content'); ?>
    </div>
  </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/layouts/admin.blade.php ENDPATH**/ ?>