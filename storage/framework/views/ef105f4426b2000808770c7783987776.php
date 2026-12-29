<?php $__env->startSection('title','Thank you'); ?>
<?php $__env->startSection('body'); ?>
<div class="pub"><div class="pub__wrap"><header><img src="<?php echo e(brand_image_url(setting('feedback_brand_logo') ?: setting('spa_logo'), '/brand/logo-horizontal-dark.png')); ?>" alt="<?php echo e(setting('business_name', 'Spa')); ?>"></header><div class="card success"><div class="tick">✓</div><h2 class="display">Thank you</h2><p>Your feedback has been shared with the team.</p>
<?php if($fb->overall >= 4 && $link): ?><p>Glad you enjoyed it! Would you share that with others?</p><a class="btn primary lg" href="<?php echo e($link); ?>">Leave a public review</a><?php elseif($fb->overall <= 3): ?><p>We are sorry we missed the mark. A manager will look at what you wrote.</p><?php endif; ?><p style="margin-top:16px"><a href="/book">Book your next visit</a></p></div></div></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/front/feedback-thanks.blade.php ENDPATH**/ ?>