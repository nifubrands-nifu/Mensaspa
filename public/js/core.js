/* Shared helpers for every MensaSpa screen. No framework: plain DOM, fetch and template strings. */
window.SPA = window.SPA || {sym: 'KSh'};
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
const money = (c, sym = true) => {
  c = Math.round(Number(c) || 0); const neg = c < 0; let s = (Math.abs(c) / 100).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
  if (s.endsWith('.00')) s = s.slice(0, -3);
  return (neg ? '-' : '') + (sym ? SPA.sym + ' ' : '') + s;
};
const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : 'k' + Date.now() + Math.random().toString(16).slice(2));
const csrf = () => document.querySelector('meta[name=csrf-token]').content;

function toast(msg, kind = '') {
  const t = document.createElement('div'); t.className = 'toast ' + kind; t.textContent = msg;
  $('#toasts').appendChild(t); setTimeout(() => t.remove(), kind === 'bad' ? 6000 : 3000);
}

/** JSON call. Throws on { ok:false } after showing the message, so callers can just await. */
async function api(method, url, body, opts = {}) {
  const headers = {'Accept': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest'};
  if (body !== undefined && method !== 'GET') headers['Content-Type'] = 'application/json';
  if (opts.idem) headers['Idempotency-Key'] = opts.idem;
  if (opts.pin) headers['X-Approval-Pin'] = opts.pin;
  let res;
  try { res = await fetch(url, {method, headers, body: body !== undefined && method !== 'GET' ? JSON.stringify(body) : undefined, credentials: 'same-origin'}); }
  catch (e) { if (!opts.quiet) toast('No connection. Check the network and try again.', 'bad'); throw e; }
  let j = {}; try { j = await res.json(); } catch (e) {}
  if (res.status === 401) { location.href = '/login'; throw new Error('auth'); }
  if (j.code === 'APPROVAL_REQUIRED' && !opts.pin && !opts.noApproval) {
    const pin = await askSupervisor(j.why || j.error);
    if (pin) return api(method, url, body, {...opts, pin});
  }
  if (!res.ok || j.ok === false) {
    const err = new Error(j.error || 'Something went wrong.'); err.code = j.code; err.status = res.status; err.body = j;
    if (!opts.quiet) toast(err.message, 'bad'); throw err;
  }
  return j;
}
/** A supervisor types their PIN to approve something the signed-in person may not do alone. */
function askSupervisor(why) {
  return new Promise(res => {
    let done = false;
    const m = modal({title: 'Supervisor needed', body: `<p>${esc(why || 'This needs approval.')}</p><label class="f"><span>Supervisor PIN</span><input type="password" id="svPin" inputmode="numeric" autocomplete="off" maxlength="8"></label>`, footer: '<button class="btn" id="svNo">Cancel</button><button class="btn primary" id="svOk">Approve</button>', onClose: () => { if (!done) res(null); }});
    const go = () => { const v = m.$('#svPin').value.trim(); if (v.length >= 4) { done = true; m.el.remove(); res(v); } };
    m.$('#svOk').onclick = go; m.$('#svNo').onclick = () => m.close(); m.$('#svPin').addEventListener('keydown', e => { if (e.key === 'Enter') go(); });
  });
}
const qs = o => Object.entries(o).filter(([, v]) => v !== undefined && v !== null && v !== '').map(([k, v]) => encodeURIComponent(k) + '=' + encodeURIComponent(v)).join('&');

/** Modal: modal({title, body (html), footer (html), size, onMount(el)}) -> {el, close()} */
function modal({title, body = '', footer = '', size = '', onMount, onClose}) {
  const ov = document.createElement('div'); ov.className = 'overlay';
  ov.innerHTML = `<div class="modal ${size}" role="dialog" aria-modal="true"><header><h3>${esc(title)}</h3><button class="x" aria-label="Close">×</button></header><div class="body">${body}</div>${footer ? `<footer>${footer}</footer>` : ''}</div>`;
  document.body.appendChild(ov);
  const close = () => { ov.remove(); onClose && onClose(); };
  $('.x', ov).onclick = close; ov.addEventListener('mousedown', e => { if (e.target === ov && !ov.dataset.sticky) close(); });
  const first = $('input:not([type=hidden]),select,textarea', ov); first && setTimeout(() => first.focus(), 30);
  const api_ = {el: ov, close, $: s => $(s, ov), $$: s => $$(s, ov), setBody(h) { $('.body', ov).innerHTML = h; }, setFooter(h) { let f = $('footer', ov); if (!f) { f = document.createElement('footer'); $('.modal', ov).appendChild(f); } f.innerHTML = h; }, sticky() { ov.dataset.sticky = 1; }};
  onMount && onMount(api_);
  return api_;
}
function confirmBox(title, text, okLabel = 'Yes', danger = false) {
  return new Promise(res => {
    const m = modal({title, body: `<p>${esc(text)}</p>`, footer: `<button class="btn" data-n>Cancel</button><button class="btn ${danger ? 'danger' : 'primary'}" data-y>${esc(okLabel)}</button>`, onClose: () => res(false)});
    $('[data-n]', m.el).onclick = () => { m.close(); }; $('[data-y]', m.el).onclick = () => { res(true); m.el.remove(); };
  });
}
const debounce = (fn, ms = 250) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };
const hhmm = s => String(s).slice(11, 16);
const fmtDate = d => d.toISOString().slice(0, 10);

// Admin helpers: colour palettes on forms, confirm-before-submit
document.addEventListener('click', e => {
  const b = e.target.closest('[data-color]'); if (b) { const inp = b.closest('.palette').previousElementSibling; if (inp) { inp.value = b.dataset.color; inp.dispatchEvent(new Event('input')); } }
  const c = e.target.closest('[data-confirm]'); if (c && !confirm(c.dataset.confirm)) e.preventDefault();
});
if ('serviceWorker' in navigator && location.protocol === 'https:') navigator.serviceWorker.register('/sw.js').catch(() => {});

// Lock a screen that has been left alone. Open tickets stay on the server; signing back in picks them up.
(() => {
  if (!window.IDLE_MIN || window.IDLE_MIN <= 0) return;
  let t; const lock = async () => { try { await fetch('/logout', {method: 'POST', headers: {'X-CSRF-TOKEN': csrf(), 'Accept': 'text/html'}, credentials: 'same-origin'}); } catch (e) {} location.href = '/login'; };
  const reset = () => { clearTimeout(t); t = setTimeout(lock, window.IDLE_MIN * 60000); };
  ['click', 'keydown', 'touchstart', 'mousemove', 'scroll'].forEach(e => document.addEventListener(e, reset, {passive: true})); reset();
})();
