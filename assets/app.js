const root = document.documentElement, $ = s => document.querySelector(s);
const theme = t => { root.dataset.theme = t; try { localStorage.ansurTheme = t; } catch { } };
try { if (localStorage.ansurTheme) root.dataset.theme = localStorage.ansurTheme; } catch { }
$('#theme')?.addEventListener('click', () => theme(root.dataset.theme == 'light' ? 'dark' : 'light'));
$('#menu')?.addEventListener('click', e => { e.stopPropagation(); $('#side').classList.toggle('open'); });
document.addEventListener('click', e => { if (!e.target.closest('#side')) $('#side')?.classList.remove('open'); });
document.addEventListener('keydown', e => { if (e.key == 'Escape') $('#side')?.classList.remove('open'); });

// Ask before anything that is hard to take back
document.addEventListener('submit', e => {
  const f = e.target, m = e.submitter?.dataset.confirm || f.dataset.confirm, d = $('#ask');
  if (m && !f.dataset.sure) {
    e.preventDefault(); d.querySelector('p').textContent = m; d.showModal(); const by = e.submitter;
    d.querySelectorAll('button').forEach(b => b.onclick = () => { d.close(); if (b.value == 'yes') { f.dataset.sure = 1; f.requestSubmit(by || undefined); } }); return;
  }
  if (f.method == 'post') setTimeout(() => f.querySelectorAll('button').forEach(b => b.disabled = true));       // no double payments from a double click
});
addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
document.querySelectorAll('[data-auto] select').forEach(s => s.addEventListener('change', () => s.form.requestSubmit()));
const tip = $('#tip'); document.addEventListener('pointermove', e => { const t = e.target.closest?.('[data-tip]'); if (!t) return tip && (tip.hidden = true); tip.textContent = t.dataset.tip; tip.hidden = false; tip.style.left = Math.min(e.clientX + 14, innerWidth - tip.offsetWidth - 8) + 'px'; tip.style.top = e.clientY - 44 + 'px'; });

const rm = (x, d = 0) => 'RM' + x.toLocaleString('en-MY', { minimumFractionDigits: d, maximumFractionDigits: d });
// Fills the 30 squares of the month
const squares = (box, days, more) => { if (!box) return; [...box.children].forEach((s, i) => s.className = i < Math.round(days) ? 'used' : i < Math.round(days + more) ? 'more' : ''); box.setAttribute('aria-label', (days + more).toFixed(1) + ' of 30 days of pay go to pay later'); };
// Home page: works without an account, nothing is sent anywhere
const lc = $('#calc'); if (lc) {
  const g = i => +$('#' + i).value || 0, tight = +lc.dataset.tight, heavy = +lc.dataset.heavy;
  const draw = () => { const pay = g('lp'), now = g('ln'), buy = g('lb') / g('lm'), a = now / pay * 30, b = buy / pay * 30, share = (now + buy) / pay * 100, s = $('#ls');
    $('#op').textContent = rm(pay); $('#on').textContent = rm(now); $('#ob').textContent = rm(g('lb')); $('#om').textContent = g('lm') + (g('lm') == 1 ? ' month' : ' months'); squares($('#lg'), a, b);
    s.textContent = (a + b).toFixed(1) + ' days of your month'; s.className = 'say ' + (share >= heavy ? 'bad' : share >= tight ? 'mid' : 'ok'); $('#lx').textContent = share >= heavy ? 'That is ' + share.toFixed(0) + '% of your money gone before the month starts. Too much.' : share >= tight ? share.toFixed(0) + '% of your money. Tight. One surprise and you are late.' : share.toFixed(0) + '% of your money. You can carry this.'; };
  lc.addEventListener('input', draw); draw();
}
// "If I buy this": the server does the maths, so there is only one set of rules
const wf = $('#whatif'); if (wf) {
  let w, n = 0; const go = async () => { const me = ++n; try { const r = await fetch(wf.dataset.url, { method: 'POST', body: new FormData(wf) }), d = await r.json(); if (me != n) return; $('#wout').innerHTML = d.html; $('#elsewhere').href = d.link; } catch { if (me == n) $('#wout').textContent = 'The answer is not available right now. Please try again.'; } };
  wf.addEventListener('input', () => { clearTimeout(w); w = setTimeout(go, 250); }); go();
}
// A little burst wherever a button or link is pressed
document.addEventListener('click', e => { if (!e.clientX || matchMedia('(prefers-reduced-motion:reduce)').matches || !e.target.closest('button,a')) return; const box = e.target.closest('dialog') || document.body; for (let i = 0; i < 12; i++) { const d = document.createElement('i'), a = i / 12 * 6.28, l = 40 + Math.random() * 55; d.className = 'bit'; d.style.cssText = `left:${e.clientX - 5}px;top:${e.clientY - 5}px;background:${['#f5bd45', '#0b4a33', '#c3e2cf'][i % 3]};--x:${Math.cos(a) * l}px;--y:${Math.sin(a) * l}px`; box.append(d); setTimeout(() => d.remove(), 720); } });
// Back keeps the filters of the list you came from
$('.back')?.addEventListener('click', e => { try { const a = new URL(document.referrer), b = new URL(e.currentTarget.href); if (a.origin == b.origin && a.pathname == b.pathname && a.search && a.pathname != location.pathname && !e.ctrlKey && !e.metaKey && !e.shiftKey) { e.preventDefault(); history.back(); } } catch { } });
// Numbers count up when a page opens
if (!matchMedia('(prefers-reduced-motion:reduce)').matches) document.querySelectorAll('.kpi strong,.hero .fig').forEach(el => { if (el.children.length) return; const t = el.textContent, m = /[\d,]*\.?\d+/.exec(t); if (!m || m[0].length < 2 || /[a-z]{3}/i.test(t)) return; const x = +m[0].replace(/,/g, ''), d = (m[0].split('.')[1] || '').length, z = performance.now(), f = n => { const k = Math.min(1, Math.max(0, (n - z) / 700)); el.textContent = k < 1 ? t.slice(0, m.index) + (x * (1 - (1 - k) ** 3)).toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d }) + t.slice(m.index + m[0].length) : t; if (k < 1) requestAnimationFrame(f); }; requestAnimationFrame(f); });
$('#print')?.addEventListener('click', () => print());
document.querySelectorAll('[data-login]').forEach(b => b.onclick = () => { $('#email').value = b.dataset.login; $('#password').value = b.dataset.pass; b.form ? 0 : 0; $('#login').requestSubmit(); });

// Home page 1: a round window follows the pointer and shows the real price under the tag
const lens = $('#lens'), calm = matchMedia('(prefers-reduced-motion:reduce)').matches;
if (lens) {
  const real = $('#real'), set = (k, v) => lens.style.setProperty(k, v); let held = false, seen = true, tx = 72, ty = 44, x = tx, y = ty, t = -5, last = tx;
  lens.addEventListener('pointermove', e => { if (e.target.closest('.foot')) return; const b = lens.getBoundingClientRect(); held = true; tx = (e.clientX - b.left) / b.width * 100; ty = (e.clientY - b.top) / b.height * 100; });
  lens.addEventListener('pointerleave', () => held = false);
  const flip = () => { const on = !lens.classList.contains('all'); lens.classList.toggle('all', on); lens.classList.toggle('back', !on); document.body.classList.toggle('deep', on); if (!on) setTimeout(() => lens.classList.remove('back'), 650); real.textContent = on ? 'Show the shop price' : 'Show the real price'; real.setAttribute('aria-pressed', on); };
  real.addEventListener('click', flip); new IntersectionObserver(e => seen = e[0].isIntersecting).observe(lens);
  const loop = T => { if (seen && !lens.matches('.all,.back')) { if (!held) { tx = 56 + Math.sin(T / 1700) * 27; ty = 42 + Math.sin(T / 1150) * 11; } x += (tx - x) * .11; y += (ty - y) * .11; t += (-4 + Math.max(-5, Math.min(5, (x - last) * 3)) - t) * .06; last = x; set('--x', x + '%'); set('--y', y + '%'); set('--t', t + 'deg'); } requestAnimationFrame(loop); };
  if (!calm) requestAnimationFrame(loop);
}
// Home page 2: scrolling spends one month of pay, square by square. 3: the sentence lights up word by word
const mon = $('#month'); if (mon && !calm) {
  const L = [...mon.querySelectorAll('.lines>div')], D = [...mon.querySelectorAll('.cal i')], R = [...mon.querySelectorAll('.slip li')], W = [...document.querySelectorAll('#say span')]; let at = -1;
  const run = () => {
    const b = mon.getBoundingClientRect(), k = Math.max(0, Math.min(L.length - 1, Math.floor(-b.top / (b.height - innerHeight) * L.length)));
    if (k != at) { at = k; const a = +L[k].dataset.a, z = +L[k].dataset.b; L.forEach((l, i) => { l.className = i == k ? 'on' : i < k ? 'past' : ''; l.setAttribute('aria-hidden', i != k); }); R.forEach((r, i) => r.classList.toggle('on', i < k)); D.forEach((d, i) => { d.className = i < Math.round(a) ? 'used' : i < Math.round(a + z) ? 'bill' : ''; d.style.transitionDelay = z && i >= Math.round(a) ? (i - Math.round(a)) * 28 + 'ms' : '0ms'; }); $('#sum').textContent = rm(a * mon.dataset.day, 2); $('#sumd').textContent = a.toFixed(1); }
    const s = $('#say').getBoundingClientRect(), p = (innerHeight * .82 - s.top) / (s.height * .78); W.forEach((w, i) => w.style.setProperty('--o', Math.max(.14, Math.min(1, (p * W.length - i)))));
  };
  let busy = false; addEventListener('scroll', () => { if (!busy) { busy = true; requestAnimationFrame(() => { busy = false; run(); }); } }, { passive: true }); addEventListener('resize', run); run();
}
// My money: the labels follow "student" or "working"
const mm = $('#mymoney'); if (mm) { const w = JSON.parse(mm.dataset.words); document.querySelectorAll('[name=life]').forEach(r => r.addEventListener('change', () => { const a = $('#monthly_income').parentNode; a.querySelector('span').textContent = w[r.value].income; a.querySelector('small').textContent = w[r.value].help; $('#payday').parentNode.querySelector('span').textContent = w[r.value].day + ' (day of the month)'; })); }
