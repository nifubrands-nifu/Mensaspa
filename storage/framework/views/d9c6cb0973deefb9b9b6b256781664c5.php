<?php $__env->startSection('heading', $po->exists ? 'Edit '.$po->number : 'New purchase order'); ?>
<?php $__env->startSection('content'); ?>
<form method="post" action="<?php echo e($po->exists ? route('admin.purchasing.update',$po) : route('admin.purchasing.store')); ?>" class="card" style="max-width:980px"><?php echo csrf_field(); ?> <?php if($po->exists): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
<div class="grid3"><label class="f"><span>Supplier</span><select name="supplier_id" required><option value="">Choose...</option><?php $__currentLoopData = $suppliers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($s->id); ?>" <?php echo e(old('supplier_id',$po->supplier_id)==$s->id?'selected':''); ?>><?php echo e($s->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
<label class="f"><span>Order date</span><input type="date" name="ordered_on" value="<?php echo e(old('ordered_on',optional($po->ordered_on)->toDateString() ?? today()->toDateString())); ?>"></label><label class="f"><span>Needed by</span><input type="date" name="expected_on" value="<?php echo e(old('expected_on',optional($po->expected_on)->toDateString())); ?>"></label></div>
<div class="tablewrap"><table class="t"><thead><tr><th>Product</th><th>Quantity</th><th>Unit cost</th><th>Tax %</th><th></th></tr></thead><tbody id="rows"></tbody></table></div>
<button class="btn sm" type="button" id="more" style="margin:10px 0">+ Add a product</button>
<div class="grid2"><label class="f"><span>Your reference</span><input name="reference" value="<?php echo e(old('reference',$po->reference)); ?>"></label><label class="f"><span>Notes for the supplier</span><input name="notes" value="<?php echo e(old('notes',$po->notes)); ?>"></label></div>
<div class="row"><button class="btn" name="action" value="draft">Save draft</button><button class="btn primary lg" name="action" value="submit">Save and submit</button></div></form>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?>
<script>
const prods=<?php echo json_encode($products->map(fn($p)=>['id'=>$p->id, 'name'=>$p->name.' ('.$p->unit.')', 'cost'=>$p->cost_cents/100])) ?>;
const start=<?php echo json_encode(old('lines') ? array_values(old('lines')) : $lines->values(), 15, 512) ?>;
let n=0;const body=document.getElementById('rows');
function add(l){l=l||{};const i=n++;body.insertAdjacentHTML('beforeend',`<tr><td><select name="lines[${i}][product_id]" class="ps"><option value="">Choose...</option>${prods.map(p=>`<option value="${p.id}" data-c="${p.cost}" ${p.id==l.product_id?'selected':''}>${esc(p.name)}</option>`).join('')}</select></td><td><input type="number" step="0.001" name="lines[${i}][qty]" value="${l.qty||''}" style="width:110px"></td><td><input type="number" step="0.01" name="lines[${i}][unit_cost]" value="${l.unit_cost??''}" style="width:120px"></td><td><input type="number" step="0.01" name="lines[${i}][tax_rate]" value="${l.tax_rate||0}" style="width:80px"></td><td><button type="button" class="btn sm danger" onclick="this.closest('tr').remove()">×</button></td></tr>`)}
document.getElementById('more').onclick=()=>add();(start.length?start:[{}]).forEach(add);
body.addEventListener('change',e=>{if(e.target.classList.contains('ps')){const o=e.target.selectedOptions[0];const c=e.target.closest('tr').querySelector('[name$="[unit_cost]"]');if(!c.value)c.value=o.dataset.c||''}});
</script><?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\resources\views/admin/purchasing/form.blade.php ENDPATH**/ ?>