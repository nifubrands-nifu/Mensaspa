<?php $__env->startSection('heading','Clock in and out'); ?>
<?php $__env->startSection('actions'); ?><a class="btn" href="/clock" target="_blank">Open the clock screen</a><button class="btn primary" id="addAtt">Add or correct a record</button><?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
<form class="toolbar" method="get"><input type="date" name="from" value="<?php echo e($from->toDateString()); ?>" style="width:auto"><input type="date" name="to" value="<?php echo e($to->toDateString()); ?>" style="width:auto">
<select name="staff" style="width:auto"><option value="">Everyone</option><?php $__currentLoopData = $staff; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($s->id); ?>" <?php echo e($sel == $s->id ? 'selected' : ''); ?>><?php echo e($s->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select><button class="btn sm navy">Show</button></form>
<div class="tablewrap"><table class="t"><thead><tr><th>Staff</th><th>In</th><th>Out</th><th>Hours</th><th>How</th><th>Note</th><th></th></tr></thead><tbody>
<?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr><td><?php echo e($a->staff?->name); ?></td><td><?php echo e($a->clock_in_at->format('D d M H:i')); ?></td><td><?php echo $a->clock_out_at ? $a->clock_out_at->format('H:i') : '<span class="chip chip-ok">On shift</span>'; ?></td><td><?php echo e(round($a->minutes()/60,2)); ?></td><td><?php echo e($a->method); ?></td><td class="muted"><?php echo e($a->note); ?></td>
<td class="r"><button class="btn sm" data-edit="<?php echo e(json_encode(['id'=>$a->id,'staff_id'=>$a->staff_id,'in'=>$a->clock_in_at->format('Y-m-d\TH:i'),'out'=>$a->clock_out_at?->format('Y-m-d\TH:i')])); ?>">Correct</button></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="7" class="empty">No records.</td></tr><?php endif; ?></tbody></table></div>
<?php echo e($rows->links()); ?>

<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?>
<script>
const staff=<?php echo json_encode($staff->map(fn($s)=>['id'=>$s->id, 'name'=>$s->name]), 512) ?>;
function form(d){d=d||{};const m=modal({title:d.id?'Correct record':'Add a record',body:`<form method="post" id="af"><?php echo csrf_field(); ?>${d.id?`<input type="hidden" name="id" value="${d.id}">`:''}
<label class="f"><span>Staff</span><select name="staff_id">${staff.map(s=>`<option value="${s.id}" ${s.id==d.staff_id?'selected':''}>${esc(s.name)}</option>`).join('')}</select></label>
<div class="grid2"><label class="f"><span>In</span><input type="datetime-local" name="clock_in_at" value="${d.in||''}" required></label><label class="f"><span>Out</span><input type="datetime-local" name="clock_out_at" value="${d.out||''}"></label></div>
<label class="f"><span>Why is it being changed? (kept on record)</span><input name="note" required></label></form>`,footer:'<button class="btn primary" id="afs">Save</button>'});
$('#afs',m.el).onclick=()=>{const f=$('#af',m.el);f.reportValidity()&&f.submit()}}
document.getElementById('addAtt').onclick=()=>form();
document.querySelectorAll('[data-edit]').forEach(b=>b.onclick=()=>{const d=JSON.parse(b.dataset.edit);form(d)});
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/admin/staff/attendance.blade.php ENDPATH**/ ?>