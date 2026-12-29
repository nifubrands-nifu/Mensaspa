(() => {
const list = $('#list');
const run = async () => { const r = await api('GET', '/api/customers?' + qs({q: $('#q').value}), undefined, {quiet: true});
  list.innerHTML = r.customers.length ? r.customers.map(c => `<button class="tcard" data-c="${c.id}"><b>${esc(c.name)}</b><div class="muted">${esc(c.phone || c.email || '')}</div><div class="row between" style="margin-top:8px"><span class="chip">${esc(c.tier || 'No tier')}</span><b>${c.points} pts</b></div></button>`).join('') : '<div class="empty">No clients found.</div>'; };
$('#q').addEventListener('input', debounce(run, 250)); run();
list.addEventListener('click', e => { const b = e.target.closest('[data-c]'); if (b) detail(+b.dataset.c); });
async function detail(id) {
  const r = await api('GET', '/api/customers/' + id); const c = r.customer;
  const m = modal({title: c.name, size: 'wide', body: `<div class="grid2"><div><dl class="kv"><dt>Phone</dt><dd>${esc(c.phone || '-')}</dd><dt>Email</dt><dd>${esc(c.email || '-')}</dd><dt>Birthday</dt><dd>${esc(c.birthday || '-')}</dd><dt>Card</dt><dd>${esc(c.card_number || '-')}</dd><dt>Tier</dt><dd>${esc(c.tier || '-')}</dd><dt>Points</dt><dd>${c.points}</dd><dt>Visits</dt><dd>${c.visits}</dd><dt>Spent</dt><dd>${money(c.spend_cents)}</dd></dl>
    <h4>Health notes and preferences</h4><p>${esc(c.notes || 'None.')}</p></div>
    <div><h4>Coming up</h4>${r.upcoming.map(a => `<div>${esc(a.when)} <span class="chip">${a.status}</span></div>`).join('') || '<div class="muted">Nothing booked.</div>'}<h4 style="margin-top:14px">Recent visits</h4>${r.orders.map(o => `<div class="row between"><a href="/receipt/${o.id}" target="_blank">${esc(o.date)} · ${esc(o.number)}</a><b>${money(o.total_cents)}</b></div>`).join('') || '<div class="muted">No visits yet.</div>'}<h4 style="margin-top:14px">Points</h4>${r.points_log.map(t => `<div class="row between"><span>${esc(t.date)} ${esc(t.type)} ${esc(t.note || '')}</span><b>${t.points > 0 ? '+' : ''}${t.points}</b></div>`).join('') || '<div class="muted">No movement.</div>'}</div></div>`,
    footer: '<button class="btn" id="cEdit">Edit</button><a class="btn primary" href="/pos/appointments">Appointment book</a>'});
  $('#cEdit', m.el).onclick = () => { m.close(); form(c); };
}
function form(c) {
  c = c || {};
  const m = modal({title: c.id ? 'Edit client' : 'New client', size: 'wide', body: `<div class="grid2"><label class="f"><span>Name</span><input id="fName" value="${esc(c.name || '')}"></label><label class="f"><span>Phone</span><input id="fPhone" type="tel" value="${esc(c.phone || '')}"></label><label class="f"><span>Email</span><input id="fEmail" type="email" value="${esc(c.email || '')}"></label><label class="f"><span>Birthday</span><input id="fBday" type="date" value="${esc(c.birthday || '')}"></label></div><label class="f"><span>Health notes, allergies, preferences</span><textarea id="fNotes">${esc(c.notes || '')}</textarea></label><label class="check"><input type="checkbox" id="fOpt" ${c.marketing_opt_in ? 'checked' : ''}> Happy to receive offers</label>`, footer: '<button class="btn primary" id="fSave">Save</button>'});
  $('#fSave', m.el).onclick = async () => { const b = {name: $('#fName', m.el).value, phone: $('#fPhone', m.el).value, email: $('#fEmail', m.el).value || null, birthday: $('#fBday', m.el).value || null, notes: $('#fNotes', m.el).value, marketing_opt_in: $('#fOpt', m.el).checked};
    try { await api(c.id ? 'PUT' : 'POST', '/api/customers' + (c.id ? '/' + c.id : ''), b); m.close(); toast('Saved.', 'ok'); run(); } catch (e) {} };
}
$('#newC').onclick = () => form();
})();
