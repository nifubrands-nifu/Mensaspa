<?php $__env->startSection('title','Sale'); ?>
<?php $__env->startSection('bodyclass','sale-body'); ?>
<?php $__env->startSection('body'); ?>
<div class="sale">
  <section class="ticket" aria-label="Ticket">
    <div class="ticket__head">
      <a class="menu" href="/pos"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M4 7h16M4 12h16M4 17h16"/></svg>MensaSpa</a>
      <button class="cust" id="custBtn" type="button"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></svg><span id="custName">Add client</span></button>
    </div>
    <div class="ticket__status" id="tStatus"><span>Open</span><span>Unpaid</span></div>
    <div class="ticket__meta" id="tMeta"></div>
    <div class="ticket__lines" id="tLines"></div>
    <div class="ticket__tot" id="tTot"></div>
    <div class="ticket__tools">
      <button id="bDisc" type="button"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 5L5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/></svg>Discount</button>
      <button id="bTip" type="button"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-7-4.5-9-9a5 5 0 019-3 5 5 0 019 3c-2 4.5-9 9-9 9z"/></svg>Tip</button>
      <button id="bAppt" type="button"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>Booking</button>
      <button id="bMore" type="button"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/></svg>More</button>
    </div>
  </section>
  <section class="menu-pane">
    <div class="menu-pane__bar">
      <span class="crumb" id="crumb">Top</span>
      <input type="search" id="search" placeholder="Search services and products" autocomplete="off">
      <div class="vt"><button id="vGrid" type="button" title="Tiles">▦</button><button id="vList" type="button" title="List">☰</button></div>
    </div>
    <div id="tiles" class="tiles"></div>
    <div class="sale-actions"><button class="hold" id="aHold" type="button">Hold</button><button class="prn" id="aPrint" type="button">Print</button><button class="chg" id="aCharge" type="button">Charge</button></div>
  </section>
</div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?>
<script>window.ORDER_ID=<?php echo e($orderId ?? 'null'); ?>;</script>
<script src="/js/sale.js"></script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/pos/sale.blade.php ENDPATH**/ ?>