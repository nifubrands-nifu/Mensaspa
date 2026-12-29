<?php $__env->startSection('heading','Printer device management'); ?>
<?php $__env->startSection('content'); ?>
<div class="pcard"><header><h3>Add or update a printer</h3><p class="muted">ESC/POS TCP is directly dispatched by the Laravel server. Browser/PDF output uses the workstation. Windows, USB and serial require a trusted local workstation bridge (Windows or macOS).</p></header>
<form method="post" action="<?php echo e(route('admin.devices.printers.store')); ?>"><?php echo csrf_field(); ?> <?php if($editing): ?><input type="hidden" name="id" value="<?php echo e($editing->id); ?>"><?php endif; ?><div class="grid2">
<label class="f"><span>Device name</span><input name="name" required placeholder="Front desk receipt printer" value="<?php echo e(old('name',$editing?->name)); ?>"></label><label class="f"><span>Unique device ID (optional)</span><input name="device_uid" placeholder="Auto-generated if blank" value="<?php echo e(old('device_uid',$editing?->device_uid)); ?>"></label>
<label class="f"><span>Driver</span><select name="driver" id="printerDriver"><?php $__currentLoopData = $drivers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(old('driver',$editing?->driver)===$k): echo 'selected'; endif; ?>><?php echo e($v); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
<label class="f"><span>Category</span><select name="category"><?php $__currentLoopData = ['receipt'=>'Receipt printer','pos'=>'POS printer','front_desk'=>'Front desk','cashier'=>'Cashier','treatment'=>'Treatment room','kitchen'=>'Kitchen / service','label'=>'Label printer','report'=>'Report printer']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(old('category',$editing?->category)===$k): echo 'selected'; endif; ?>><?php echo e($v); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
<div id="networkFields" class="grid2" style="grid-column:1/-1"><label class="f"><span>Printer IP / hostname</span><input name="host" placeholder="192.168.1.50" value="<?php echo e(old('host',$editing?->configuration['host'] ?? null)); ?>"></label><label class="f"><span>TCP port</span><input type="number" name="port" value="<?php echo e(old('port',$editing?->configuration['port'] ?? 9100)); ?>" min="1" max="65535"></label><label class="check"><input type="checkbox" name="cut" value="1" <?php if(old('cut',$editing?->configuration['cut'] ?? false)): echo 'checked'; endif; ?>> Cut paper after printing (if supported)</label></div>
<div id="localPrinterFields" style="grid-column:1/-1;display:none" data-current="<?php echo e(old('printer_name',$editing?->configuration['printer_name'] ?? '')); ?>">
  <label class="f"><span>Installed workstation printer</span><select name="printer_name" id="localPrinterName"><option value="">Discover printers on this workstation…</option></select></label>
  <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><button type="button" class="btn" id="discoverLocalPrinters">Discover installed printers</button><span class="muted" id="localPrinterStatus">Start the MensaSpa local printer bridge on this workstation first.</span></div>
</div>
<label class="f"><span>Location / branch</span><input name="location" value="<?php echo e(old('location',$editing?->location)); ?>"></label><label class="f"><span>Department</span><input name="department" value="<?php echo e(old('department',$editing?->department)); ?>"></label><label class="f" style="grid-column:1/-1"><span>Notes</span><textarea name="notes"><?php echo e(old('notes',$editing?->notes)); ?></textarea></label></div><button class="btn primary"><?php echo e($editing ? 'Update printer' : 'Add printer'); ?></button> <?php if($editing): ?><a class="btn" href="<?php echo e(route('admin.devices.printers')); ?>">Cancel</a><?php endif; ?></form></div>
<div class="pcard"><header><h3>Driver capability guide</h3><p class="muted">Capabilities depend on the printer model and the workstation deployment.</p></header><div style="overflow:auto"><table class="table"><thead><tr><th>Driver</th><th>Direct server print</th><th>Helper / desktop app</th><th>Network</th><th>Cut</th><th>Cash drawer</th><th>Status feedback</th></tr></thead><tbody><tr><td>ESC/POS TCP/IP</td><td>Yes – socket dispatch</td><td>No</td><td>Required</td><td>Command supported if device has cutter</td><td>Not implemented</td><td>No physical confirmation</td></tr><tr><td>Browser / PDF</td><td>No – browser dialog / document</td><td>Browser</td><td>Workstation printer</td><td>Via driver dialog</td><td>Not exposed</td><td>Browser only</td></tr><tr><td>Windows / macOS local spooler</td><td>No</td><td>Required – matching workstation bridge</td><td>Depends on device</td><td>OS/driver dependent</td><td>Not exposed</td><td>Queue submission only</td></tr></tbody></table></div></div>
<div class="pcard"><header><h3>Registered printers (<?php echo e($devices->count()); ?>)</h3></header><div style="overflow:auto"><table class="table"><thead><tr><th>Device</th><th>Driver / connection</th><th>Location / department</th><th>Status</th><th>Last test</th><th>Actions</th></tr></thead><tbody><?php $__empty_1 = true; $__currentLoopData = $devices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr><td><b><?php echo e($d->name); ?></b><div class="muted"><?php echo e($d->device_uid); ?></div><?php if($d->is_default): ?><small>Default</small><?php endif; ?></td><td><?php echo e($drivers[$d->driver] ?? $d->driver); ?><div class="muted"><?php echo e($d->connection_type); ?></div></td><td><?php echo e($d->location ?: '—'); ?><div class="muted"><?php echo e($d->department ?: '—'); ?></div></td><td><?php echo e($d->active ? $d->status : 'Inactive'); ?></td><td><?php echo e($d->last_tested_at?->format('d M Y H:i') ?: 'Never'); ?><div class="muted"><?php echo e($d->last_test_message); ?></div></td><td><div style="display:flex;gap:6px;flex-wrap:wrap"><a class="btn" href="<?php echo e(route('admin.devices.printers.edit',$d)); ?>">Edit</a><?php if(in_array($d->driver,['windows_spooler','mac_spooler'])): ?><button type="button" class="btn js-local-printer-test" data-printer-name="<?php echo e($d->configuration['printer_name'] ?? ''); ?>">Test / print</button><?php else: ?><form method="post" action="<?php echo e(route('admin.devices.printers.test',$d)); ?>"><?php echo csrf_field(); ?><button class="btn">Test / print</button></form><?php endif; ?><form method="post" action="<?php echo e(route('admin.devices.printers.default',$d)); ?>"><?php echo csrf_field(); ?><button class="btn">Set default</button></form><form method="post" action="<?php echo e(route('admin.devices.printers.toggle',$d)); ?>"><?php echo csrf_field(); ?><button class="btn"><?php echo e($d->active?'Deactivate':'Activate'); ?></button></form><form method="post" action="<?php echo e(route('admin.devices.printers.delete',$d)); ?>" onsubmit="return confirm('Remove this printer?')"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn danger">Remove</button></form></div></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="6" class="muted">No printer devices registered yet.</td></tr><?php endif; ?></tbody></table></div></div>
<script>
(function(){
  const bridge='http://127.0.0.1:17891';
  const driver=document.getElementById('printerDriver');
  const network=document.getElementById('networkFields');
  const local=document.getElementById('localPrinterFields');
  const select=document.getElementById('localPrinterName');
  const status=document.getElementById('localPrinterStatus');
  const discover=document.getElementById('discoverLocalPrinters');
  function syncFields(){
    network.style.display=driver.value==='escpos_tcp'?'grid':'none';
    local.style.display=['windows_spooler','mac_spooler'].includes(driver.value)?'block':'none';
    if(['windows_spooler','mac_spooler'].includes(driver.value) && select.options.length===1) loadPrinters();
  }
  async function loadPrinters(){
    status.textContent='Connecting to the local printer service…';
    try{
      const response=await fetch(bridge+'/printers',{method:'GET',cache:'no-store'});
      if(!response.ok) throw new Error('Printer service returned HTTP '+response.status);
      const payload=await response.json();
      if(!payload.ok || !Array.isArray(payload.printers)) throw new Error(payload.error||'Invalid printer service response.');
      const current=local.dataset.current||select.value;
      select.innerHTML='<option value="">Select an installed printer</option>';
      payload.printers.forEach(p=>{
        const name=typeof p==='string'?p:p.name;
        if(!name)return;
        const option=document.createElement('option');option.value=name;option.textContent=name;
        if(name===current)option.selected=true;
        select.appendChild(option);
      });
      status.textContent=payload.printers.length+' installed printer(s) found on this workstation.';
      if(payload.printers.length===0) status.textContent='No printers were found. Install the printer in macOS System Settings or Windows Settings first.';
    }catch(error){status.textContent='Cannot reach the local bridge. Start the matching Windows or macOS bridge in tools/. '+error.message;}
  }
  if(driver){driver.addEventListener('change',syncFields);syncFields();}
  if(discover)discover.addEventListener('click',loadPrinters);
  document.querySelectorAll('.js-local-printer-test').forEach(button=>button.addEventListener('click',async()=>{
    const name=button.dataset.printerName;
    if(!name){alert('Edit this printer and select an installed Windows printer first.');return;}
    button.disabled=true;button.textContent='Sending test…';
    try{
      const response=await fetch(bridge+'/test',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({printer_name:name})});
      const payload=await response.json().catch(()=>({}));
      if(!response.ok||!payload.ok)throw new Error(payload.error||('Printer bridge returned HTTP '+response.status));
      alert('Test job submitted to workstation print queue: '+name+'. Physical output is not confirmed.');
    }catch(error){alert('Local printer test failed: '+error.message);}
    finally{button.disabled=false;button.textContent='Test / print';}
  }));
})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\mensaspa\mensaspa\resources\views/admin/devices/printers.blade.php ENDPATH**/ ?>