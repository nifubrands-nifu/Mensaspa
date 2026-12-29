<?php $__env->startSection('title','Open tickets'); ?>
<?php $__env->startSection('content'); ?>
<div class="pos-body">
  <div class="row between" style="margin-bottom:16px"><h1 class="display">Open tickets</h1><div class="row"><a class="btn" href="/pos">Menu</a><a class="btn primary" href="/pos/sale">New sale</a></div></div>
  <div id="list" class="cards"></div>
</div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?>
<script>
(async()=>{const r=await api('GET','/api/orders');const el=document.getElementById('list');
 el.innerHTML=r.orders.length?r.orders.map(o=>`<button class="tcard" onclick="location.href='/pos/sale?order=${o.id}'"><div class="row between"><b>${esc(o.label)}</b><span class="chip ${o.status==='held'?'chip-blue':'chip-ok'}">${o.status}</span></div><div class="muted" style="margin:6px 0">${esc(o.number)} · opened ${o.opened}${o.therapist?' · '+esc(o.therapist):''}</div><div class="row between"><span>${o.items} item(s)</span><b>${money(o.total_cents)}</b></div></button>`).join(''):'<div class="empty">No open tickets.</div>'})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.pos', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/pos/tickets.blade.php ENDPATH**/ ?>