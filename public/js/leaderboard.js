/* Leaderboard: podium for the top three and the rest ranked below. Used in the back office, the staff portal and on wall screens. */
(() => {
const C = Object.assign({url: '/api/leaderboard', rotate: false, dark: false, tabs: true}, window.LB || {});
const root = $('#lb'); if (!root) return;
const PERIODS = [['day', 'Today'], ['week', 'This week'], ['month', 'This month']]; const METRICS = [['earned', 'Earnings'], ['sales', 'Sales'], ['treatments', 'Treatments'], ['rating', 'Rating']];
let period = 'day', metric = 'earned', data = null, pi = 0;
const val = (r, m) => m === 'earned' ? (r.earned === null ? r.treatments + ' treatments' : money(r.earned)) : m === 'sales' ? (r.sales === null ? '-' : money(r.sales)) : m === 'treatments' ? r.treatments + '' : (r.rating ? r.rating.toFixed(2) + ' ★ (' + r.ratings + ')' : '-');
async function load() { try { data = await api('GET', C.url + '?' + qs({period, metric}), undefined, {quiet: true}); draw(); } catch (e) { root.innerHTML = '<div class="empty">Leaderboard is not available here.</div>'; } }
function draw() {
  const rows = data.rows.filter(r => metric !== 'rating' || r.rating); const top = rows.slice(0, 3); const medals = ['🥇', '🥈', '🥉'];
  const order = top.length === 3 ? [1, 0, 2] : top.map((_, i) => i);
  root.innerHTML = `${C.tabs ? `<div class="row" style="margin-bottom:12px">${PERIODS.map(p => `<button class="btn sm ${p[0] === period ? 'navy' : ''}" data-p="${p[0]}">${p[1]}</button>`).join('')}<span style="flex:1"></span>${METRICS.map(m => `<button class="btn sm ${m[0] === metric ? 'primary' : ''}" data-m="${m[0]}">${m[1]}</button>`).join('')}</div>` : `<h2 class="display" style="margin-bottom:10px">${PERIODS.find(p => p[0] === period)[1]}: ${METRICS.find(m => m[0] === metric)[1]}</h2>`}
  ${rows.length ? `<div class="podium">${order.map(i => { const r = top[i]; return `<div class="pod p${i + 1}" style="${C.dark ? 'color:var(--navy-950)' : ''}"><div class="medal">${medals[i]}</div><div class="avatar" style="background:${r.color};margin:6px auto;width:52px;height:52px;font-size:18px">${esc(r.name.split(' ').map(x => x[0]).slice(0, 2).join(''))}</div><div class="who">${esc(r.name)}</div><div class="muted">${esc(r.title || '')}</div><div class="amt">${val(r, metric)}</div></div>`; }).join('')}</div>
  <div style="border-radius:12px;overflow:hidden;${C.dark ? 'color:var(--ink-900)' : ''}">${rows.map(r => `<div class="rank"><b style="font-size:18px">${r.rank}</b><div><b>${esc(r.name)}</b> <span class="muted">${r.treatments} treatments${r.rating ? ' · ' + r.rating.toFixed(1) + ' ★' : ''}</span><div class="bar"><i style="width:${r.pct}%"></i></div></div><b>${val(r, metric)}</b></div>`).join('')}</div>` : '<div class="empty">Nothing recorded for this period yet.</div>'}`;
}
root.addEventListener('click', e => { const p = e.target.closest('[data-p]'), m = e.target.closest('[data-m]'); if (p) period = p.dataset.p; if (m) metric = m.dataset.m; if (p || m) load(); });
if (C.rotate) { setInterval(() => { pi = (pi + 1) % PERIODS.length; period = PERIODS[pi][0]; load(); }, 20000); }
setInterval(load, 60000); load();
})();
