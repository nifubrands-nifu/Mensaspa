<?php $__env->startSection('title','Display'); ?>
<?php $__env->startSection('bodyclass','display-body'); ?>
<?php $__env->startSection('body'); ?>
<div style="min-height:100vh;background:var(--navy-950);color:#fff;padding:26px">
  <div class="row between" style="margin-bottom:12px"><img src="/brand/logo-horizontal-dark.png" style="height:38px" alt=""><div class="display" id="clock" style="font-size:30px"></div></div>
  <?php if($what === 'leaderboard'): ?><div id="lb" data-dark="1"></div><?php else: ?><div id="board" class="board" style="color:var(--ink-900)"></div><?php endif; ?>
</div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?>
<script>setInterval(()=>document.getElementById('clock').textContent=new Date().toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'}),1000);</script>
<?php if($what === 'leaderboard'): ?><script>window.LB={url:'/display/data/leaderboard',rotate:true,dark:true};</script><script src="/js/leaderboard.js"></script>
<?php else: ?><script>window.LIVE={url:'/display/data/rooms',readonly:true};</script><script src="/js/live.js"></script><?php endif; ?>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\resources\views/display/show.blade.php ENDPATH**/ ?>