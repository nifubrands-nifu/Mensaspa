/* The room board: who is in which room, the countdown, extra-time requests, and bookings about to start. */
(() => {
const L = Object.assign({url: '/api/sessions/live', readonly: false}, window.LIVE || {});
let data = {sessions: [], board: [], upcoming: []};
const fmt = sec => { const a = Math.abs(sec), m = Math.floor(a / 60), r = a % 60; return (sec < 0 ? '+' : '') + m + ':' + String(r).padStart(2, '0'); };
const left = s => Math.round((Date.parse(s.planned_end_at) - Date.now()) / 1000);
async function load() { try { data = await api('GET', L.url, undefined, {quiet: true}); draw(); } catch (e) {} }
function draw() {
  const reqs = data.sessions.filter(s => s.extension_requested_steps);
  let h = '';
  if (reqs.length && !L.readonly) h += reqs.map(s => `<div class="reqbar"><b>${esc(s.staff)} asks to add ${s.extension_requested_steps} step(s)</b> for ${esc(s.client || 'the guest')} in ${esc(s.room || 'no room')}<span style="flex:1"></span><button class="btn sm green" data-ap="${s.id}">Approve</button><button class="btn sm" data-no="${s.id}">Not now</button></div>`).join('');
  h += data.board.map(sec => `<div class="sec"><h3><i class="swatch" style="background:${sec.color}"></i> ${esc(sec.name)} <span class="muted" style="font-size:13px;font-family:var(--font-body)">${sec.rooms.filter(r => r.busy).length} of ${sec.rooms.length} in use</span></h3><div class="rooms">${sec.rooms.map(r => card(r)).join('') || '<div class="muted">No rooms</div>'}</div></div>`).join('') || '<div class="empty">Add rooms and sections in the back office.</div>';
  if (!L.readonly && data.upcoming && data.upcoming.length) h += `<div class="sec"><h3>Starting soon</h3><div class="tablewrap"><table class="t"><tbody>${data.upcoming.map(u => `<tr><td><b>${u.at}</b>${u.late ? ' <span class="chip chip-warn">late</span>' : ''}</td><td>${esc(u.client)}<div class="muted">${esc(u.service)}</div></td><td>${esc(u.staff || '')}</td><td>${esc(u.room || '')}</td><td class="r"><button class="btn sm green" data-go="${u.appointment_id}" data-room="${u.room_id || ''}">Check in and start</button></td></tr>`).join('')}</tbody></table></div></div>`;
  $('#board').innerHTML = h; tick();
}
function card(r) {
  if (!r.busy) return `<div class="room"><div class="nm">${esc(r.name)}<span class="chip chip-ok">Free</span></div>${r.next ? `<div class="muted">Next: ${r.next.at} ${esc(r.next.client || '')}<br>${esc(r.next.service || '')}</div>` : '<div class="muted">Nothing booked soon</div>'}</div>`;
  const s = r.session;
  return `<div class="room busy" data-end="${s.planned_end_at}"><div class="nm">${esc(r.name)}<span class="chip chip-blue">In use</span></div><div class="cd" data-cd="${s.planned_end_at}">--:--</div>
  <div><b>${esc(s.client || 'Guest')}</b><div class="muted">${esc(s.service || '')} · ${esc(s.staff || '')}</div></div>
  ${L.readonly ? '' : `<div class="row" style="margin-top:auto"><button class="btn sm danger" data-stop="${s.id}">Stop</button><button class="btn sm" data-ext="${s.id}">+15 min</button><a class="btn sm" href="/pos/sale?order=${s.order_id}">Ticket</a></div>`}</div>`;
}
function tick() { $$('.room.busy').forEach(el => { const sec = Math.round((Date.parse(el.dataset.end) - Date.now()) / 1000); el.querySelector('.cd').textContent = fmt(sec); el.classList.toggle('low', sec <= 600 && sec > 0); el.classList.toggle('over', sec <= 0); }); }
setInterval(tick, 1000); setInterval(load, 10000);
document.addEventListener('click', async e => {
  const b = e.target.closest('[data-stop],[data-ext],[data-ap],[data-no],[data-go]'); if (!b || L.readonly) return;
  try {
    if (b.dataset.stop) await api('POST', `/api/sessions/${b.dataset.stop}/stop`);
    if (b.dataset.ext) { try { await api('POST', `/api/sessions/${b.dataset.ext}/extend`, {steps: 1}, {quiet: true}); toast('15 minutes added to the bill.', 'ok'); } catch (er) { if (er.code === 'EXTENSION_CONFLICT') { if (await confirmBox('Next booking in the way', er.message, 'Add anyway', true)) await api('POST', `/api/sessions/${b.dataset.ext}/extend`, {steps: 1, force: true}); } else toast(er.message, 'bad'); } }
    if (b.dataset.ap) await api('POST', `/api/sessions/${b.dataset.ap}/approve`);
    if (b.dataset.no) await api('POST', `/api/sessions/${b.dataset.no}/dismiss`);
    if (b.dataset.go) { const r = await api('POST', `/api/sessions/start-appointment/${b.dataset.go}`, {room_id: b.dataset.room || null}); toast('Started.', 'ok'); }
    load();
  } catch (er) {}
});
load();
})();
