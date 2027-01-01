<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
<title><?php echo $__env->yieldContent('title', 'MensaSpa'); ?> · <?php echo e($spaName ?? 'MensaSpa'); ?></title>
<link rel="icon" href="/favicon.ico">
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#072D59">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?php echo e(asset('css/spa.css')); ?>?v=<?php echo e(filemtime(public_path('css/spa.css'))); ?>">
<?php echo $__env->yieldPushContent('head'); ?>
</head>
<body class="<?php echo $__env->yieldContent('bodyclass'); ?>">
<?php echo $__env->yieldContent('body'); ?>
<div id="toasts" aria-live="polite"></div>
<?php if(auth()->guard()->check()): ?><script>window.IDLE_MIN=<?php echo e((int) setting('idle_lock_minutes', 15)); ?>;</script><?php endif; ?>
<script src="/js/core.js"></script>
<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/layouts/base.blade.php ENDPATH**/ ?>