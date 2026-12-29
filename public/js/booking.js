/* Public online booking: treatments -> therapist, day and time -> your details -> (deposit) -> done. */
(() => {
const S = {step: 1, cats: [], rules: {}, picked: [], staff: null, staffId: null, any: true, date: null, time: null, slots: [], biz: {}};
const stage = document.getElementById('stage'), steps = document.getElementById('steps');
const pub = async (method, url, body) => {
  const res = await fetch(url, {method, headers: {'Accept': 'application/json', 'Content-Type': 'application/json'}, body: body ? JSON.stringify(body) : undefined});
  const j = await res.json().catch(() => ({})); if (!res.ok || j.ok === false) { const e = new Error(j.error || 'Something went wrong. Please try again.'); e.body = j; throw e; } return j;
};
const svcById = id => S.cats.flatMap(c => c.services).find(s => s.id === id);
const sel = () => S.picked.map(p => { const s = svcById(p.id); const v = p.variant ? s.variants.find(v => v.id === p.variant) : null; return {s, v, price: v ? v.price_cents : s.price_cents, dur: v ? v.duration_min : s.duration_min}; });
const total = () => sel().reduce((a, x) => a + x.price, 0), mins = () => sel().reduce((a, x) => a + x.dur, 0);
const bar = i => steps.innerHTML = [1, 2, 3, 4].map(n => `<i class="${n <= i ? 'on' : ''}"></i>`).join('');
const itemsJson = () => S.picked.map((p, i) => ({service_id: p.id, variant_id: p.variant || null, staff_id: S.staffId || null}));

async function boot() {
  const r = await pub('GET', '/api/public/services'); S.cats = r.categories; S.rules = r.rules; S.biz = r.business; SPA.sym = r.business.currency;
  document.getElementById('bizPhone').textContent = r.business.phone || ''; step1();
}
function step1() {
  bar(1); S.step = 1;
  stage.innerHTML = `<h2 class="display">Choose your treatment</h2>${S.cats.map(c => `<div class="catname"><i style="background:${c.color}"></i>${esc(c.name)}</div>${c.services.map(s => {
    const p = S.picked.find(x => x.id === s.id);
    return `<div class="svc ${p ? 'on' : ''}" data-s="${s.id}"><div class="b"><b>${esc(s.name)}</b><small>${s.duration_min} min${s.description ? ' · ' + esc(s.description) : ''}</small>${p && s.variants.length ? `<div class="row" style="margin-top:8px">${s.variants.map(v => `<button class="btn sm ${p.variant === v.id ? 'navy' : ''}" data-v="${v.id}">${esc(v.name)} · ${money(v.price_cents)}</button>`).join('')}</div>` : ''}</div><div class="pr">${s.variants.length ? 'from ' + money(Math.min(s.price_cents, ...s.variants.map(v => v.price_cents))) : money(s.price_cents)}</div></div>`; }).join('')}`).join('')}
    <div class="stickybar"><div><b>${S.picked.length} selected</b> · ${mins()} min · ${money(total())}</div><button class="btn primary lg" id="next1" ${S.picked.length ? '' : 'disabled'}>Continue</button></div>`;
}
stage.addEventListener('click', async e => {
  const v = e.target.closest('[data-v]'); if (v) { const row = e.target.closest('[data-s]'); S.picked.find(x => x.id === +row.dataset.s).variant = +v.dataset.v; e.stopPropagation(); return step1(); }
  const s = e.target.closest('[data-s]'); if (s && S.step === 1) { const id = +s.dataset.s; const i = S.picked.findIndex(x => x.id === id); const sv = svcById(id);
    if (i >= 0) S.picked.splice(i, 1); else S.picked.push({id, variant: sv.variants.length ? sv.variants[0].id : null}); return step1(); }
  if (e.target.id === 'next1') return step2();
  const st = e.target.closest('[data-st]'); if (st) { S.staffId = st.dataset.st ? +st.dataset.st : null; S.time = null; S.slots = []; $$('.stf button').forEach(b => b.classList.toggle('on', b === st)); return loadSlots(); }
  const d = e.target.closest('[data-d]'); if (d) { S.date = d.dataset.d; S.time = null; $$('.days button').forEach(b => b.classList.toggle('on', b === d)); return loadSlots(); }
  const t = e.target.closest('[data-t]'); if (t) { S.time = t.dataset.t; $$('.slots button').forEach(b => b.classList.toggle('on', b === t)); const n = $('#next2'); n && (n.disabled = false); }
  if (e.target.id === 'next2') return step3();
  if (e.target.id === 'back') return S.step === 2 ? step1() : step2();
});
async function step2() {
  bar(2); S.step = 2; S.date = S.date || new Date().toLocaleDateString('en-CA'); S.time = null;
  stage.innerHTML = '<div class="empty">One moment...</div>';
  const r = await pub('GET', '/api/public/staff?services=' + S.picked.map(p => p.id).join(','));
  S.staff = r.staff; S.any = r.any;
  if (!S.staff.length) { stage.innerHTML = '<h2 class="display">Sorry</h2><p>No therapist can do that combination online. Please call us' + (S.biz.phone ? ' on ' + esc(S.biz.phone) : '') + '.</p><button class="btn" id="back">Back</button>'; return; }
  if (!S.any && !S.staffId) S.staffId = S.staff[0].id;
  const days = Array.from({length: Math.min(S.rules.max_days, 30)}, (_, i) => { const d = new Date(); d.setDate(d.getDate() + i); return d; });
  stage.innerHTML = `<h2 class="display">Who and when?</h2><p class="muted">${sel().map(x => esc(x.s.name)).join(' + ')} · ${mins()} min</p>
    <div class="eyebrow" style="margin:14px 0 8px">Therapist</div><div class="stf">${S.any ? `<button data-st="" class="${!S.staffId ? 'on' : ''}"><span class="avatar" style="background:#072D59">★</span>Any available</button>` : ''}${S.staff.map(s => `<button data-st="${s.id}" class="${S.staffId === s.id ? 'on' : ''}"><span class="avatar" style="background:${s.color}">${esc(s.name.split(' ').map(x => x[0]).slice(0, 2).join(''))}</span><span style="text-align:left">${esc(s.name)}${s.title ? `<br><small class="muted">${esc(s.title)}</small>` : ''}</span></button>`).join('')}</div>
    <div class="eyebrow" style="margin:18px 0 8px">Day</div><div class="days">${days.map(d => { const k = d.toLocaleDateString('en-CA'); return `<button data-d="${k}" class="${k === S.date ? 'on' : ''}"><small>${d.toLocaleDateString(undefined, {weekday: 'short'})}</small>${d.getDate()}<small>${d.toLocaleDateString(undefined, {month: 'short'})}</small></button>`; }).join('')}</div>
    <div class="eyebrow" style="margin:18px 0 8px">Time</div><div id="slots" class="slots"></div>
    <div class="stickybar"><button class="btn" id="back">Back</button><button class="btn primary lg" id="next2" disabled>Continue</button></div>`;
  loadSlots();
}
async function loadSlots() {
  const box = $('#slots'); if (!box) return; box.innerHTML = '<span class="muted">Checking availability...</span>';
  try {
    const r = await pub('GET', '/api/public/slots?' + qs({date: S.date, items: JSON.stringify(itemsJson())})); S.slots = r.slots;
    box.innerHTML = r.slots.length ? r.slots.map(s => `<button data-t="${s.time}" class="${s.time === S.time ? 'on' : ''}">${s.time}</button>`).join('') : '<span class="muted">Nothing free on this day. Try another day or therapist.</span>';
  } catch (e) { box.innerHTML = `<span class="err">${esc(e.message)}</span>`; }
}
function step3() {
  bar(3); S.step = 3;
  stage.innerHTML = `<h2 class="display">Your details</h2><p><b>${new Date(S.date + 'T12:00').toLocaleDateString(undefined, {weekday: 'long', day: 'numeric', month: 'long'})} at ${S.time}</b> · ${money(total())}</p>
    <div class="grid2"><label class="f"><span>Full name</span><input id="cName" autocomplete="name"></label><label class="f"><span>Phone (we text you here)</span><input id="cPhone" type="tel" autocomplete="tel" placeholder="07xx xxx xxx"></label></div>
    <label class="f"><span>Email (for your confirmation)</span><input id="cEmail" type="email" autocomplete="email"></label>
    <label class="f"><span>Anything we should know? Allergies, injuries, pressure...</span><textarea id="cNote"></textarea></label>
    <label class="check"><input type="checkbox" id="cWa" checked> Send my confirmation and reminder on WhatsApp</label>
    <label class="check"><input type="checkbox" id="cOpt"> Send me offers and news</label><div id="cErr" class="err"></div>
    <div class="stickybar"><button class="btn" id="back3">Back</button><button class="btn primary lg" id="book">Book now</button></div>`;
  $('#back3').onclick = step2;
  $('#book').onclick = async () => {
    const b = $('#book'); b.disabled = true; $('#cErr').textContent = '';
    try {
      const r = await pub('POST', '/api/public/bookings', {name: $('#cName').value, phone: $('#cPhone').value, email: $('#cEmail').value || null, notes: $('#cNote').value, marketing_opt_in: $('#cOpt').checked, whatsapp_opt_in: $('#cWa').checked, terms_accepted: !!$('#termsAccept')?.checked, starts_at: S.date + ' ' + S.time, items: itemsJson()});
      S.booking = r; r.status === 'pending' && r.methods.length ? step4(r) : done(r);
    } catch (e) { $('#cErr').textContent = e.body && e.body.fields ? Object.values(e.body.fields)[0][0] : e.message; b.disabled = false; if (e.body && e.body.code === 'SLOT_TAKEN') { setTimeout(step2, 1800); } }
  };
}
function step4(r) {
  bar(4); S.step = 4;
  stage.innerHTML = `<h2 class="display">Pay your deposit</h2><p>To hold <b>${esc(r.starts_at)}</b> we need a deposit of <b>${money(r.deposit_cents)}</b>. It comes off your bill. Your slot is held for 30 minutes.</p>
    <div class="methods">${r.methods.map(m => `<button data-pm="${m.code}">${esc(m.label)}</button>`).join('')}</div><div id="pmForm"></div>`;
  stage.querySelectorAll('[data-pm]').forEach(b => b.onclick = () => {
    stage.querySelectorAll('[data-pm]').forEach(x => x.classList.toggle('on', x === b)); const m = r.methods.find(x => x.code === b.dataset.pm);
    $('#pmForm').innerHTML = `${(m.fields || []).map(f => `<label class="f"><span>${esc(f.label)}</span><input id="pf_${f.key}" type="text" ${f.key === 'phone' ? 'value="' + esc($('#cPhone') ? $('#cPhone').value : '') + '"' : ''}></label>`).join('')}<button class="btn green lg block" id="payGo">Pay ${money(r.deposit_cents)}</button><div id="payErr" class="err"></div>`;
    $('#payGo').onclick = async () => { $('#payGo').disabled = true; try { const body = {token: r.token, provider: m.code}; (m.fields || []).forEach(f => body[f.key] = $('#pf_' + f.key).value || null); const p = await pub('POST', `/api/public/bookings/${r.ref}/deposit`, body); waitPay(r, p.payment); } catch (e) { $('#payErr').textContent = e.message; $('#payGo').disabled = false; } };
  });
}
function waitPay(r, p) {
  stage.innerHTML = `<div class="waiting"><div class="spinner"></div><h3>Waiting for your payment</h3><p id="wm">${esc(p.message || 'Check your phone and enter your PIN.')}</p>${p.redirect_url ? `<p><a class="btn primary" href="${esc(p.redirect_url)}" target="_blank" rel="noopener">Open the payment page</a></p>` : ''}</div>`;
  let n = 0; const t = setInterval(async () => { if (++n > 100) { clearInterval(t); return; }
    try { const s = await pub('GET', `/api/public/bookings/${r.ref}/status?token=${r.token}`); if (s.status !== 'pending') { clearInterval(t); done({...r, status: s.status}); }
      else if (s.payment && s.payment.status === 'failed') { clearInterval(t); stage.innerHTML = `<div class="flash bad">${esc(s.payment.message || 'The payment did not go through.')}</div>`; step4(r); } } catch (e) {} }, 3000);
}
function done(r) {
  bar(4); const ok = r.status !== 'cancelled';
  stage.innerHTML = `<div class="success"><div class="tick">✓</div><h2 class="display">${r.status === 'booked' ? 'Request received' : "You're booked"}</h2><p><b>${esc(r.starts_at || '')}</b></p><p>Reference <b>${esc(r.ref)}</b>. ${r.status === 'booked' ? 'We will confirm shortly.' : 'We have sent you a confirmation.'}</p><p><a class="btn primary" href="${esc(r.manage_url || '/book/' + r.ref + '?t=' + r.token)}">View or cancel my booking</a></p></div>`;
}
boot().catch(e => stage.innerHTML = `<div class="empty">${esc(e.message)}</div>`);
})();
