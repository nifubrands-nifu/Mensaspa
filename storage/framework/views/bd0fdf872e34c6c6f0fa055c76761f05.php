<?php $__env->startSection('body'); ?>
<div class="pos-page">
  <div class="topbar">
    <a class="topbar__brand" href="/pos"><img src="/brand/logo-horizontal-dark.png" alt="MensaSpa"></a>
    <span class="grow"></span>
    <?php echo $__env->yieldContent('topextra'); ?>
    <span class="who"><?php echo e(auth()->user()->name); ?></span>
    <?php if (\Illuminate\Support\Facades\Blade::check('perm', 'reports.view')): ?><a href="/admin">Back office</a><?php endif; ?>
    <form method="post" action="/logout" style="margin:0"><?php echo csrf_field(); ?><button class="linkbtn" style="color:var(--sage-500)">Lock</button></form>
  </div>
  <?php echo $__env->yieldContent('content'); ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/layouts/pos.blade.php ENDPATH**/ ?>