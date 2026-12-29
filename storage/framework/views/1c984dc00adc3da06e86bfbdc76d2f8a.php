<?php $__env->startSection('title','Clients'); ?>
<?php $__env->startSection('content'); ?>
<div class="pos-body">
  <div class="row between" style="margin-bottom:16px"><h1 class="display">Clients</h1><div class="row"><a class="btn" href="/pos">Menu</a><button class="btn primary" id="newC">Add client</button></div></div>
  <input type="search" id="q" placeholder="Search by name, phone, email or card number" style="margin-bottom:14px">
  <div id="list" class="cards"></div>
</div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?>
<script src="/js/clients.js"></script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.pos', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/pos/clients.blade.php ENDPATH**/ ?>