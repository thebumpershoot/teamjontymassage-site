{
  const form = document.getElementById('book-form');
  if (form) {
    const msg = document.getElementById('book-msg');
    const btn = form.querySelector('button[type=submit]');
    const tf = form.querySelector('[name=t]'); if (tf) tf.value = String(Date.now());
    const d = document.getElementById('b-date');
    if (d) { const t = new Date(); t.setMinutes(t.getMinutes() - t.getTimezoneOffset()); d.min = t.toISOString().slice(0, 10); }
    const waText = fd => ['Hi Steve, booking request from the website:', 'Name: ' + fd.get('name'), 'Treatment: ' + (form.querySelector('#b-treatment').selectedOptions[0] || {}).textContent,
      'Preferred: ' + (fd.get('date') || 'flexible') + ', ' + fd.get('time'), fd.get('phone') ? 'Phone: ' + fd.get('phone') : '', fd.get('message') || ''].filter(Boolean).join('\n');
    const show = (text, err, link) => { msg.textContent = text; msg.className = 'msg show' + (err ? ' err' : '');
      if (link) { const a = document.createElement('a'); a.href = link; a.target = '_blank'; a.rel = 'noopener'; a.className = 'btn g'; a.style.marginTop = '12px'; a.textContent = 'Send on WhatsApp instead'; msg.append(document.createElement('br'), a); } };
    form.addEventListener('submit', async e => {
      e.preventDefault();
      if (!form.reportValidity()) return;
      const fd = new FormData(form);
      btn.disabled = true; btn.textContent = 'Sending…';
      try {
        const r = await fetch('/api/book.php', {method: 'POST', body: fd, headers: {'Accept': 'application/json'}});
        const j = await r.json();
        if (!r.ok || !j.ok) throw new Error(j.error || 'failed');
        form.reset();
        show("Thanks, your request is in. Steve will confirm your appointment by email or text, usually the same day.", false);
      } catch (err) {
        show("Sorry, the form couldn't send just now. Your details are still filled in, or you can send them to Steve on WhatsApp.", true, 'https://wa.me/447542039366?text=' + encodeURIComponent(waText(fd)));
      } finally { btn.disabled = false; btn.textContent = 'Request booking'; }
    });
  }
}
