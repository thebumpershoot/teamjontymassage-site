{
  // Confirm before destructive actions
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => { if (!window.confirm(el.dataset.confirm)) e.preventDefault(); });
  });
  // Booking form: require a date and time when status is confirmed
  const status = document.getElementById('f-status');
  const date = document.getElementById('f-date');
  const time = document.getElementById('f-time');
  const sync = () => {
    if (!status || !date || !time) return;
    const need = status.value === 'confirmed';
    date.required = need; time.required = need;
    document.querySelectorAll('[data-show-confirmed]').forEach(n => n.hidden = !need && !date.value);
  };
  if (status) { status.addEventListener('change', sync); sync(); }
  // Treatment select fills price and duration on manual bookings
  const tsel = document.getElementById('f-treatment');
  if (tsel) tsel.addEventListener('change', () => {
    const o = tsel.selectedOptions[0];
    const p = document.getElementById('f-price'), d = document.getElementById('f-duration');
    if (o && o.dataset.price && p) p.value = o.dataset.price;
    if (o && o.dataset.duration && d) d.value = o.dataset.duration;
  });
}
{
  // Click-to-select read-only link fields
  document.querySelectorAll('[data-select]').forEach(el => el.addEventListener('focus', () => el.select()));
}
