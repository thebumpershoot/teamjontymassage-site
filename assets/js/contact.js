(() => {
  const form = document.getElementById('book-form');
  if (!form) return;
  const $ = s => form.querySelector(s);
  const msg = document.getElementById('book-msg');
  const grid = document.getElementById('bk-grid');
  const slotInput = document.getElementById('b-slot');
  const toStep3 = document.getElementById('bk-to3');
  const prevBtn = document.getElementById('bk-prev'), nextBtn = document.getElementById('bk-next');
  const firstBox = document.getElementById('b-first'), firstWrap = document.getElementById('b-first-wrap'), firstNote = document.getElementById('b-first-note');
  const tf = $('[name=t]'); if (tf) tf.value = String(Date.now());
  const wide = () => window.matchMedia('(min-width: 700px)').matches;
  let from = null, data = null, chosen = null, loading = 0;

  const treatment = () => form.querySelector('[name=treatment]:checked');
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const fmtDay = d => new Date(d + 'T12:00:00').toLocaleDateString('en-GB', {weekday: 'long', day: 'numeric', month: 'long'});

  const syncFirst = () => {
    const t = treatment(); const fm = t && t.dataset.first;
    firstWrap.hidden = !fm;
    if (!fm) firstBox.checked = false;
    firstNote.textContent = fm ? '(' + fm + ' minutes, includes a free postural assessment)' : '';
  };
  form.querySelectorAll('[name=treatment]').forEach(r => r.addEventListener('change', () => { syncFirst(); chosen = null; slotInput.value = ''; }));
  firstBox.addEventListener('change', () => { chosen = null; slotInput.value = ''; });
  syncFirst();

  const show = n => {
    form.querySelectorAll('[data-step]').forEach(f => f.hidden = f.dataset.step !== String(n));
    form.querySelectorAll('[data-step-tab]').forEach(li => {
      const k = Number(li.dataset.stepTab);
      li.toggleAttribute('aria-current', k === n); li.classList.toggle('done', k < n);
    });
    msg.className = 'msg'; msg.textContent = '';
    if (n === 2) load(from);
    if (n === 3) {
      const t = treatment();
      document.getElementById('bk-summary').textContent = t.closest('.bk-t').querySelector('.bk-tn').textContent + ' · ' + fmtDay(chosen.slice(0, 10)) + ' at ' + chosen.slice(11) + ' · ' + t.closest('.bk-t').querySelector('.bk-tp').textContent;
      document.getElementById('bk-submit').textContent = data && data.auto_confirm ? 'Book appointment' : 'Request booking';
      setTimeout(() => document.getElementById('b-name').focus(), 50);
    }
    form.scrollIntoView({block: 'start', behavior: 'smooth'});
  };
  form.querySelectorAll('[data-next]').forEach(b => b.addEventListener('click', () => show(Number(b.dataset.next))));

  const render = () => {
    const days = data.days;
    document.getElementById('bk-range').textContent = days.length ? days[0].label + ' – ' + days[days.length - 1].label : '';
    prevBtn.disabled = !data.prev; nextBtn.disabled = !data.next;
    const anyOpen = days.some(d => d.slots.some(s => s.ok));
    grid.innerHTML = days.map(d => {
      if (d.off) return '<div class="bk-day off"><h3>' + esc(d.label) + '</h3><div class="offnote">' + esc(d.off) + '</div></div>';
      return '<div class="bk-day"><h3>' + esc(d.label) + '</h3>' + d.slots.map(s => {
        const v = d.date + ' ' + s.time;
        return '<button type="button" class="bk-slot" data-v="' + esc(v) + '"' + (s.ok ? '' : ' disabled aria-label="' + esc(s.time) + ' taken"') + ' aria-pressed="' + (v === chosen) + '">' + esc(s.time) + '</button>';
      }).join('') + '</div>';
    }).join('');
    const jump = document.getElementById('bk-jump');
    if (!anyOpen && data.next_open) {
      jump.hidden = false;
      jump.innerHTML = 'No free times in these dates. <a href="#" id="bk-jumplink" style="color:var(--green2)">Jump to the next available: ' + esc(fmtDay(data.next_open)) + '</a>';
      document.getElementById('bk-jumplink').addEventListener('click', e => { e.preventDefault(); load(data.next_open); });
    } else if (!anyOpen) {
      jump.hidden = false; jump.textContent = 'No online times available right now. Message Steve on WhatsApp on 07542 039366 and he\'ll fit you in if he can.';
    } else jump.hidden = true;
    toStep3.disabled = !chosen;
  };

  async function load(start) {
    const t = treatment(); if (!t) return;
    const n = ++loading;
    grid.setAttribute('aria-busy', 'true');
    const q = new URLSearchParams({treatment: t.value, days: wide() ? 7 : 4, first: firstBox.checked ? 1 : 0});
    if (start) q.set('from', start);
    try {
      const r = await fetch('/api/slots.php?' + q, {headers: {Accept: 'application/json'}});
      const j = await r.json();
      if (n !== loading) return;
      if (!j.ok) throw new Error(j.error);
      data = j; from = j.from; render();
    } catch (e) {
      grid.innerHTML = '<p class="small">Times couldn\'t load. Check your connection, or message Steve on WhatsApp on 07542 039366.</p>';
    } finally { grid.removeAttribute('aria-busy'); }
  }
  prevBtn.addEventListener('click', () => data && data.prev && load(data.prev));
  nextBtn.addEventListener('click', () => data && data.next && load(data.next));
  grid.addEventListener('click', e => {
    const b = e.target.closest('.bk-slot'); if (!b || b.disabled) return;
    chosen = b.dataset.v; slotInput.value = chosen;
    grid.querySelectorAll('.bk-slot').forEach(x => x.setAttribute('aria-pressed', String(x === b)));
    toStep3.disabled = false;
  });

  form.addEventListener('submit', async e => {
    e.preventDefault();
    if (!chosen) { show(2); return; }
    if (!form.reportValidity()) return;
    const btn = document.getElementById('bk-submit');
    const label = btn.textContent;
    btn.disabled = true; btn.textContent = 'Booking…';
    try {
      const r = await fetch('/api/book.php', {method: 'POST', body: new FormData(form), headers: {Accept: 'application/json'}});
      const j = await r.json().catch(() => ({}));
      if (r.status === 409) { msg.className = 'msg show err'; msg.textContent = j.error || 'That time has just been taken.'; chosen = null; slotInput.value = ''; show(2); return; }
      if (!r.ok || !j.ok) throw new Error(j.error || 'Something went wrong');
      form.querySelectorAll('[data-step]').forEach(f => f.hidden = true);
      form.querySelector('.bk-steps').hidden = true;
      msg.className = 'msg show';
      msg.innerHTML = '<div class="bk-done"><h3>' + (j.confirmed ? 'You\'re booked in' : 'Request sent') + '</h3><p style="margin:0">' + esc(j.when) + ' · ref ' + esc(j.ref) + '</p><p style="margin:0">' +
        (j.confirmed ? 'A confirmation with directions and a calendar invite is on its way to your email.' : 'Steve will confirm your appointment, usually the same day.') + '</p></div>';
      msg.scrollIntoView({block: 'center', behavior: 'smooth'});
    } catch (err) {
      msg.className = 'msg show err';
      msg.textContent = 'Sorry, that didn\'t go through: ' + err.message + '. Your details are still filled in, or you can WhatsApp Steve on 07542 039366.';
    } finally { btn.disabled = false; btn.textContent = label; }
  });
})();
