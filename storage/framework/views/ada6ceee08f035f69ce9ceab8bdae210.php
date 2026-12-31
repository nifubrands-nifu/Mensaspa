<?php $__env->startSection('heading', ($m ? 'Edit ' : 'Add ') . strtolower($r->singular())); ?>
<?php $__env->startSection('content'); ?>
<form method="post" enctype="multipart/form-data" action="<?php echo e($m ? route('admin.resource.update', [$slug, $m->id]) : route('admin.resource.store', $slug)); ?>" class="card" style="max-width:860px">
  <?php echo csrf_field(); ?> <?php if($m): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
  <?php if($r->help()): ?><p class="muted"><?php echo e($r->help()); ?></p><?php endif; ?>
  <div class="grid2">
  <?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php
      $name = $f['name']; $col = $f['column'] ?? $name; $type = $f['type'];
      $val = old($name);
      if ($type === 'multi_relation' && $val === null) {
    $val = $m ? $m->services()->pluck('services.id')->all() : [];
      }
      if ($val === null) {
        if ($m && empty($f['virtual'])) { $val = $m->{$col}; if ($type === 'money') $val = $val === null ? '' : number_format($val / 100, 2, '.', ''); }
        elseif ($m && !empty($f['virtual']) && $type === 'checkbox') { $val = $m->{$col} ?? false; }
        else { $val = $f['default'] ?? ($type === 'checkbox' ? false : ''); }
      }
      $wide = in_array($type, ['textarea', 'color']) || $name === 'description';
    ?>
    <div style="<?php echo e($wide ? 'grid-column:1/-1' : ''); ?>">
    <?php if($type === 'checkbox'): ?>
      <label class="check"><input type="checkbox" name="<?php echo e($name); ?>" value="1" <?php echo e($val ? 'checked' : ''); ?>> <?php echo e($f['label']); ?></label>
    <?php else: ?>
      <label class="f"><span><?php echo e($f['label']); ?></span>
      <?php if($type === 'textarea'): ?><textarea name="<?php echo e($name); ?>"><?php echo e($val); ?></textarea>
      <?php elseif($type === 'select'): ?><select name="<?php echo e($name); ?>"><?php $__currentLoopData = $f['options']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $lab): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php echo e((string)$val === (string)$k ? 'selected' : ''); ?>><?php echo e($lab); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
      <?php elseif($type === 'multi_relation'): ?>
        <?php $opts = ($f['model'])::query()->orderBy('name')->get(); $selected = collect($val)->map(fn($x)=>(string)$x)->all(); ?>
        <select name="<?php echo e($name); ?>[]" multiple size="7" style="min-height:150px"><?php $__currentLoopData = $opts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($o->id); ?>" <?php echo e(in_array((string)$o->id, $selected, true) ? 'selected' : ''); ?>><?php echo e($o->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
        <div class="help">Use Ctrl (Windows) or Command (Mac) to select multiple services.</div>
    <?php elseif($type === 'relation'): ?>
        <?php $opts = ($f['model'])::query(); foreach (($f['where'] ?? []) as $wk => $wv) $opts->where($wk, $wv); $opts = $opts->orderBy('name')->get(); ?>
        <select name="<?php echo e($name); ?>"><?php if(!empty($f['nullable'])): ?><option value="">None</option><?php endif; ?> <?php $__currentLoopData = $opts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($o->id); ?>" <?php echo e((string)$val === (string)$o->id ? 'selected' : ''); ?>><?php echo e($o->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
      <?php elseif($type === 'money'): ?><input type="number" step="0.01" min="0" name="<?php echo e($name); ?>" value="<?php echo e($val); ?>" inputmode="decimal">
      <?php elseif($type === 'color'): ?><input type="text" name="<?php echo e($name); ?>" value="<?php echo e($val); ?>" maxlength="9" style="max-width:140px"><div class="palette"><?php $__currentLoopData = ($f['palette'] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><button type="button" data-color="<?php echo e($c); ?>" style="background:<?php echo e($c); ?>" aria-label="<?php echo e($c); ?>"></button><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
      <?php elseif($type === 'file'): ?><input type="file" name="<?php echo e($name); ?>" accept="image/*,.pdf"><?php if($m && $m->{$col}): ?><div class="help"><a href="<?php echo e(asset('storage/'.$m->{$col})); ?>" target="_blank">Current file</a></div><?php endif; ?>
      <?php elseif($type === 'number'): ?><input type="number" name="<?php echo e($name); ?>" value="<?php echo e($val); ?>" step="<?php echo e($f['step'] ?? 1); ?>">
      <?php else: ?><input type="<?php echo e($type); ?>" name="<?php echo e($name); ?>" value="<?php echo e($type === 'password' ? '' : $val); ?>" autocomplete="<?php echo e($f['autocomplete'] ?? 'off'); ?>">
      <?php endif; ?>
      <?php if(!empty($f['help'])): ?><div class="help"><?php echo e($f['help']); ?></div><?php endif; ?>
      <?php $__errorArgs = [$name];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
      </label>
    <?php endif; ?>
    </div>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  </div>
  <div class="row" style="margin-top:8px"><button class="btn primary lg">Save</button><a class="btn" href="<?php echo e(route('admin.resource.index', $slug)); ?>">Cancel</a>
    <?php if($m): ?><span style="flex:1"></span>
    <button class="btn danger" form="delForm" data-confirm="Remove this <?php echo e(strtolower($r->singular())); ?>?">Remove</button><?php endif; ?></div>
</form>
<?php if($m): ?><form id="delForm" method="post" action="<?php echo e(route('admin.resource.destroy', [$slug, $m->id])); ?>"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?></form><?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/admin/resource/form.blade.php ENDPATH**/ ?>