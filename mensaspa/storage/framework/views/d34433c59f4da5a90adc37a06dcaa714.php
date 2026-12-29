<?php $__env->startSection('title','Rate your visit'); ?>
<?php $__env->startSection('body'); ?>
<div class="pub"><div class="pub__wrap"><header><img src="/brand/logo-horizontal-dark.png" alt="<?php echo e($spaName); ?>"></header>
<form method="post" class="card" id="fb"><?php echo csrf_field(); ?>
<h2 class="display">How was your visit<?php echo e($o->customer ? ', '.explode(' ',$o->customer->name)[0] : ''); ?>?</h2><p class="muted">Tap the stars. It takes a minute and helps us look after you and our team.</p>
<?php if($errors->any()): ?><div class="flash bad"><?php echo e($errors->first()); ?></div><?php endif; ?>
<div class="card tight"><b>Your visit overall</b><div class="stars" data-name="overall"></div><input type="hidden" name="overall" value="<?php echo e(old('overall')); ?>"></div>
<?php $__currentLoopData = $services; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="card tight"><b><?php echo e($s->name); ?></b><div class="stars" data-name="services[<?php echo e($s->id); ?>]"></div><input type="hidden" name="services[<?php echo e($s->id); ?>]"></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php $__currentLoopData = $staff; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="card tight"><b>Your therapist, <?php echo e($m->name); ?></b><div class="stars" data-name="staff[<?php echo e($m->id); ?>]"></div><input type="hidden" name="staff[<?php echo e($m->id); ?>]"><input name="staff_notes[<?php echo e($m->id); ?>]" placeholder="A word for <?php echo e(explode(' ',$m->name)[0]); ?> (optional)" maxlength="300" style="margin-top:6px"></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<label class="f"><span>Anything else you would like to tell us?</span><textarea name="comment" maxlength="1500"><?php echo e(old('comment')); ?></textarea></label>
<label class="check"><input type="checkbox" name="allow_contact" value="1"> You may contact me about my feedback</label>
<button class="btn primary lg block">Send my feedback</button></form></div></div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?><script>
document.querySelectorAll('.stars').forEach(w=>{const inp=w.nextElementSibling;for(let i=1;i<=5;i++){const b=document.createElement('button');b.type='button';b.textContent='★';b.onclick=()=>{inp.value=i;[...w.children].forEach((x,k)=>x.classList.toggle('on',k<i))};w.appendChild(b)}});
document.getElementById('fb').addEventListener('submit',e=>{if(!document.querySelector('[name=overall]').value){e.preventDefault();toast('Please give your visit a star rating.','bad')}});
</script><?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/front/feedback.blade.php ENDPATH**/ ?>