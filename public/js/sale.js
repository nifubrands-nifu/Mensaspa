/* The sale screen: tiles on the right, the ticket on the left. The server owns the numbers; this file only draws what it is given. */
(() => {
const S = {cat: null, catalog: null, order: null, view: localStorage.getItem('sale.view') || 'grid', q: '', staff: [], busy: false};
const can = p => S.catalog.me.perms.includes(p);
const ICON = {
  service: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21c-4-3-7-6-7-10a7 7 0 0114 0c0 4-3 7-7 10z"/><circle cx="12" cy="11" r="2.5"/></svg>',
  product: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 7V5a2 2 0 012-2h6a2 2 0 012 2v2M5 7h14l-1 14H6L5 7z"/></svg>',
  up: '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 19V5M5 12l7-7 7 7"/></svg>'
};
const ini = n => (n || '?').trim().split(/\s+/).slice(0, 2).map(x => x[0]).join('').toUpperCase();

async function boot() {
  const [c, st] = await Promise.all([api('GET', '/api/catalog'), api('GET', '/api/staff-list')]);
  S.catalog = c; S.staff = st.staff; SPA.sym = c.settings.currency_symbol;
  if (window.ORDER_ID) { try { S.order = (await api('GET', '/api/orders/' + window.ORDER_ID)).order; } catch (e) { S.order = null; } }
  if (S.order && !['open', 'held'].includes(S.order.status)) { if (S.order.status === 'paid') toast('That sale is already paid.'); S.order = null; }
  if (S.order && S.order.status === 'held') { S.order = (await api('POST', `/api/orders/${S.order.id}/resume`)).order; }
  render();
}
const setOrder = o => { S.order = o; if (o && history.replaceState) history.replaceState(null, '', '/pos/sale?order=' + o.id); render(); };
async function ensureOrder() { if (!S.order) setOrder((await api('POST', '/api/orders', {})).order); return S.order; }

// ---------------------------------------------------------------- tiles
function matchCat(id) { return S.catalog.categories.find(c => c.id === id); }
function itemsIn(cat) {
  const svc = S.catalog.services.filter(s => s.category_id === cat).map(s => ({kind: 'service', ...s}));
  const prd = S.catalog.products.filter(p => p.category_id === cat).map(p => ({kind: 'product', ...p}));
  return svc.concat(prd);
}
function countOf(kind, id) { return S.order ? S.order.items.filter(i => (kind === 'service' ? i.service_id : i.product_id) === id).reduce((a, i) => a + i.qty, 0) : 0; }
function renderTiles() {
  const el = $('#tiles'); const cat = S.cat ? matchCat(S.cat) : null; const q = S.q.trim().toLowerCase();
  $('#crumb').textContent = q ? 'Search' : (cat ? cat.name : 'Top');
  let items = [], cats = [];
  if (q) items = S.catalog.services.map(s => ({kind: 'service', ...s})).concat(S.catalog.products.map(p => ({kind: 'product', ...p}))).filter(i => i.name.toLowerCase().includes(q) || (i.sku || '').toLowerCase() === q || (i.barcode || '') === q);
  else if (cat) items = itemsIn(cat.id);
  else { cats = S.catalog.categories; items = S.catalog.products.filter(p => !p.category_id).map(p => ({kind: 'product', ...p})); }
  const color = i => (matchCat(i.category_id) || {color: '#072D59'}).color;
  if (S.view === 'list') {
    el.className = 'tilelist'; let h = '';
    if (cat && !q) h += `<div class="li" data-up><b>↑ Back to the top</b></div>`;
    h += cats.map(c => `<div class="li" data-cat="${c.id}"><span class="dot" style="background:${c.color}"></span><span class="nm">${esc(c.name)}</span><span class="muted">›</span></div>`).join('');
    h += items.map(i => `<div class="li" data-k="${i.kind}" data-id="${i.id}"><span class="dot" style="background:${color(i)}"></span><span class="nm">${esc(i.name)}</span>${i.kind === 'service' ? `<span class="muted">${i.duration_min} min</span>` : ''}<b>${money(i.price_cents)}${i.variants && i.variants.length ? ' +' : ''}</b></div>`).join('');
    el.innerHTML = h || '<div class="empty">Nothing here yet. Add services under Back office › Services.</div>'; return;
  }
  el.className = 'tiles'; let h = '';
  if (cat && !q) h += `<button class="tile up" data-up>${ICON.up}<span>At the top</span></button>`;
  h += cats.map(c => `<button class="tile cat" data-cat="${c.id}"><span class="ic" style="background:${c.color}">${esc(c.name.slice(0, 1).toUpperCase())}</span><span class="nm" style="color:${c.color}">${esc(c.name)}</span></button>`).join('');
  h += items.map(i => {
    const n = countOf(i.kind, i.id); const low = i.kind === 'product' && i.stock !== null && i.stock <= 0;
    return `<button class="tile ${low ? 'low' : ''}" data-k="${i.kind}" data-id="${i.id}" style="background:${color(i)}"><div><div class="nm">${esc(i.name)}</div><div class="pr">${money(i.price_cents)}${i.variants && i.variants.length ? ' +' : ''}</div></div><div class="ft">${ICON[i.kind]}${i.kind === 'service' && i.duration_min ? `<span class="mins">${i.duration_min} min</span>` : (i.stock !== null ? `<span class="mins">${i.stock} left</span>` : '')}</div>${n ? `<span class="cnt">${n}</span>` : ''}</button>`;
  }).join('');
  el.innerHTML = h || '<div class="empty">Nothing here yet. Add services under Back office › Services.</div>';
}
$('#tiles').addEventListener('click', e => {
  if (e.target.closest('[data-up]')) { S.cat = null; S.q = ''; $('#search').value = ''; return renderTiles(); }
  const c = e.target.closest('[data-cat]'); if (c) { S.cat = +c.dataset.cat; return renderTiles(); }
  const t = e.target.closest('[data-k]'); if (!t) return;
  const kind = t.dataset.k, id = +t.dataset.id;
  const it = (kind === 'service' ? S.catalog.services : S.catalog.products).find(x => x.id === id);
  if (kind === 'service' && it.variants.length) return pickVariant(it);
  addItem(kind, id, null);
});
$('#search').addEventListener('input', debounce(e => { S.q = e.target.value; renderTiles(); }, 120));
$('#search').addEventListener('keydown', e => { if (e.key === 'Enter') { const q = S.q.trim(); const p = S.catalog.products.find(p => p.barcode === q || p.sku === q); if (p) { addItem('product', p.id); e.target.value = ''; S.q = ''; renderTiles(); } } });
$('#vGrid').onclick = () => { S.view = 'grid'; localStorage.setItem('sale.view', 'grid'); renderTiles(); };
$('#vList').onclick = () => { S.view = 'list'; localStorage.setItem('sale.view', 'list'); renderTiles(); };

function pickVariant(s) {
  const m = modal({title: s.name, body: `<div class="methods" style="grid-template-columns:1fr">${s.variants.map(v => `<button data-v="${v.id}"><div>${esc(v.name)}</div><small>${v.duration_min} min · ${money(v.price_cents)}</small></button>`).join('')}</div>`});
  m.el.addEventListener('click', e => { const b = e.target.closest('[data-v]'); if (b) { m.close(); addItem('service', s.id, +b.dataset.v); } });
}
function pickTherapist(title = 'Who is doing this treatment?') {
  return new Promise(res => {
    if (!S.staff.length) return res(null);
    const m = modal({title, body: `<div class="stf">${S.staff.map(s => `<button data-s="${s.id}"><span class="avatar" style="background:${s.color}">${ini(s.name)}</span>${esc(s.name)}</button>`).join('')}</div>`, footer: '<button class="btn" data-skip>Skip for now</button>', onClose: () => res(null)});
    m.el.addEventListener('click', e => { const b = e.target.closest('[data-s]'); if (b) { res(+b.dataset.s); m.el.remove(); } if (e.target.closest('[data-skip]')) m.close(); });
  });
}
async function addItem(kind, id, variantId) {
  if (S.busy) return; S.busy = true;
  try {
    await ensureOrder();
    if (kind === 'service' && !S.order.assignee && S.staff.length) {
      const sid = await pickTherapist(); if (sid) setOrder((await api('POST', `/api/orders/${S.order.id}/assignee`, {staff_id: sid})).order);
    }
    setOrder((await api('POST', `/api/orders/${S.order.id}/items`, {type: kind, id, variant_id: variantId})).order);
  } catch (e) {} finally { S.busy = false; }
}

// ---------------------------------------------------------------- ticket
function fmtClock(sec) { const a = Math.abs(sec), m = Math.floor(a / 60), r = a % 60; return (sec < 0 ? '+' : '') + m + ':' + String(r).padStart(2, '0'); }
function timerChip(i) {
  const t = i.session; if (!t) return '';
  if (t.status === 'running') return `<span class="timer" data-end="${t.planned_end_at}" data-id="${t.id}" data-who="${esc(i.name)}">⏱ <b>--:--</b></span>`;
  return t.status === 'done' ? `<span>✓ ${t.actual_minutes} min</span>` : '';
}
const alerted = new Set();
function beep() { try { const c = new (window.AudioContext || window.webkitAudioContext)(); const o = c.createOscillator(), g = c.createGain(); o.connect(g); g.connect(c.destination); o.frequency.value = 880; g.gain.value = .15; o.start(); setTimeout(() => { o.stop(); c.close(); }, 350); } catch (e) {} }
setInterval(() => {
  $$('.timer').forEach(el => {
    const left = Math.round((Date.parse(el.dataset.end) - Date.now()) / 1000);
    el.querySelector('b').textContent = fmtClock(left); el.classList.toggle('low', left <= 600 && left > 0); el.classList.toggle('over', left <= 0);
    const k10 = el.dataset.id + ':' + el.dataset.end + ':10', k0 = el.dataset.id + ':' + el.dataset.end + ':0';
    if (left <= 600 && left > 0 && !alerted.has(k10)) { alerted.add(k10); beep(); toast('10 minutes left: ' + el.dataset.who); }
    if (left <= 0 && !alerted.has(k0)) { alerted.add(k0); beep(); setTimeout(beep, 500); toast('Time is up: ' + el.dataset.who, 'bad'); }
  });
}, 1000);
function roomPicker() {
  return new Promise(async res => {
    const board = (await api('GET', '/api/sessions/rooms')).board; let done = false;
    const m = modal({title: 'Which room?', size: 'wide', body: board.length ? board.map(sec => `<div class="eyebrow" style="margin:10px 0 6px"><i class="swatch" style="background:${sec.color}"></i> ${esc(sec.name)}</div><div class="methods">${sec.rooms.map(r => `<button data-r="${r.id}" ${r.busy ? 'disabled' : ''}>${esc(r.name)}<div class="muted" style="font-weight:500">${r.busy ? 'in use until ' + new Date(r.session.planned_end_at).toTimeString().slice(0, 5) : (r.next ? 'next ' + r.next.at : 'free')}</div></button>`).join('')}</div>`).join('') : '<p class="muted">No rooms set up. Start without a room.</p>', footer: '<button class="btn" id="noRoom">No room</button>', onClose: () => { if (!done) res(undefined); }});
    m.el.addEventListener('click', e => { const b = e.target.closest('[data-r]'); if (b) { done = true; m.el.remove(); res(+b.dataset.r); } if (e.target.id === 'noRoom') { done = true; m.el.remove(); res(null); } });
  });
}
async function sessionAct(kind, i, extra) {
  try {
    let r;
    if (kind === 'start') { const room = await roomPicker(); if (room === undefined) return; r = await api('POST', '/api/sessions/start/' + i.id, {room_id: room}); toast('Timer started.', 'ok'); }
    if (kind === 'stop') r = await api('POST', `/api/sessions/${i.session.id}/stop`);
    if (kind === 'extend') {
      try { r = await api('POST', `/api/sessions/${i.session.id}/extend`, {steps: extra.steps, force: !!extra.force}, {quiet: true}); }
      catch (e) { if (e.code === 'EXTENSION_CONFLICT') { if (await confirmBox('Next booking in the way', e.message, 'Add the time anyway', true)) return sessionAct('extend', i, {steps: extra.steps, force: true}); return; } toast(e.message, 'bad'); return; }
      toast('Time added and put on the bill.', 'ok');
    }
    if (r && r.order) setOrder(r.order);
  } catch (e) {}
}
function render() { renderTiles(); renderTicket(); }
function renderTicket() {
  const o = S.order; const T = o ? o.totals : null;
  $('#custName').textContent = o && o.customer ? o.customer.name : 'Add client';
  const paid = T && T.paid_cents > 0;
  const st = $('#tStatus'); st.className = 'ticket__status' + (o && o.status === 'held' ? ' held' : '') + (paid && T.due_cents > 0 ? ' pend' : '');
  st.innerHTML = `<span>${o ? (o.status === 'held' ? 'Held' : 'Open') + ' · ' + esc(o.number) : 'New sale'}</span><span>${!o ? '' : (paid ? (T.due_cents > 0 ? 'Part paid' : 'Paid') : 'Unpaid')}</span>`;
  const c = o && o.customer;
  $('#tMeta').innerHTML = `<button id="mAssignee"><span>${o && o.assignee ? esc(o.assignee.name) : 'Choose therapist'}</span><small>Therapist</small></button><button id="mClient"><span>${c ? esc(c.name) : 'Walk-in'}</span><small>${c ? (S.catalog.settings.loyalty ? c.points + ' pts' + (c.tier ? ' · ' + esc(c.tier) : '') : 'Client') : 'Client'}</small></button>${o && o.appointment ? `<button><span>Booking ${esc(o.appointment.ref)}</span><small>${o.appointment.deposit_paid_cents ? 'Deposit ' + money(o.appointment.deposit_paid_cents) + ' paid' : 'From the appointment book'}</small></button>` : ''}${o && o.notes ? `<button id="mNotes"><span>${esc(o.notes.slice(0, 40))}</span><small>Note</small></button>` : ''}`;
  $('#tLines').innerHTML = !o || !o.items.length ? '<div class="ticket__empty">Tap a service to start the ticket.<br><small>Pick the therapist when asked: they earn the commission.</small></div>' : o.items.map(i => `
    <div class="line" data-i="${i.id}"><div class="q">${i.qty}×</div><div><div class="n">${esc(i.name)}${i.variant ? ' <span class="muted">· ' + esc(i.variant) + '</span>' : ''}</div>
      <div class="sub">${i.staff_name ? `<span class="th"><i class="dot" style="background:${i.staff_color || '#00B8D9'}"></i>${esc(i.staff_name)}</span>` : (i.type === 'service' ? '<span class="nostaff">No therapist</span>' : '')}${i.duration_min && i.type === 'service' ? `<span>${i.duration_min} min</span>` : ''}${i.usage && i.usage.length ? `<span>${i.usage_confirmed ? '✓ products' : 'products'}</span>` : ''}${timerChip(i)}${i.note ? `<span>“${esc(i.note)}”</span>` : ''}</div>
      ${i.discount_cents ? `<div class="disc">${i.discount_type === 'percent' ? i.discount_value + '% off' : 'Discount'} (−${money(i.discount_cents)})</div>` : ''}</div>
      <div class="p">${money(i.line_cents)}${i.discount_cents ? `<s>${money(i.unit_price_cents * i.qty)}</s>` : ''}</div></div>`).join('');
  if (!T) { $('#tTot').innerHTML = '<div class="r big"><span>Total</span><span>' + money(0) + '</span></div>'; }
  else {
    const rows = [];
    rows.push(['Subtotal', money(T.subtotal_cents)]);
    if (T.discount_cents - T.tier_discount_cents) rows.push([`Discount${T.order_discount_reason ? ' (' + esc(T.order_discount_reason) + ')' : ''}`, '−' + money(T.discount_cents - T.tier_discount_cents), 'pk']);
    if (T.tier_discount_cents) rows.push(['Loyalty tier discount', '−' + money(T.tier_discount_cents), 'pk']);
    if (T.service_charge_enabled) rows.push([`Service charge${T.service_charge_on ? '' : ' (off)'}`, money(T.service_charge_cents)]);
    if (T.tax_cents) rows.push([T.tax_inclusive ? `Includes ${esc(T.tax_label)}` : esc(T.tax_label), (T.tax_inclusive ? '' : '+') + money(T.tax_cents)]);
    if (T.rounding_cents) rows.push(['Rounding', money(T.rounding_cents)]);
    if (T.tip_cents) rows.push(['Tip', money(T.tip_cents)]);
    if (T.paid_cents) rows.push(['Paid so far', '−' + money(T.paid_cents)]);
    $('#tTot').innerHTML = rows.map(r => `<div class="r"><span>${r[0]}</span><span class="${r[2] || ''}">${r[1]}</span></div>`).join('') + `<div class="r big"><span>${T.paid_cents ? 'Still to pay' : 'Total'}</span><span>${money(T.paid_cents ? T.due_cents : T.payable_cents)}</span></div>`;
  }
  const has = o && o.items.length; const pend = o && o.has_pending_payment;
  $('#aCharge').textContent = has ? `Charge ${money(T.due_cents)}` : 'Charge'; $('#aCharge').disabled = !has;
  $('#aHold').disabled = !has || pend || (T && T.paid_cents > 0); $('#aPrint').disabled = !o;
  ['bDisc', 'bTip', 'bAppt', 'bMore'].forEach(id => $('#' + id).disabled = false);
}
$('#tMeta').addEventListener('click', async e => {
  if (e.target.closest('#mAssignee')) { await ensureOrder(); const sid = await pickTherapist('Who is looking after this guest?'); if (sid) setOrder((await api('POST', `/api/orders/${S.order.id}/assignee`, {staff_id: sid, apply_to_lines: confirm('Give the lines already on the ticket to this therapist too?')})).order); }
  if (e.target.closest('#mClient')) customerModal();
  if (e.target.closest('#mNotes')) notesModal();
});
$('#tLines').addEventListener('click', e => { const l = e.target.closest('[data-i]'); if (l) lineModal(S.order.items.find(i => i.id === +l.dataset.i)); });
$('#custBtn').onclick = customerModal;

// ---------------------------------------------------------------- line, client, discount, tip, more
function lineModal(i) {
  const edit = S.order.totals.paid_cents === 0;
  const m = modal({title: i.name, body: `
    <div class="grid2"><label class="f"><span>Quantity</span><input type="number" id="lQty" min="1" max="99" value="${i.qty}" ${i.type === 'service' ? '' : ''}></label>
    <label class="f"><span>${i.type === 'service' ? 'Therapist' : 'Sold by'}</span><select id="lStaff"><option value="">Nobody</option>${S.staff.map(s => `<option value="${s.id}" ${s.id === i.staff_id ? 'selected' : ''}>${esc(s.name)}</option>`).join('')}</select></label></div>
    ${can('pos.discount') ? `<div class="grid2"><label class="f"><span>Discount on this line</span><select id="lDt"><option value="">None</option><option value="percent" ${i.discount_type === 'percent' ? 'selected' : ''}>Percent</option><option value="fixed" ${i.discount_type === 'fixed' ? 'selected' : ''}>Amount</option></select></label><label class="f"><span>Value</span><input type="number" id="lDv" step="0.01" min="0" value="${i.discount_value ?? ''}"></label></div>` : ''}
    ${can('pos.price_override') ? `<label class="f"><span>Price each</span><input type="number" id="lPrice" step="0.01" min="0" value="${i.unit_price_cents / 100}"></label>` : ''}
    <label class="f"><span>Note for the therapist</span><input type="text" id="lNote" maxlength="200" value="${esc(i.note || '')}" placeholder="Pressure, focus areas, allergies"></label>`,
    footer: `<button class="btn danger" id="lDel">Remove</button>${i.type === 'service' && (i.usage.length || S.catalog.consumables.length) ? '<button class="btn" id="lUse">Products used</button>' : ''}${i.type === 'service' && i.timed && can('sessions.run') ? (!i.session ? '<button class="btn green" id="lStart">▶ Start</button>' : (i.session.status === 'running' ? '<button class="btn danger" id="lStop">■ Stop</button>' + (can('sessions.extend') ? '<button class="btn" id="lExt">+ Time</button>' : '') : '')) : ''}<span style="flex:1"></span><button class="btn primary" id="lOk">Save</button>`});
  const useBtn = $('#lUse', m.el); if (useBtn) useBtn.onclick = () => { m.close(); usageModal(i); };
  const stBtn = $('#lStart', m.el); if (stBtn) stBtn.onclick = () => { m.close(); sessionAct('start', i); };
  const spBtn = $('#lStop', m.el); if (spBtn) spBtn.onclick = () => { m.close(); sessionAct('stop', i); };
  const exBtn = $('#lExt', m.el); if (exBtn) exBtn.onclick = () => {
    m.close(); const svc = S.catalog.services.find(x => x.id === i.service_id) || {ext_step: 15}; const step = svc.ext_step || 15;
    const em = modal({title: 'Add time to ' + i.name, body: `<div class="methods">${[1, 2, 4].map(n => `<button data-n="${n}">+ ${n * step} min</button>`).join('')}</div><p class="muted">The extra time is added to the bill as its own line and the therapist earns commission on it.</p>`});
    em.el.addEventListener('click', e => { const b = e.target.closest('[data-n]'); if (b) { em.close(); sessionAct('extend', i, {steps: +b.dataset.n}); } });
  };
  if (!edit) { $$('input,select', m.el).forEach(x => x.disabled = true); $('#lOk', m.el).disabled = true; $('#lDel', m.el).disabled = true; }
  $('#lDel', m.el).onclick = async () => { try { setOrder((await api('DELETE', `/api/orders/${S.order.id}/items/${i.id}`)).order); m.close(); } catch (e) {} };
  $('#lOk', m.el).onclick = async () => {
    const b = {qty: +$('#lQty', m.el).value, staff_id: $('#lStaff', m.el).value || null, note: $('#lNote', m.el).value};
    if ($('#lDt', m.el)) { b.discount_type = $('#lDt', m.el).value || null; b.discount_value = $('#lDv', m.el).value || 0; }
    if ($('#lPrice', m.el)) b.unit_price = $('#lPrice', m.el).value;
    try { setOrder((await api('PATCH', `/api/orders/${S.order.id}/items/${i.id}`, b)).order); m.close(); } catch (e) {}
  };
}
function usageModal(item) {
  return new Promise(resolve => {
    const lim = 20; let rows = item.usage.map(u => ({...u})); let done = false;
    const m = modal({title: 'Products used: ' + item.name, size: 'wide', body: '', footer: '<button class="btn" id="uSave">Save</button><button class="btn green" id="uOk">Save and confirm</button>', onClose: () => { if (!done) resolve(false); }});
    const draw = () => {
      m.setBody(`<p class="muted">Enter what was really used for this treatment. The usual amount is filled in. This is what comes off stock when the sale is paid, and what the yield reports compare for each therapist.</p>
      <table class="t"><thead><tr><th>Product</th><th>Usual</th><th>Used</th><th>Reason if different</th><th></th></tr></thead><tbody>${rows.map((r, k) => `<tr data-k="${k}"><td>${esc(r.name)}${r.extra ? ' <span class="chip">extra</span>' : ''}</td><td>${r.standard} ${esc(r.unit || '')}</td><td><input type="number" step="0.001" min="0" data-f="actual" value="${r.actual}" style="width:100px"> ${esc(r.unit || '')}</td><td><input data-f="note" value="${esc(r.note || '')}" placeholder="needed if very different"></td><td>${r.extra ? '<button class="btn sm danger" data-rm>×</button>' : ''}</td></tr>`).join('') || '<tr><td colspan="5" class="muted">No products recorded.</td></tr>'}</tbody></table>
      <select id="uAdd" style="margin-top:12px"><option value="">+ Add another product used...</option>${S.catalog.consumables.filter(c => !rows.some(r => r.product_id === c.id)).map(c => `<option value="${c.id}">${esc(c.name)} (${esc(c.unit)})</option>`).join('')}</select>`);
    };
    draw();
    m.el.addEventListener('input', e => { const tr = e.target.closest('[data-k]'); if (!tr) return; const r = rows[+tr.dataset.k]; if (e.target.dataset.f === 'actual') r.actual = +e.target.value || 0; if (e.target.dataset.f === 'note') r.note = e.target.value; });
    m.el.addEventListener('change', e => { if (e.target.id === 'uAdd' && e.target.value) { const c = S.catalog.consumables.find(x => x.id === +e.target.value); rows.push({product_id: c.id, name: c.name, unit: c.unit, standard: 0, actual: 0, extra: true, note: ''}); draw(); } });
    m.el.addEventListener('click', e => { const rm = e.target.closest('[data-rm]'); if (rm) { rows.splice(+rm.closest('[data-k]').dataset.k, 1); draw(); } });
    const send = async confirm => {
      const out = rows.filter(r => !(r.extra && !(r.actual > 0))).map(r => ({product_id: r.product_id, qty: r.actual, note: r.note || null}));
      try { setOrder((await api('PUT', `/api/orders/${S.order.id}/items/${item.id}/usage`, {rows: out, confirm})).order); done = true; m.el.remove(); resolve(true); } catch (er) {}
    };
    $('#uSave', m.el).onclick = () => send(false); $('#uOk', m.el).onclick = () => send(true);
  });
}
function customerModal() {
  const m = modal({title: 'Client', size: 'wide', body: `<input type="search" id="cq" placeholder="Name, phone, email or loyalty card number" autocomplete="off"><div id="cres" class="pick" style="margin-top:12px;max-height:300px"></div><div id="cform" style="display:none"></div>`,
    footer: `${S.order && S.order.customer ? '<button class="btn danger" id="cClear">Remove client</button>' : ''}<span style="flex:1"></span><button class="btn" id="cNew">New client</button>`});
  const run = async () => { const r = await api('GET', '/api/customers?' + qs({q: $('#cq', m.el).value}), undefined, {quiet: true}); $('#cres', m.el).innerHTML = r.customers.length ? r.customers.map(c => `<div class="it" data-c="${c.id}"><div><b>${esc(c.name)}</b><div class="muted">${esc(c.phone || c.email || '')}${c.card_number ? ' · ' + esc(c.card_number) : ''}</div></div><div class="right">${S.catalog.settings.loyalty ? `<b>${c.points} pts</b><div class="muted">${esc(c.tier || '')}</div>` : ''}</div></div>`).join('') : '<div class="empty">No client found. Add them with New client.</div>'; };
  $('#cq', m.el).addEventListener('input', debounce(run, 250)); run();
  m.el.addEventListener('click', async e => {
    const c = e.target.closest('[data-c]');
    if (c) { await ensureOrder(); try { setOrder((await api('POST', `/api/orders/${S.order.id}/customer`, {customer_id: +c.dataset.c})).order); m.close(); } catch (er) {} }
    if (e.target.closest('#cClear')) { try { setOrder((await api('POST', `/api/orders/${S.order.id}/customer`, {})).order); m.close(); } catch (er) {} }
    if (e.target.closest('#cNew')) {
      $('#cres', m.el).style.display = 'none'; $('#cq', m.el).style.display = 'none'; const f = $('#cform', m.el); f.style.display = '';
      f.innerHTML = `<div class="grid2"><label class="f"><span>Name</span><input id="nName" type="text"></label><label class="f"><span>Phone</span><input id="nPhone" type="tel" inputmode="tel"></label><label class="f"><span>Email</span><input id="nEmail" type="email"></label><label class="f"><span>Birthday</span><input id="nBday" type="date"></label></div><label class="f"><span>Notes (allergies, preferences)</span><textarea id="nNotes"></textarea></label><label class="check"><input type="checkbox" id="nOpt"> Happy to receive offers</label><button class="btn primary" id="nSave">Save and add to ticket</button>`;
      $('#nSave', m.el).onclick = async () => { try { const r = await api('POST', '/api/customers', {name: $('#nName', m.el).value, phone: $('#nPhone', m.el).value, email: $('#nEmail', m.el).value || null, birthday: $('#nBday', m.el).value || null, notes: $('#nNotes', m.el).value, marketing_opt_in: $('#nOpt', m.el).checked}); await ensureOrder(); setOrder((await api('POST', `/api/orders/${S.order.id}/customer`, {customer_id: r.customer.id})).order); m.close(); } catch (er) {} };
    }
  });
}
function notesModal() {
  const m = modal({title: 'Ticket note', body: `<label class="f"><span>Name on the ticket</span><input type="text" id="tLabel" value="${esc(S.order.label || '')}"></label><label class="f"><span>Note</span><textarea id="tNote">${esc(S.order.notes || '')}</textarea></label>`, footer: '<button class="btn primary" id="tSave">Save</button>'});
  $('#tSave', m.el).onclick = async () => { try { setOrder((await api('POST', `/api/orders/${S.order.id}/notes`, {notes: $('#tNote', m.el).value, label: $('#tLabel', m.el).value})).order); m.close(); } catch (e) {} };
}
$('#bDisc').onclick = async () => {
  if (!can('pos.discount')) return toast('You may not give discounts.', 'bad'); if (!S.order || !S.order.items.length) return toast('Add something first.');
  const T = S.order.totals;
  const m = modal({title: 'Discount on the whole ticket', body: `${S.catalog.discounts.length ? `<div class="quick">${S.catalog.discounts.map(d => `<button data-d="${d.id}">${esc(d.name)} · ${d.type === 'percent' ? d.value + '%' : money(d.value * 100)}</button>`).join('')}</div>` : ''}
    <div class="grid2"><label class="f"><span>Type</span><select id="dType"><option value="percent" ${T.order_discount_type === 'percent' ? 'selected' : ''}>Percent</option><option value="fixed" ${T.order_discount_type === 'fixed' ? 'selected' : ''}>Amount</option></select></label><label class="f"><span>Value</span><input type="number" id="dVal" step="0.01" min="0" value="${T.order_discount_value ?? ''}"></label></div>
    <label class="f"><span>Reason (saved in the audit trail)</span><input type="text" id="dWhy" value="${esc(T.order_discount_reason || '')}"></label>`,
    footer: `${T.order_discount_type ? '<button class="btn danger" id="dRem">Remove discount</button>' : ''}<span style="flex:1"></span><button class="btn primary" id="dOk">Apply</button>`});
  const send = async b => { try { setOrder((await api('POST', `/api/orders/${S.order.id}/discount`, b)).order); m.close(); } catch (e) {} };
  m.el.addEventListener('click', e => { const d = e.target.closest('[data-d]'); if (d) { const p = S.catalog.discounts.find(x => x.id === +d.dataset.d); send({type: p.type, value: p.value, reason: p.name}); } });
  $('#dOk', m.el).onclick = () => send({type: $('#dType', m.el).value, value: $('#dVal', m.el).value, reason: $('#dWhy', m.el).value});
  $('#dRem', m.el) && ($('#dRem', m.el).onclick = () => send({type: null}));
};
$('#bTip').onclick = () => {
  if (!S.order || !S.order.items.length) return toast('Add something first.'); const T = S.order.totals;
  const m = modal({title: 'Tip', body: `<div class="quick">${S.catalog.settings.tip_presets.map(p => `<button data-p="${p}">${p ? p + '%' : 'No tip'}</button>`).join('')}</div>
    <label class="f"><span>Or an amount</span><input type="number" id="tipAmt" step="0.01" min="0" value="${T.tip_cents ? T.tip_cents / 100 : ''}"></label>
    <label class="f"><span>Who gets it</span><select id="tipTo"><option value="">Shared by who served</option>${S.staff.map(s => `<option value="${s.id}" ${s.id === T.tip_staff_id ? 'selected' : ''}>${esc(s.name)}</option>`).join('')}</select></label>`, footer: '<button class="btn primary" id="tipOk">Save tip</button>'});
  const send = async b => { try { setOrder((await api('POST', `/api/orders/${S.order.id}/tip`, {...b, staff_id: $('#tipTo', m.el).value || null})).order); m.close(); } catch (e) {} };
  m.el.addEventListener('click', e => { const p = e.target.closest('[data-p]'); if (p) send({percent: +p.dataset.p}); });
  $('#tipOk', m.el).onclick = () => send({amount: $('#tipAmt', m.el).value || 0});
};
$('#bAppt').onclick = async () => {
  const r = await api('GET', '/api/appointments?date=' + new Date().toLocaleDateString('en-CA'));
  const list = r.appointments.filter(a => ['pending', 'booked', 'confirmed', 'checked_in', 'in_service'].includes(a.status));
  const m = modal({title: "Today's bookings", size: 'wide', body: list.length ? `<div class="pick" style="max-height:420px">${list.map(a => `<div class="it" data-a="${a.id}"><div><b>${a.starts_at.slice(11)} · ${esc(a.customer_name)}</b><div class="muted">${a.items.map(i => esc(i.name) + ' (' + esc(i.staff_name || '?') + ')').join(', ')}</div></div><div class="right"><b>${money(a.total_cents)}</b><div class="muted">${a.status}${a.deposit_paid_cents ? ' · deposit ' + money(a.deposit_paid_cents) : ''}</div></div></div>`).join('')}</div>` : '<div class="empty">No bookings left today.</div>'});
  m.el.addEventListener('click', async e => { const a = e.target.closest('[data-a]'); if (!a) return; try { setOrder((await api('POST', `/api/orders/from-appointment/${a.dataset.a}`)).order); m.close(); } catch (er) {} });
};
$('#bMore').onclick = () => {
  const o = S.order; const T = o && o.totals;
  const m = modal({title: 'More', body: `<div class="methods" style="grid-template-columns:1fr 1fr">
    ${T && T.service_charge_enabled ? `<button data-x="sc">Service charge: ${T.service_charge_on ? 'ON' : 'OFF'}</button>` : ''}
    <button data-x="note">Ticket note and name</button>${o && o.items.length ? '<button data-x="hold">Hold ticket</button>' : ''}${o ? '<button data-x="void">Void ticket</button>' : ''}<button data-x="new">New ticket</button>
    <button data-x="nosale">Open drawer (no sale)</button></div>`});
  m.el.addEventListener('click', async e => {
    const b = e.target.closest('[data-x]'); if (!b) return; const x = b.dataset.x; m.close();
    try {
      if (x === 'sc') setOrder((await api('POST', `/api/orders/${o.id}/service-charge`, {on: !T.service_charge_on})).order);
      if (x === 'note') { await ensureOrder(); notesModal(); }
      if (x === 'hold') { await api('POST', `/api/orders/${o.id}/hold`); location.href = '/pos/tickets'; }
      if (x === 'new') { S.order = null; history.replaceState(null, '', '/pos/sale'); render(); }
      if (x === 'void') {
        const mm = modal({title: 'Void this ticket?', body: '<label class="f"><span>Reason</span><input type="text" id="vWhy" placeholder="Guest left, entered by mistake..."></label>', footer: '<button class="btn danger" id="vOk">Void ticket</button>'});
        $('#vOk', mm.el).onclick = async () => { try { await api('POST', `/api/orders/${o.id}/void`, {reason: $('#vWhy', mm.el).value}); location.href = '/pos'; } catch (er) {} };
      }
      if (x === 'nosale') { const why = prompt('Why is the drawer being opened?'); if (why) { await api('POST', '/api/shift/movement', {type: 'no_sale', reason: why}); toast('Recorded. Open the drawer.', 'ok'); } }
    } catch (er) {}
  });
};
$('#aHold').onclick = async () => { try { await api('POST', `/api/orders/${S.order.id}/hold`); location.href = '/pos/tickets'; } catch (e) {} };
$('#aPrint').onclick = () => { if (S.order) window.open('/receipt/' + S.order.id, '_blank'); };

// ---------------------------------------------------------------- charge
$('#aCharge').onclick = async () => {
  const o = S.order; if (!o || !o.items.length) return;
  if (o.items.some(i => i.type === 'service' && !i.staff_id) && S.staff.length) {
    const sid = await pickTherapist('Who did the treatment? They earn the commission.'); if (!sid) return toast('Choose a therapist so commission goes to the right person.', 'bad');
    setOrder((await api('POST', `/api/orders/${o.id}/assignee`, {staff_id: sid})).order);
  }
  if (S.order.items.some(x => x.session && x.session.status === 'running')) {
    if (!await confirmBox('Treatment still running', 'Stop the treatment timers and charge?', 'Stop and charge')) return;
    try { setOrder((await api('POST', '/api/sessions/stop-all/' + S.order.id)).order); } catch (e) { return; }
  }
  if (S.catalog.settings.usage_confirm_required) {
    for (const it of S.order.items.filter(x => x.type === 'service' && x.usage && x.usage.length && !x.usage_confirmed)) {
      const cur = S.order.items.find(x => x.id === it.id); if (!await usageModal(cur)) return toast('Confirm the products used before charging.', 'bad');
    }
  }
  if (S.order.totals.due_cents === 0 && S.order.totals.paid_cents === 0) { try { setOrder((await api('POST', `/api/orders/${S.order.id}/close-free`)).order); return successView(); } catch (e) { return; } }
  payModal();
};
async function payModal(prevMsg) {
  const methods = (await api('GET', '/api/payment-methods')).methods; methods.push({code:'gift_card',label:'Gift Card / Scan',fields:[]}); const o = S.order; const T = o.totals;
  const st = {method: null, idem: null, etimsMode: 'non_fiscal'};
  const m = modal({title: 'Payment', size: 'wide', body: '', onClose: () => { if (S.order && S.order.status === 'paid') location.href = '/pos/sale'; }});
  const draw = () => {
    const T = S.order.totals; const meth = methods.find(x => x.code === st.method);
    m.setBody(`${prevMsg ? `<div class="flash ok">${esc(prevMsg)}</div>` : ''}<div class="center muted">${T.paid_cents ? 'Still to pay' : 'Total to pay'}</div><div class="bigamt">${money(T.due_cents)}</div>
      ${T.tip_cents ? `<div class="center muted">includes a tip of ${money(T.tip_cents)}</div>` : '<div class="center"><button class="linkbtn" id="pTip">Add a tip</button></div>'}
      <div class="card" style="padding:12px;margin:12px 0"><b>Receipt type</b><div class="row" style="margin-top:8px"><label><input type="radio" name="etims_mode" value="non_fiscal" ${st.etimsMode==='non_fiscal'?'checked':''}> Non-fiscal receipt (not sent to KRA)</label><label><input type="radio" name="etims_mode" value="fiscal" ${st.etimsMode==='fiscal'?'checked':''}> Fiscal invoice (send to KRA eTIMS)</label></div><small class="muted">Choose once for this bill. The choice is retained across split tenders.</small></div><div class="methods">${methods.map(x => `<button data-m="${x.code}" class="${x.code === st.method ? 'on' : ''}" ${x.needs_customer && !S.order.customer ? 'disabled title="Add the client first"' : ''}>${esc(x.label)}${x.code === 'loyalty' && S.order.customer ? `<div class="muted" style="font-weight:500">${S.order.customer.points} pts</div>` : ''}</button>`).join('')}</div>
      <div id="mForm">${meth ? methodForm(meth, T) : '<div class="muted center">Choose how the guest is paying.</div>'}</div>`);
    m.setFooter(meth ? `<button class="btn" id="pCancel">Close</button>${meth.code === 'gift_card' ? '<button class="btn green lg" id="pGo">Redeem entered code</button>' : `<button class="btn green lg" id="pGo">Take ${meth.code === 'loyalty' ? 'points' : 'payment'}</button>`}` : '<button class="btn" id="pCancel">Close</button>');
    if (meth && meth.code === 'gift_card') { const go = $('#pGo', m.el); if (go) go.style.display = 'none'; }
  };
  const methodForm = (x, T) => {
    let f = '';
    if (x.code === 'cash') {
      const due = T.due_cents; const up = [...new Set([due, Math.ceil(due / 10000) * 10000, Math.ceil(due / 50000) * 50000, Math.ceil(due / 100000) * 100000])].filter(v => v >= due);
      f += `<div class="quick">${up.map(v => `<button data-t="${v / 100}">${v === due ? 'Exact ' : ''}${money(v)}</button>`).join('')}</div><label class="f"><span>Cash handed over</span><input type="number" id="f_tendered" step="0.01" min="0" value="${due / 100}" inputmode="decimal"></label><div id="chg" class="muted"></div>`;
    } else if (x.code === 'gift_card') {
      f += `<div class="methods"><button type="button" data-gift-mode="qr">Customer scans POS QR</button><button type="button" data-gift-mode="manual">Enter code at POS</button></div><div id="giftQrArea"><p class="muted center">Display a secure checkout QR for the customer to scan with their phone. No POS camera required.</p><button type="button" class="btn primary" id="giftQrStart">Generate customer QR</button><div id="giftQrResult" class="center"></div></div><div id="giftManualArea" style="display:none"><label class="f"><span>Gift card code (scan barcode or type manually)</span><input type="text" id="f_gift_code" autocomplete="off" autocapitalize="characters" placeholder="GC-XXXX-XXXX"></label><label class="f"><span>Amount to redeem (KES; partial redemption supported)</span><input type="number" id="f_amount" step="0.01" min="0.01" value="${T.due_cents / 100}" inputmode="decimal"></label><div class="muted">The code and balance are validated by the server. Apply a partial amount to split tender.</div></div>`;
    } else if (x.code === 'loyalty') {
      const c = S.order.customer; const pv = S.catalog.settings.point_value_cents; const need = Math.ceil(T.due_cents / pv); const max = Math.min(c ? c.points : 0, need);
      f += `<p>${esc(c ? c.name : '')} has <b>${c ? c.points : 0}</b> points. Each point pays ${money(pv)}.</p><label class="f"><span>Points to use (up to ${max})</span><input type="number" id="f_points" min="1" max="${max}" step="1" value="${max}" inputmode="numeric"></label><div id="ptv" class="muted"></div>`;
    } else {
      f += (x.fields || []).map(fl => `<label class="f"><span>${esc(fl.label)}</span><input type="${fl.type === 'number' ? 'number' : 'text'}" id="f_${fl.key}" placeholder="${esc(fl.placeholder || '')}" ${fl.key === 'phone' && S.order.customer && S.order.customer.phone ? `value="${esc(S.order.customer.phone)}"` : ''} autocomplete="off"></label>`).join('');
    }
    if (x.code !== 'loyalty' && x.code !== 'gift_card') f += `<label class="f"><span>Amount (leave as is to pay it all)</span><input type="number" id="f_amount" step="0.01" min="0" value="${T.due_cents / 100}" inputmode="decimal"></label>`;
    return f;
  };
  const wire = () => {
    const t = $('#f_tendered', m.el), a = $('#f_amount', m.el), p = $('#f_points', m.el), gc = $('#f_gift_code', m.el);
    if (gc) { gc.addEventListener('change', async () => { try { const r = await api('POST', '/api/gift-cards/lookup', {code: gc.value.trim()}); if (a) a.value = Math.min(S.order.totals.due_cents, r.gift_card.balance_cents) / 100; toast(`Gift card balance ${money(r.gift_card.balance_cents)} · redeem amount updated`, 'ok'); } catch (e) {} }); gc.focus(); }
    const upd = () => { if (t && a) { const ch = Math.round(t.value * 100) - Math.min(Math.round(a.value * 100), S.order.totals.due_cents); $('#chg', m.el).innerHTML = ch >= 0 ? `Change to give: <b>${money(ch)}</b>` : '<span style="color:var(--bad)">Not enough cash.</span>'; } if (p) $('#ptv', m.el).textContent = '= ' + money(p.value * S.catalog.settings.point_value_cents); };
    [t, a, p].forEach(x => x && x.addEventListener('input', upd)); upd();
  };
  m.el.addEventListener('click', async e => {
    const receiptChoice = e.target.closest('input[name="etims_mode"]'); if (receiptChoice) { st.etimsMode = receiptChoice.value; return; }
    const mb = e.target.closest('[data-m]'); if (mb) { st.method = mb.dataset.m; st.idem = uuid(); prevMsg = null; draw(); wire(); return; }
    const tq = e.target.closest('[data-t]'); if (tq) { $('#f_tendered', m.el).value = tq.dataset.t; $('#f_tendered', m.el).dispatchEvent(new Event('input')); return; }
    const giftMode = e.target.closest('[data-gift-mode]');
    if (giftMode) { const qr = giftMode.dataset.giftMode === 'qr'; $('#giftQrArea', m.el).style.display = qr ? '' : 'none'; $('#giftManualArea', m.el).style.display = qr ? 'none' : ''; $('#pGo', m.el).style.display = qr ? 'none' : ''; return; }
    if (e.target.closest('#giftQrStart')) {
      const start = $('#giftQrStart', m.el); start.disabled = true; start.textContent = 'Creating secure checkout…';
      try {
        const session = await api('POST', `/api/orders/${S.order.id}/gift-card-checkouts`, {});
        $('#giftQrResult', m.el).innerHTML = `<img alt="Customer gift-card checkout QR" style="width:260px;max-width:100%;background:white;padding:12px;border-radius:12px" src="${session.qr_data_uri}"><p><b>Customer: scan with your phone</b></p><p class="muted">Secure session · expires in 5 minutes</p><p><a href="${esc(session.checkout_url)}" target="_blank" rel="noopener">Open checkout link</a></p><div class="flash" id="giftQrStatus">Waiting for customer authorization…</div>`;
        let finished = false; const poll = async () => { if (finished || !m.el.isConnected) return; try { const st = await api('GET', `/api/orders/${S.order.id}/gift-card-checkouts/${session.session_id}`, undefined, {quiet:true}); if (st.status === 'authorized') { finished = true; $('#giftQrStatus', m.el).textContent = 'Customer confirmed. Applying gift card…'; try { const r = await api('POST', `/api/orders/${S.order.id}/gift-card-checkouts/${session.session_id}/consume`, {}); S.order = r.order; renderTicket(); m.close(); if (S.order.status === 'paid') return successView({provider:'gift_card',amount_cents:r.redeemed_cents,status:'succeeded'}); return payModal(`Customer gift-card payment applied: ${money(r.redeemed_cents)}. Remaining due: ${money(S.order.totals.due_cents)}.`); } catch (err) { $('#giftQrStatus', m.el).textContent = 'Redemption was rejected. Review the message and start a new QR checkout.'; return; } } if (st.status === 'expired' || st.status === 'completed') { finished = true; $('#giftQrStatus', m.el).textContent = 'Checkout session closed. Generate a new QR if needed.'; return; } } catch (err) {} setTimeout(poll, 2200); }; poll();
      } catch (err) { start.disabled = false; start.textContent = 'Generate customer QR'; }
      return;
    }
    if (e.target.closest('#pCancel')) return m.close();
    if (e.target.closest('#pTip')) { m.close(); return $('#bTip').click(); }
    if (e.target.closest('#pGo')) {
      const x = methods.find(v => v.code === st.method); const fields = {};
      (x.fields || []).forEach(fl => { const el = $('#f_' + fl.key, m.el); if (el) fields[fl.key] = el.value; });
      if (x.code === 'cash') fields.tendered = $('#f_tendered', m.el).value;
      const amount = $('#f_amount', m.el) ? $('#f_amount', m.el).value : 0;
      $('#pGo', m.el).disabled = true;
      try {
        if (x.code === 'gift_card') {
          const code = $('#f_gift_code', m.el)?.value?.trim(); if (!code) { $('#pGo', m.el).disabled = false; return toast('Scan or enter a gift card code.', 'bad'); }
          const r = await api('POST', `/api/orders/${S.order.id}/gift-cards/redeem`, {code, amount, idempotency_key: st.idem});
          S.order = r.order; renderTicket(); m.close(); if (S.order.status === 'paid') return successView({provider:'gift_card',amount_cents:r.redeemed_cents,status:'succeeded'}); return payModal(`Gift card applied: ${money(r.redeemed_cents)}. Remaining due: ${money(S.order.totals.due_cents)}.`);
        }
        const r = await api('POST', `/api/orders/${S.order.id}/payments`, {provider: x.code, amount, fields, etims_mode: st.etimsMode}, {idem: st.idem});
        S.order = r.order; renderTicket(); await afterPayment(r.payment, m, methods, x);
      } catch (er) { $('#pGo', m.el) && ($('#pGo', m.el).disabled = false); }
    }
  });
  draw(); wire(); m.sticky();
}
async function afterPayment(p, m, methods, x) {
  if (p.status === 'succeeded') {
    if (S.order.status === 'paid') { m.close(); return successView(p); }
    m.close(); return payModal('Payment taken. ' + money(S.order.totals.due_cents) + ' is still to pay.');
  }
  if (p.status === 'failed') { m.close(); return payModal(p.message || 'The payment did not go through.'); }
  // pending: mobile money prompt or a card page
  m.setBody(`<div class="waiting"><div class="spinner"></div><h3>${esc(x.label)}</h3><p id="wMsg">${esc(p.message || 'Waiting for the guest...')}</p>${p.redirect_url ? `<p><a class="btn primary" href="${esc(p.redirect_url)}" target="_blank" rel="noopener">Open the payment page</a></p><p class="muted">Show this to the guest, or send the link by phone.</p>` : ''}</div>`);
  m.setFooter('<button class="btn danger" id="wCancel">Cancel this payment</button>');
  let stop = false; let n = 0;
  $('#wCancel', m.el).onclick = async () => { stop = true; try { const r = await api('POST', `/api/payments/${p.id}/cancel`); S.order = r.order; renderTicket(); m.close(); payModal('Payment cancelled.'); } catch (e) { stop = false; poll(); } };
  const poll = async () => {
    while (!stop && n++ < 200) {
      await new Promise(r => setTimeout(r, 3000)); if (stop || !document.body.contains(m.el)) return;
      try {
        const r = await api('GET', '/api/payments/' + p.id, undefined, {quiet: true}); if (r.order) { S.order = r.order; renderTicket(); }
        if (r.payment.status === 'succeeded') { m.close(); return S.order.status === 'paid' ? successView(r.payment) : payModal('Payment taken.'); }
        if (r.payment.status === 'failed' || r.payment.status === 'cancelled') { m.close(); return payModal(r.payment.message || 'The payment did not go through.'); }
        const w = $('#wMsg', m.el); w && (w.textContent = r.payment.message || 'Waiting for the guest...');
      } catch (e) { /* keep polling */ }
    }
  };
  poll();
}
function successView(p) {
  const o = S.order; const change = p && p.change_cents ? p.change_cents : 0;
  // Payment has completed: dispatch the receipt directly to the configured default printer.
  // This is intentionally fire-and-report so a printer outage never reverses a successful payment.
  if (o && o.id && !S.receiptDispatchingFor?.[o.id]) {
    S.receiptDispatchingFor = S.receiptDispatchingFor || {}; S.receiptDispatchingFor[o.id] = true;
    api('POST', `/receipt/${o.id}/print`, {}).then(() => toast('Receipt sent to the default printer.', 'ok')).catch(err => toast((err && err.message) || 'Payment saved, but receipt printing failed. Use Print receipt to retry.', 'bad'));
  }
  const m = modal({title: 'Paid', body: `<div class="success"><div class="tick">✓</div><div class="bigamt">${money(o.totals.payable_cents)}</div>${change ? `<h3>Change: ${money(change)}</h3>` : ''}${o.points_earned ? `<p><b>${o.points_earned}</b> loyalty points earned.</p>` : ''}<p class="muted">${esc(o.number)}</p></div>`, footer: `<a class="btn" href="/pos">Menu</a><button class="btn" id="sPrint">Print receipt</button><button class="btn" id="sWhatsApp">WhatsApp PDF</button><a class="btn primary lg" href="/pos/sale">New sale</a>`, onClose: () => location.href = '/pos/sale'});
  m.sticky(); $('#sWhatsApp', m.el).onclick = async () => { const phone = window.prompt('Customer WhatsApp number with country code (digits only, e.g. 2547XXXXXXXX):'); if (!phone) return; const b = $('#sWhatsApp', m.el); b.disabled = true; try { const r = await api('POST', `/receipt/${o.id}/whatsapp`, {phone}); toast(r.message || 'PDF receipt sent on WhatsApp.', 'ok'); } catch (e) { toast((e && e.message) || 'WhatsApp receipt could not be sent. Check WhatsApp setup and customer number.', 'bad'); } finally { if (b) b.disabled = false; } }; $('#sPrint', m.el).onclick = async () => { const b = $('#sPrint', m.el); b.disabled = true; try { await api('POST', `/receipt/${o.id}/print`, {}); toast('Receipt sent to the default printer.', 'ok'); } catch (e) { toast((e && e.message) || 'Could not print receipt. Check Printer Setup.', 'bad'); } finally { if (b) b.disabled = false; } };
}
boot().catch(() => {});
})();
