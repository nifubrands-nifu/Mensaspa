<?php $__env->startSection('title','My Wallet'); ?>
<?php $__env->startSection('body'); ?>
<?php ($brand = setting('business_name','MensaSpa')); ?>
<?php ($walletPrimary = setting('wallet_brand_color','#072d59')); ?>
<?php ($walletAccent = setting('wallet_accent_color','#fd6e88')); ?>
<?php ($walletBackground = setting('wallet_background_color','#f4f6f8')); ?>
<?php ($walletLogo = brand_image_url(setting('wallet_brand_logo') ?: setting('spa_logo') ?: setting('booking_brand_logo'), '/brand/logo-horizontal-dark.png')); ?>
<div style="min-height:100vh;background:<?php echo e($walletBackground); ?>;padding:18px 14px 48px">
  <main style="max-width:760px;margin:auto">
    <header style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 4px 22px">
      <img src="<?php echo e($walletLogo); ?>" alt="<?php echo e($brand); ?>" style="max-width:175px;max-height:58px;object-fit:contain">
      <span style="font-size:12px;background:#e1f4ec;color:#166534;padding:7px 12px;border-radius:30px;font-weight:700">LOYALTY MEMBER</span>
    </header>
    <?php if(session('status')): ?><div style="padding:13px;background:#e8f5ee;color:#166534;border-radius:12px;margin-bottom:14px"><?php echo e(session('status')); ?></div><?php endif; ?>
    <?php if($errors->any()): ?><div style="padding:13px;background:#fff1f2;color:#9f1239;border-radius:12px;margin-bottom:14px"><?php echo e($errors->first()); ?></div><?php endif; ?>
    <section style="background:linear-gradient(135deg,<?php echo e($walletPrimary); ?>,<?php echo e($walletAccent); ?>);color:white;border-radius:24px;padding:25px;box-shadow:0 12px 35px #072d5928;position:relative;overflow:hidden">
      <?php if(setting('wallet_banner_image')): ?><img src="<?php echo e(brand_image_url(setting('wallet_banner_image'))); ?>" alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.18;border-radius:24px"><?php endif; ?>
      <div style="position:relative;z-index:1"><div style="font-size:13px;opacity:.8">WELCOME BACK</div>
      <h1 style="font-size:27px;margin:7px 0 24px"><?php echo e($customer->name); ?></h1>
      <div style="font-size:12px;opacity:.75">YOUR LOYALTY POINTS</div>
      <div style="font-size:42px;font-weight:800;letter-spacing:-1px"><?php echo e(number_format($customer->points_balance)); ?></div>
      <div style="display:flex;justify-content:space-between;gap:10px;margin-top:16px;padding-top:15px;border-top:1px solid #ffffff35;font-size:13px">
        <span><?php echo e($customer->tier?->name ?? 'Loyalty member'); ?></span><span><?php echo e($customer->visits); ?> visits</span>
      </div></div>
    </section>
    <nav style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:16px 0">
      <a href="<?php echo e($bookingUrl); ?>" style="text-decoration:none;background:white;border-radius:16px;padding:18px;color:<?php echo e($walletPrimary); ?>;font-weight:750">📅 Book online <small style="display:block;color:#64748b;font-weight:400;margin-top:5px">Reserve your next visit</small></a>
      <a href="#giftcards" style="text-decoration:none;background:white;border-radius:16px;padding:18px;color:<?php echo e($walletPrimary); ?>;font-weight:750">🎁 Gift cards <small style="display:block;color:#64748b;font-weight:400;margin-top:5px">View and send gifts</small></a>
      <a href="#points" style="text-decoration:none;background:white;border-radius:16px;padding:18px;color:<?php echo e($walletPrimary); ?>;font-weight:750">⭐ Points history <small style="display:block;color:#64748b;font-weight:400;margin-top:5px">See how you earned points</small></a>
      <a href="#reviews" style="text-decoration:none;background:white;border-radius:16px;padding:18px;color:<?php echo e($walletPrimary); ?>;font-weight:750">💬 Leave a review <small style="display:block;color:#64748b;font-weight:400;margin-top:5px">Review a recent visit</small></a>
    </nav>
    <section id="points" style="background:white;border-radius:18px;padding:20px;margin:14px 0">
      <h2 style="font-size:19px;margin:0 0 14px">Points activity</h2>
      <?php $__empty_1 = true; $__currentLoopData = $customer->loyaltyTransactions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tx): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <div style="display:flex;justify-content:space-between;gap:14px;padding:12px 0;border-bottom:1px solid #edf0f3">
          <div><strong style="display:block;font-size:14px"><?php echo e($tx->note ?: ucfirst($tx->type)); ?></strong><small style="color:#64748b"><?php echo e($tx->created_at->format('d M Y, H:i')); ?> · <?php echo e(ucfirst($tx->type)); ?></small></div>
          <div style="text-align:right;white-space:nowrap"><strong style="color:<?php echo e($tx->points >= 0 ? '#15803d' : '#b91c1c'); ?>"><?php echo e($tx->points > 0 ? '+' : ''); ?><?php echo e(number_format($tx->points)); ?></strong><small style="display:block;color:#64748b">Balance <?php echo e(number_format($tx->balance_after)); ?></small></div>
        </div>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?> <p style="color:#64748b">Your points activity will appear here after your first qualifying visit.</p> <?php endif; ?>
    </section>
    <section id="giftcards" style="background:white;border-radius:18px;padding:20px;margin:14px 0">
      <h2 style="font-size:19px;margin:0 0 12px">Gift cards received</h2>
      <?php $__empty_1 = true; $__currentLoopData = $customer->giftCardsReceived->where('status','active'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $card): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <div style="position:relative;overflow:hidden;background:<?php echo e(setting('gift_card_brand_color','#072d59')); ?>;color:<?php echo e(setting('gift_card_text_color','#ffffff')); ?>;border:1px solid <?php echo e(setting('gift_card_accent_color','#fd6e88')); ?>;border-radius:14px;padding:15px;margin:10px 0">
          <?php if(setting('gift_card_background_image')): ?><img src="<?php echo e(brand_image_url(setting('gift_card_background_image'))); ?>" alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.3"><?php endif; ?>
          <div style="position:relative;z-index:1">
          <?php if(setting('gift_card_brand_logo')): ?><img src="<?php echo e(brand_image_url(setting('gift_card_brand_logo'))); ?>" alt="<?php echo e($brand); ?>" style="max-width:130px;max-height:42px;object-fit:contain"><?php endif; ?>
          <strong style="display:block;margin-top:8px"><?php echo e(setting('gift_card_title',$brand.' Gift Card')); ?></strong>
          <?php if(setting('gift_card_message')): ?><div style="color:<?php echo e(setting('gift_card_accent_color','#fd6e88')); ?>;font-size:12px"><?php echo e(setting('gift_card_message')); ?></div><?php endif; ?><div style="font-size:25px;font-weight:800;margin:7px 0"><?php echo e(money($card->balance_cents)); ?></div>
          <div style="font-size:13px;color:#64748b">Code: <?php echo e($card->code); ?></div>
          <?php if($card->expires_at): ?><small>Expires <?php echo e($card->expires_at->format('d M Y')); ?></small><?php endif; ?>
          </div>
        </div>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?> <p style="color:#64748b">Gift cards assigned to your customer account will appear here.</p> <?php endif; ?>
      <?php if($customer->giftCardsPurchased->isNotEmpty()): ?>
        <h3 style="font-size:16px;margin:18px 0 8px">Gift cards you sent</h3>
        <?php $__currentLoopData = $customer->giftCardsPurchased; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sent): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <div style="padding:10px 0;border-bottom:1px solid #edf0f3;display:flex;justify-content:space-between;gap:12px">
            <span><strong><?php echo e($sent->recipient_name); ?></strong><small style="display:block;color:#64748b"><?php echo e($sent->recipient_phone); ?> · <?php echo e($sent->code); ?></small></span>
            <span style="font-size:12px;color:#64748b"><?php echo e(str_replace('_',' ',ucfirst($sent->status))); ?></span>
          </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
      <?php endif; ?>
      <h3 style="font-size:16px;margin:22px 0 8px">Send someone a gift</h3>
      <p style="font-size:13px;color:#64748b">Enter the recipient's phone number. The recipient must already be registered as a customer in Back Office.</p>
      <form method="post" action="<?php echo e(url('/wallet/'.request()->route('token').'/gift-cards')); ?>" style="display:grid;gap:10px"><?php echo csrf_field(); ?>
        <input name="recipient_name" placeholder="Recipient name" required maxlength="120" style="padding:12px;border:1px solid #cbd5e1;border-radius:10px">
        <input name="recipient_phone" placeholder="Recipient phone number" required style="padding:12px;border:1px solid #cbd5e1;border-radius:10px">
        <input name="amount" type="number" min="100" max="100000" step="1" placeholder="Gift value (KES)" required style="padding:12px;border:1px solid #cbd5e1;border-radius:10px">
        <textarea name="message" placeholder="Personal message (optional)" maxlength="500" style="padding:12px;border:1px solid #cbd5e1;border-radius:10px"></textarea>
        <button style="padding:13px;border:0;border-radius:10px;background:#072d59;color:white;font-weight:700">Continue gift card request</button>
      </form>
      <p style="font-size:11px;color:#64748b;margin-top:10px">Gift cards remain pending until payment is confirmed by the business.</p>
    </section>
    <section id="reviews" style="background:white;border-radius:18px;padding:20px;margin:14px 0">
      <h2 style="font-size:19px;margin:0 0 12px">Review a recent visit</h2>
      <?php $__empty_1 = true; $__currentLoopData = $orders->whereNotNull('feedback_token'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid #edf0f3">
          <span><strong><?php echo e($order->number); ?></strong><small style="display:block;color:#64748b"><?php echo e($order->closed_at?->format('d M Y')); ?></small></span>
          <a href="<?php echo e($order->feedbackUrl()); ?>" style="color:#072d59;font-weight:700">Leave review →</a>
        </div>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?> <p style="color:#64748b">Your completed visits with available feedback links will appear here.</p> <?php endif; ?>
    </section>
    <section style="background:white;border-radius:18px;padding:20px;margin:14px 0">
      <h2 style="font-size:19px;margin:0 0 12px">Upcoming bookings</h2>
      <?php $__empty_1 = true; $__currentLoopData = $appointments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $appointment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <div style="padding:10px 0;border-bottom:1px solid #edf0f3"><strong><?php echo e($appointment->starts_at->format('D, d M Y · H:i')); ?></strong><small style="display:block;color:#64748b">Booking <?php echo e($appointment->ref); ?> · <?php echo e(ucfirst($appointment->status)); ?></small></div>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?> <p style="color:#64748b">You have no upcoming bookings.</p> <?php endif; ?>
    </section>
    <footer style="text-align:center;color:#64748b;font-size:12px;padding:20px">Your <?php echo e($brand); ?> customer wallet · Your personal customer wallet</footer>
  </main>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.base', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/wallet/home.blade.php ENDPATH**/ ?>