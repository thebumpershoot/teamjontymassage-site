(() => {
  const slug = document.body.dataset.slug;
  const isPublic = document.body.dataset.mode === 'public';
  const labels = { pending: 'Waiting for review', approved: 'Approved', changes: 'Changes requested' };

  // Copy caption + hashtags
  document.querySelectorAll('[data-copy]').forEach(btn => btn.addEventListener('click', async () => {
    const box = btn.closest('.rv-cap');
    const text = [box.querySelector('[data-caption]')?.textContent || '', box.querySelector('[data-tags]')?.textContent || ''].filter(Boolean).join('\n\n');
    try { await navigator.clipboard.writeText(text); btn.textContent = 'Copied'; } catch (e) { btn.textContent = 'Select and copy'; }
    setTimeout(() => { btn.textContent = 'Copy'; }, 1800);
  }));

  if (!isPublic) return;

  const post = async body => {
    const fd = new FormData();
    Object.entries(body).forEach(([k, v]) => fd.append(k, v));
    fd.append('p', slug);
    const r = await fetch('/review/action.php', { method: 'POST', body: fd, headers: { Accept: 'application/json' } });
    const j = await r.json().catch(() => ({}));
    if (!r.ok || !j.ok) throw new Error(j.error || 'Could not save');
    return j;
  };

  const updateProgress = counts => {
    if (!counts) return;
    const total = counts.pending + counts.approved + counts.changes;
    document.getElementById('rv-count').textContent = counts.approved + ' of ' + total + ' approved';
    document.getElementById('rv-bar-a').style.width = (total ? counts.approved / total * 100 : 0) + '%';
    document.getElementById('rv-bar-c').style.width = (total ? counts.changes / total * 100 : 0) + '%';
  };

  document.querySelectorAll('.rv-post').forEach(card => {
    const id = card.dataset.post;
    const saved = card.querySelector('[data-saved]');
    const comment = card.querySelector('[data-comment]');
    const badge = card.querySelector('[data-status-badge]');
    let current = card.querySelector('[data-decision][aria-pressed=true]')?.dataset.decision || 'pending';
    let timer;

    const save = async decision => {
      saved.textContent = 'Saving…';
      try {
        const j = await post({ action: 'review', post: id, decision, comment: comment.value });
        current = decision;
        card.querySelectorAll('[data-decision]').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.decision === decision)));
        badge.textContent = labels[decision]; badge.className = 'rv-st ' + decision;
        saved.textContent = 'Saved';
        updateProgress(j.counts);
      } catch (e) { saved.textContent = 'Not saved: ' + e.message + '. Check your connection and try again.'; }
    };

    card.querySelectorAll('[data-decision]').forEach(b => b.addEventListener('click', () => {
      const d = b.dataset.decision === current ? 'pending' : b.dataset.decision;   // tap again to undo
      if (d === 'changes' && !comment.value.trim()) comment.focus();
      save(d);
    }));
    comment.addEventListener('input', () => { clearTimeout(timer); saved.textContent = ''; timer = setTimeout(() => save(current === 'pending' && comment.value.trim() ? 'changes' : current), 1200); });
  });

  const send = document.getElementById('rv-send');
  send.addEventListener('click', async () => {
    const done = document.getElementById('rv-done');
    send.disabled = true; done.textContent = 'Sending…';
    try {
      await post({ action: 'done', feedback: document.getElementById('rv-general').value });
      done.textContent = 'Thanks! Your feedback has been sent to Chris.';
    } catch (e) { done.textContent = 'Couldn\'t send: ' + e.message + '. Your answers are saved, so try again in a moment.'; }
    send.disabled = false;
  });
})();
