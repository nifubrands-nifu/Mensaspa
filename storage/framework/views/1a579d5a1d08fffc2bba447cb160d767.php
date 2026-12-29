<?php $__env->startSection('title','Gift cards'); ?>
<?php $__env->startSection('heading','Gift cards'); ?>
<?php $__env->startSection('content'); ?>
<div class="panel">
  <div class="panel__head"><div><h2>Gift card requests and issued cards</h2><p class="muted">Confirm payment only after verifying the payment in your provider or cash records.</p></div></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Code</th><th>Buyer</th><th>Recipient</th><th>Value</th><th>Status</th><th>Created</th><th>Payment confirmation</th></tr></thead>
    <tbody>
    <?php $__empty_1 = true; $__currentLoopData = $cards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $card): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
      <tr>
        <td><strong><?php echo e($card->code); ?></strong></td>
        <td><?php echo e($card->buyer?->name ?? '—'); ?></td>
        <td><?php echo e($card->recipient_name); ?><small class="muted" style="display:block"><?php echo e($card->recipient_phone); ?></small></td>
        <td><?php echo e(money($card->initial_value_cents)); ?></td>
        <td><span class="badge"><?php echo e(str_replace('_',' ',ucfirst($card->status))); ?></span></td>
        <td><?php echo e($card->created_at->format('d M Y H:i')); ?></td>
        <td>
          <?php if($card->status === 'pending_payment'): ?>
          <form method="post" action="<?php echo e(route('admin.gift-cards.confirm-payment',$card)); ?>" style="display:grid;gap:6px;min-width:210px"><?php echo csrf_field(); ?>
            <select name="payment_provider" required><option value="mpesa">M-Pesa</option><option value="cash">Cash</option><option value="card">Card</option><option value="bank">Bank</option><option value="other">Other</option></select>
            <input name="payment_reference" placeholder="Payment reference" required maxlength="120">
            <button class="btn sm primary" type="submit">Confirm payment & activate</button>
          </form>
          <?php else: ?>
            <small class="muted"><?php echo e($card->payment_provider); ?> · <?php echo e($card->payment_reference); ?></small>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?> <tr><td colspan="7" class="muted">No gift cards yet.</td></tr> <?php endif; ?>
    </tbody>
  </table></div>
  <?php echo e($cards->links()); ?>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/admin/gift-cards.blade.php ENDPATH**/ ?>