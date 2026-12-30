<?php $__env->startSection('heading','Customer wallet & gift card designer'); ?>
<?php $__env->startSection('content'); ?>
<div style="max-width:1100px;display:grid;gap:16px">
  <section class="pcard"><header><h3>Customer wallet branding</h3><p class="muted">Control the customer-facing wallet colours, logo and banner independently from the staff portal.</p></header>
    <div class="grid2">
      <?php $__currentLoopData = [['wallet_logo','Wallet logo','wallet_brand_logo'],['wallet_banner','Wallet banner / hero image','wallet_banner_image']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$target,$label,$key]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <div><b><?php echo e($label); ?></b><?php if(setting($key)): ?><p><img src="<?php echo e(brand_image_url(setting($key))); ?>" style="max-width:100%;max-height:130px;object-fit:contain"></p><?php endif; ?>
        <form method="post" enctype="multipart/form-data" action="<?php echo e(route('admin.customer-experience-branding.upload')); ?>"><?php echo csrf_field(); ?><input type="hidden" name="target" value="<?php echo e($target); ?>"><input type="file" name="asset" accept="image/png,image/jpeg,image/webp" required><button class="btn">Upload image</button></form>
        <?php if(setting($key)): ?><form method="post" action="<?php echo e(route('admin.customer-experience-branding.remove')); ?>"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><input type="hidden" name="target" value="<?php echo e($target); ?>"><button class="btn danger">Remove</button></form><?php endif; ?>
      </div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
  </section>
  <section class="pcard"><header><h3>Gift card designer</h3><p class="muted">Set the gift card face, colours and artwork. Changes apply to customer wallet gift cards and the gift card design preview.</p></header>
    <div class="grid2">
      <?php $__currentLoopData = [['gift_card_logo','Gift card logo','gift_card_brand_logo'],['gift_card_image','Gift card artwork / background','gift_card_background_image']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$target,$label,$key]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <div><b><?php echo e($label); ?></b><?php if(setting($key)): ?><p><img src="<?php echo e(brand_image_url(setting($key))); ?>" style="max-width:100%;max-height:130px;object-fit:contain"></p><?php endif; ?>
        <form method="post" enctype="multipart/form-data" action="<?php echo e(route('admin.customer-experience-branding.upload')); ?>"><?php echo csrf_field(); ?><input type="hidden" name="target" value="<?php echo e($target); ?>"><input type="file" name="asset" accept="image/png,image/jpeg,image/webp" required><button class="btn">Upload image</button></form>
        <?php if(setting($key)): ?><form method="post" action="<?php echo e(route('admin.customer-experience-branding.remove')); ?>"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><input type="hidden" name="target" value="<?php echo e($target); ?>"><button class="btn danger">Remove</button></form><?php endif; ?>
      </div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <form method="post" action="<?php echo e(route('admin.customer-experience-branding.save')); ?>"><?php echo csrf_field(); ?>
      <h4>Wallet and gift card colours</h4><div class="grid2">
        <?php $__currentLoopData = [['wallet_brand_color','Wallet primary colour','#072d59'],['wallet_accent_color','Wallet accent colour','#fd6e88'],['wallet_background_color','Wallet page background','#f4f6f8'],['gift_card_brand_color','Gift card primary colour','#072d59'],['gift_card_accent_color','Gift card accent colour','#fd6e88'],['gift_card_text_color','Gift card text colour','#ffffff']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$key,$label,$default]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <label class="f"><span><?php echo e($label); ?></span><input type="color" name="<?php echo e($key); ?>" value="<?php echo e(setting($key,$default)); ?>"></label>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <label class="f"><span>Gift card heading</span><input name="gift_card_title" maxlength="80" value="<?php echo e(setting('gift_card_title',setting('business_name','MensaSpa').' Gift Card')); ?>"></label>
        <label class="f"><span>Gift card message</span><input name="gift_card_message" maxlength="180" value="<?php echo e(setting('gift_card_message','A little time just for you.')); ?>"></label>
      </div><button class="btn primary lg">Save customer branding</button>
    </form>
    <div style="margin-top:20px"><h4>Live gift card preview</h4><div style="width:min(100%,460px);min-height:220px;border-radius:20px;padding:22px;color:<?php echo e(setting('gift_card_text_color','#ffffff')); ?>;background:<?php echo e(setting('gift_card_brand_color','#072d59')); ?>;position:relative;overflow:hidden">
      <?php if(setting('gift_card_background_image')): ?><img src="<?php echo e(brand_image_url(setting('gift_card_background_image'))); ?>" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.35"><?php endif; ?>
      <div style="position:relative;z-index:1"><?php if(setting('gift_card_brand_logo')): ?><img src="<?php echo e(brand_image_url(setting('gift_card_brand_logo'))); ?>" style="max-width:130px;max-height:45px;object-fit:contain"><?php endif; ?>
      <div style="font-size:24px;font-weight:800;margin-top:28px"><?php echo e(setting('gift_card_title',setting('business_name','MensaSpa').' Gift Card')); ?></div><div style="margin-top:8px;color:<?php echo e(setting('gift_card_accent_color','#fd6e88')); ?>"><?php echo e(setting('gift_card_message','A little time just for you.')); ?></div><div style="margin-top:24px;font-size:12px;letter-spacing:2px">A GIFT OF WELLNESS</div></div>
    </div></div>
  </section>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/admin/customer-experience-branding.blade.php ENDPATH**/ ?>