/* The appointment book: therapists as columns, the day as rows. Click an empty slot to book, click a block to act on it. */
(() => {
const PPM = 1.15; // pixels per minute
const S = {date: new Date().toLocaleDateString('en-CA'), data: null, catalog: null, staff: []};
const COLORS = {pending: '#9aa5b8', booked: null, confirmed: null, checked_in: '#2E9E48', in_service: '#2E9E48', completed: '#7b8aa3', no_show: '#C0392B'};
const toMin = t => +t.slice(0, 2) * 60 + +t.slice(3, 5);
const dtLabel = d => new Date(d + 'T12:00').toLocaleDateString(undefined, {weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'});
async function load() {
  if (!S.catalog) { S.catalog = await api('GET', '/api/catalog'); SPA.sym = S.catalog.settings.currency_symbol; }
  S.data = await api('GET', '/api/appointments?date=' + S.date); draw();
}
function draw() {
  const D = S.data; $('#title').textContent = dtLabel(S.date); $('#date').value = S.date;
  const open = toMin(D.open) - 30, close = toMin(D.close) + 30; const H = (close - open) * PPM;
  const hours = []; for (let m = Math.ceil(open / 60) * 60; m <= close; m += 30) hours.push(m);
  const head = `<div class="cal__head"><div class="gut"></div>${D.staff.map(s => `<div style="border-top:4px solid ${s.color}">${esc(s.name)}</div>`).join('')}${D.staff.length ? '' : '<div>No therapists yet. Add staff in the back office.</div>'}</div>`;
  const gut = `<div class="cal__gut" style="height:${H}px">${hours.filter(m => m % 60 === 0).map(m => `<span style="top:${(m - open) * PPM}px">${String(m / 60).padStart(2, '0')}:00</span>`).join('')}</div>`;
  const cols = D.staff.map(s => {
    let off = ''; let cursor = open;
    const wins = s.windows.map(w => [toMin(w[0]), toMin(w[1])]).sort((a, b) => a[0] - b[0]);
    wins.forEach(w => { if (w[0] > cursor) off += `<div class="cal__off" style="top:${(cursor - open) * PPM}px;height:${(w[0] - cursor) * PPM}px"></div>`; cursor = Math.max(cursor, w[1]); });
    if (cursor < close) off += `<div class="cal__off" style="top:${(cursor - open) * PPM}px;height:${(close - cursor) * PPM}px"></div>`;
    if (!wins.length) off = `<div class="cal__off" style="top:0;height:${H}px"></div>`;
    s.off.forEach(o => off += `<div class="cal__off" style="top:${(toMin(o[0]) - open) * PPM}px;height:${(toMin(o[1]) - toMin(o[0])) * PPM}px;background:repeating-linear-gradient(45deg,#fde7ea,#fde7ea 6px,#f9d3d9 6px,#f9d3d9 12px)" title="${esc(o[2])}"></div>`);
    const lines = hours.map(m => `<div class="cal__hr ${m % 60 ? 'half' : ''}" style="top:${(m - open) * PPM}px"></div>`).join('');
    const blocks = D.appointments.flatMap(a => a.items.filter(i => i.staff_id === s.id).map(i => {
      const t = toMin(i.starts_at.slice(11)), d = toMin(i.ends_at.slice(11)) - t; const col = COLORS[a.status] || s.color;
      return `<div class="cal__block st-${a.status}" data-a="${a.id}" style="top:${(t - open) * PPM}px;height:${Math.max(26, d * PPM - 2)}px;background:${col}"><b>${esc(a.customer_name)}</b><span>${i.starts_at.slice(11)} ${esc(i.name)}</span>${a.client_notes ? '<span>⚠ notes</span>' : ''}</div>`; }));
    return `<div class="cal__col" data-s="${s.id}" style="height:${H}px">${off}${lines}${blocks.join('')}</div>`;
  }).join('');
  let now = ''; if (S.date === new Date().toLocaleDateString('en-CA')) { const n = new Date(); const mm = n.getHours() * 60 + n.getMinutes(); if (mm > open && mm < close) now = `<div class="cal__now" style="top:${(mm - open) * PPM}px"></div>`; }
  $('#cal').innerHTML = head + `<div class="cal__body">${gut}${cols}</div>`; if (now) $('.cal__body').insertAdjacentHTML('beforeend', now);
  S.open = open;
}
$('#cal').addEventListener('click', e => {
  const b = e.target.closest('[data-a]'); if (b) return detail(+b.dataset.a);
  const col = e.target.closest('.cal__col'); if (!col || !window.CAN_MANAGE) return;
  const y = e.clientY - col.getBoundingClientRect().top; const min = Math.round((y / PPM + S.open) / 15) * 15;
  bookingForm({staff_id: +col.dataset.s, time: String(Math.floor(min / 60)).padStart(2, '0') + ':' + String(min % 60).padStart(2, '0')});
});
const shift = n => { const d = new Date(S.date + 'T12:00'); d.setDate(d.getDate() + n); S.date = d.toLocaleDateString('en-CA'); load(); };
$('#prev').onclick = () => shift(-1); $('#next').onclick = () => shift(1); $('#today').onclick = () => { S.date = new Date().toLocaleDateString('en-CA'); load(); };
$('#date').onchange = e => { S.date = e.target.value || S.date; load(); };
$('#newBooking') && ($('#newBooking').onclick = () => bookingForm({}));
setInterval(() => { if (!document.querySelector('.overlay')) load(); }, 60000);

// ---------------------------------------------------------------- one booking
async function detail(id) {
  const a = (await api('GET', '/api/appointments/' + id)).appointment;
  const st = {pending: 'chip-warn', booked: 'chip-blue', confirmed: 'chip-blue', checked_in: 'chip-ok', in_service: 'chip-ok', completed: '', cancelled: 'chip-bad', no_show: 'chip-bad'}[a.status];
  const active = ['pending', 'booked', 'confirmed', 'checked_in', 'in_service'].includes(a.status);
  const m = modal({title: `${a.customer_name}`, size: 'wide', body: `<div class="row between"><span class="chip ${st}">${a.status.replace('_', ' ')}</span><span class="muted">${esc(a.ref)} · ${a.source}</span></div>
    <div class="grid2" style="margin-top:12px"><div><dl class="kv"><dt>When</dt><dd>${a.starts_at.slice(0, 10)} ${a.starts_at.slice(11)}–${a.ends_at.slice(11)}</dd><dt>Phone</dt><dd>${esc(a.customer_phone || '-')}</dd><dt>Email</dt><dd>${esc(a.customer_email || '-')}</dd><dt>Total</dt><dd>${money(a.total_cents)}</dd>${a.deposit_cents ? `<dt>Deposit</dt><dd>${money(a.deposit_paid_cents)} of ${money(a.deposit_cents)}</dd>` : ''}</dl></div>
    <div>${a.items.map(i => `<div style="padding:6px 0;border-bottom:1px solid var(--line)"><b>${esc(i.name)}</b><div class="muted">${i.starts_at.slice(11)}–${i.ends_at.slice(11)} · ${esc(i.staff_name || '?')}${i.room ? ' · ' + esc(i.room) : ''} · ${money(i.price_cents)}</div></div>`).join('')}</div></div>
    ${a.client_notes ? `<div class="flash bad" style="margin-top:12px"><b>Client notes:</b> ${esc(a.client_notes)}</div>` : ''}${a.notes ? `<p><b>Booking note:</b> ${esc(a.notes)}</p>` : ''}`,
    footer: active && window.CAN_MANAGE ? `${['booked', 'pending'].includes(a.status) ? '<button class="btn" data-st="confirmed">Confirm</button>' : ''}${a.deposit_cents > a.deposit_paid_cents && a.status !== 'cancelled' ? '<button class="btn" id="aDep">Take deposit</button>' : ''}${['pending', 'booked', 'confirmed'].includes(a.status) ? '<button class="btn" id="aMove">Move</button><button class="btn" data-st="no_show">No-show</button><button class="btn danger" id="aCancel">Cancel</button>' : ''}${window.CAN_SELL ? `<button class="btn green" id="aIn">${a.order_id ? 'Open at the till' : 'Check in and open ticket'}</button>` : ''}` : (a.order_id && window.CAN_SELL ? '<button class="btn" id="aIn">Open ticket</button>' : '')});
  const set = async (status, reason) => { try { await api('POST', `/api/appointments/${id}/status`, {status, reason}); m.close(); toast('Updated.', 'ok'); load(); } catch (e) {} };
  m.el.addEventListener('click', async e => { const b = e.target.closest('[data-st]'); if (b) set(b.dataset.st); });
  const go = $('#aIn', m.el); go && (go.onclick = async () => { try { const r = await api('POST', `/api/orders/from-appointment/${id}`); location.href = '/pos/sale?order=' + r.order.id; } catch (e) {} });
  const cn = $('#aCancel', m.el); cn && (cn.onclick = () => { const why = prompt('Reason for cancelling?'); if (why) set('cancelled', why); });
  const mv = $('#aMove', m.el); mv && (mv.onclick = () => { m.close(); moveForm(a); });
  const dp = $('#aDep', m.el); dp && (dp.onclick = () => { m.close(); depositForm(a); });
}
function moveForm(a) {
  const m = modal({title: 'Move booking', body: `<div class="grid2"><label class="f"><span>Date</span><input type="date" id="mDate" value="${a.starts_at.slice(0, 10)}"></label><label class="f"><span>Start time</span><input type="time" id="mTime" value="${a.starts_at.slice(11)}" step="900"></label></div><label class="f"><span>Hand the first treatment to</span><select id="mStaff"><option value="">Same therapist</option>${S.data.staff.map(s => `<option value="${s.id}">${esc(s.name)}</option>`).join('')}</select></label>`, footer: '<button class="btn primary" id="mOk">Move</button>'});
  $('#mOk', m.el).onclick = async () => { try { await api('POST', `/api/appointments/${a.id}/move`, {starts_at: $('#mDate', m.el).value + ' ' + $('#mTime', m.el).value, staff_id: $('#mStaff', m.el).value || null}); m.close(); toast('Moved.', 'ok'); S.date = $('#mDate', m.el).value; load(); } catch (e) {} };
}
async function depositForm(a) {
  const methods = (await api('GET', '/api/payment-methods')).methods.filter(x => x.deposit_ok);
  if (!methods.length) return toast('Connect M-Pesa, Airtel or Pesapal under Back office › Payments to take deposits.', 'bad');
  const m = modal({title: 'Booking deposit', body: `<p>Due: <b>${money(a.deposit_cents - a.deposit_paid_cents)}</b></p><label class="f"><span>Method</span><select id="dpM">${methods.map(x => `<option value="${x.code}">${esc(x.label)}</option>`).join('')}</select></label><label class="f"><span>Client phone</span><input id="dpP" type="tel" value="${esc(a.customer_phone || '')}"></label>`, footer: '<button class="btn primary" id="dpGo">Send payment request</button>'});
  $('#dpGo', m.el).onclick = async () => { try { const r = await api('POST', `/api/appointments/${a.id}/deposit`, {provider: $('#dpM', m.el).value, phone: $('#dpP', m.el).value}); m.close(); r.payment.redirect_url ? modal({title: 'Payment page', body: `<p>Send this link to the client:</p><p><a href="${esc(r.payment.redirect_url)}" target="_blank">${esc(r.payment.redirect_url)}</a></p>`}) : toast(r.payment.message || 'Request sent. The booking confirms when the client pays.', 'ok'); load(); } catch (e) {} };
}

// ---------------------------------------------------------------- new booking
function bookingForm(pre) {
  const cat = S.catalog; const rows = []; let client = null;
  const svcOpts = () => cat.categories.filter(c => c.kind === 'service').map(c => `<optgroup label="${esc(c.name)}">${cat.services.filter(s => s.category_id === c.id).map(s => `<option value="${s.id}">${esc(s.name)} · ${money(s.price_cents)}</option>`).join('')}</optgroup>`).join('');
  const m = modal({title: 'New booking', size: 'xl', body: `
    <div class="grid2"><div><label class="f"><span>Find a client</span><input type="search" id="bq" placeholder="Name, phone or card number" autocomplete="off"></label><div id="bres" class="pick" style="display:none;margin-bottom:10px"></div>
      <div class="grid2"><label class="f"><span>Name</span><input id="bName"></label><label class="f"><span>Phone</span><input id="bPhone" type="tel"></label></div><label class="f"><span>Email (for the confirmation)</span><input id="bEmail" type="email"></label><div id="bNotesC" class="flash bad" style="display:none"></div></div>
    <div><div class="grid2"><label class="f"><span>Date</span><input type="date" id="bDate" value="${S.date}"></label><label class="f"><span>Start</span><input type="time" id="bTime" value="${pre.time || '10:00'}" step="900"></label></div>
      <div id="bRows"></div><button class="btn sm" id="bAdd" type="button">+ Add another treatment</button><div class="row" style="margin-top:12px"><button class="btn sm" id="bFind" type="button">Find free times</button><label class="check" style="margin:0"><input type="checkbox" id="bOver"> Outside working hours</label></div><div class="slots" id="bSlots"></div></div></div>
    <label class="f"><span>Booking note</span><input id="bNote" placeholder="Couples massage, first visit..."></label>${''}`,
    footer: '<button class="btn primary lg" id="bSave">Book</button>'});
  const addRow = (staff) => { rows.push({service_id: '', variant_id: '', staff_id: staff || ''}); drawRows(); };
  const drawRows = () => { $('#bRows', m.el).innerHTML = rows.map((r, i) => {
    const svc = cat.services.find(s => s.id === +r.service_id);
    return `<div class="svcrow" data-r="${i}"><label class="f" style="margin:0"><span>Treatment</span><select data-f="service_id"><option value="">Choose...</option>${svcOpts().replace(`value="${r.service_id}"`, `value="${r.service_id}" selected`)}</select></label>
      <label class="f" style="margin:0"><span>Duration</span><select data-f="variant_id" ${svc && svc.variants.length ? '' : 'disabled'}><option value="">${svc ? svc.duration_min + ' min' : '-'}</option>${svc ? svc.variants.map(v => `<option value="${v.id}" ${+r.variant_id === v.id ? 'selected' : ''}>${esc(v.name)} · ${money(v.price_cents)}</option>`).join('') : ''}</select></label>
      <label class="f" style="margin:0"><span>Therapist</span><select data-f="staff_id"><option value="">Any available</option>${S.data.staff.map(s => `<option value="${s.id}" ${+r.staff_id === s.id ? 'selected' : ''}>${esc(s.name)}</option>`).join('')}</select></label>${rows.length > 1 ? `<button class="btn sm danger" data-rm="${i}" type="button">×</button>` : '<span></span>'}</div>`; }).join(''); };
  m.el.addEventListener('change', e => { const f = e.target.dataset.f; if (!f) return; const i = +e.target.closest('[data-r]').dataset.r; rows[i][f] = e.target.value; if (f === 'service_id') { rows[i].variant_id = ''; drawRows(); } });
  m.el.addEventListener('click', e => { const rm = e.target.closest('[data-rm]'); if (rm) { rows.splice(+rm.dataset.rm, 1); drawRows(); } });
  $('#bAdd', m.el).onclick = () => addRow(rows[0] ? rows[0].staff_id : '');
  addRow(pre.staff_id || '');
  const items = () => rows.filter(r => r.service_id).map(r => ({service_id: +r.service_id, variant_id: r.variant_id ? +r.variant_id : null, staff_id: r.staff_id ? +r.staff_id : null}));
  $('#bq', m.el).addEventListener('input', debounce(async e => { const q = e.target.value.trim(); const box = $('#bres', m.el); if (q.length < 2) { box.style.display = 'none'; return; }
    const r = await api('GET', '/api/customers?' + qs({q}), undefined, {quiet: true}); box.style.display = ''; box.innerHTML = r.customers.map(c => `<div class="it" data-c='${esc(JSON.stringify(c))}'><b>${esc(c.name)}</b><span class="muted">${esc(c.phone || '')}</span></div>`).join('') || '<div class="it muted">No client found: fill in the details and a new client is created.</div>'; }, 250));
  $('#bres', m.el).addEventListener('click', e => { const it = e.target.closest('[data-c]'); if (!it) return; client = JSON.parse(it.dataset.c); $('#bName', m.el).value = client.name; $('#bPhone', m.el).value = client.phone || ''; $('#bEmail', m.el).value = client.email || ''; $('#bres', m.el).style.display = 'none';
    const n = $('#bNotesC', m.el); if (client.notes) { n.style.display = ''; n.textContent = 'Client notes: ' + client.notes; } else n.style.display = 'none'; });
  $('#bFind', m.el).onclick = async () => { const it = items(); if (!it.length) return toast('Choose a treatment first.', 'bad');
    try { const r = await api('GET', '/api/appointments/slots?' + qs({date: $('#bDate', m.el).value}) + '&' + it.map((x, i) => Object.entries(x).filter(([, v]) => v).map(([k, v]) => `items[${i}][${k}]=${v}`).join('&')).join('&'));
      $('#bSlots', m.el).innerHTML = r.slots.length ? r.slots.map(s => `<button type="button" data-t="${s.time}">${s.time}</button>`).join('') : '<span class="muted">Nothing free that day for these treatments.</span>'; } catch (e) {} };
  $('#bSlots', m.el).addEventListener('click', e => { const b = e.target.closest('[data-t]'); if (!b) return; $('#bTime', m.el).value = b.dataset.t; $$('#bSlots button', m.el).forEach(x => x.classList.toggle('on', x === b)); });
  $('#bSave', m.el).onclick = async () => { const it = items(); if (!it.length) return toast('Choose a treatment.', 'bad');
    const name = $('#bName', m.el).value.trim(); if (!client && !name) return toast('Enter the client name.', 'bad');
    try { const r = await api('POST', '/api/appointments', {customer_id: client ? client.id : null, customer_name: name, customer_phone: $('#bPhone', m.el).value, customer_email: $('#bEmail', m.el).value || null, starts_at: $('#bDate', m.el).value + ' ' + $('#bTime', m.el).value, items: it, notes: $('#bNote', m.el).value, override_hours: $('#bOver', m.el).checked});
      m.close(); toast('Booked ' + r.appointment.ref, 'ok'); S.date = $('#bDate', m.el).value; load(); } catch (e) {} };
}
load();
})();
