<?php $__env->startSection('title','Till shift'); ?>
<?php $__env->startSection('content'); ?>
<div class="pos-body">
  <div class="row between" style="margin-bottom:16px"><h1 class="display">Till shift</h1><a class="btn" href="/pos">Menu</a></div>
  <?php if(!$shift): ?>
    <div class="card" style="max-width:520px"><h3>Open your shift</h3><p class="muted">Count the cash in the drawer and enter it as the opening float. Every payment, refund and cash movement is recorded against this shift.</p>
      <label class="f"><span>Opening float</span><input type="number" id="float" min="0" step="0.01" value="0" inputmode="decimal"></label>
      <button class="btn primary lg" id="openBtn">Open shift</button></div>
  <?php else: ?>
    <div class="stats">
      <div class="stat"><div class="label">Opened</div><div class="v" style="font-size:20px"><?php echo e($shift->opened_at->format('D H:i')); ?></div></div>
      <div class="stat"><div class="label">Opening float</div><div class="v"><?php echo e(money($summary['opening_float_cents'])); ?></div></div>
      <div class="stat"><div class="label">Sales taken</div><div class="v"><?php echo e(money($summary['sales_total_cents'])); ?></div></div>
      <div class="stat"><div class="label">Cash that should be in the drawer</div><div class="v"><?php echo e(money($summary['expected_cash_cents'])); ?></div></div>
    </div>
    <div class="cols">
      <div class="card"><h3>Sales by method</h3>
        <table class="t"><tbody><?php $__empty_1 = true; $__currentLoopData = $summary['sales_by_provider']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr><td><?php echo e(ucfirst($p)); ?></td><td><?php echo e($v['count']); ?></td><td class="r"><?php echo e(money($v['cents'])); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td class="muted">No payments yet.</td></tr><?php endif; ?></tbody></table>
        <dl class="kv" style="margin-top:14px"><dt>Cash sales</dt><dd><?php echo e(money($summary['cash_sales_cents'])); ?></dd><dt>Paid in</dt><dd><?php echo e(money($summary['deposits_cents'])); ?></dd><dt>Paid out (withdrawals, expenses, payouts)</dt><dd><?php echo e(money($summary['withdrawals_cents'])); ?></dd><dt>Cash refunds</dt><dd><?php echo e(money($summary['cash_refunds_cents'])); ?></dd><dt>Drawer opened without a sale</dt><dd><?php echo e($summary['no_sales']); ?></dd></dl>
        <?php if($summary['pending_payments']): ?><div class="flash bad" style="margin-top:12px"><?php echo e($summary['pending_payments']); ?> payment(s) still waiting for the client. Settle them before closing.</div><?php endif; ?>
      </div>
      <div>
        <div class="card" style="margin-bottom:16px"><h3>Cash in or out</h3>
          <label class="f"><span>Amount</span><input type="number" id="mvAmt" min="0" step="0.01" inputmode="decimal"></label>
          <label class="f"><span>Reason</span><input type="text" id="mvWhy" placeholder="Float top-up, bank drop, taxi fare..."></label>
          <div class="row"><button class="btn" data-mv="deposit">Paid in</button><button class="btn" data-mv="withdrawal">Paid out</button><?php if (\Illuminate\Support\Facades\Blade::check('perm', 'pos.no_sale')): ?><button class="btn" data-mv="no_sale">No sale</button><?php endif; ?></div>
          <?php $__currentLoopData = $movements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="row between muted" style="margin-top:8px"><span><?php echo e($m->created_at->format('H:i')); ?> <?php echo e(str_replace('_',' ',$m->type)); ?> · <?php echo e($m->reason); ?></span><b><?php echo e(money($m->amount_cents)); ?></b></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <div class="card"><h3>Close the shift</h3><p class="muted">Count the drawer. If it differs from the expected amount you must say why.</p>
          <label class="f"><span>Cash counted</span><input type="number" id="counted" min="0" step="0.01" inputmode="decimal"></label>
          <label class="f"><span>Note (needed if the count is off)</span><input type="text" id="closeNote"></label>
          <button class="btn danger block" id="closeBtn">Close shift</button></div>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?>
<script>
const go=()=>location.reload();
document.getElementById('openBtn')?.addEventListener('click',async()=>{try{await api('POST','/api/shift/open',{float:document.getElementById('float').value});go()}catch(e){}});
document.querySelectorAll('[data-mv]').forEach(b=>b.onclick=async()=>{try{await api('POST','/api/shift/movement',{type:b.dataset.mv,amount:mvAmt.value,reason:mvWhy.value});toast('Recorded.','ok');setTimeout(go,500)}catch(e){}});
document.getElementById('closeBtn')?.addEventListener('click',async()=>{
  if(!counted.value){toast('Enter the cash you counted.','bad');return}
  try{const r=await api('POST','/api/shift/close',{counted:counted.value,note:closeNote.value});const v=r.shift.variance_cents;
    modal({title:'Shift closed',body:`<div class="success"><div class="tick">✓</div><p>Expected ${money(r.shift.expected_cents)}, counted ${money(r.shift.counted_cents)}.</p><p><b style="color:${v===0?'var(--ok)':'var(--bad)'}">${v===0?'The drawer balances.':(v>0?'Over by ':'Short by ')+money(Math.abs(v))}</b></p></div>`,footer:'<a class="btn primary" href="/pos">Done</a>',onClose:()=>location.href='/pos'})}catch(e){}});
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.pos', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\resources\views/pos/shift.blade.php ENDPATH**/ ?>