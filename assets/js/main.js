{
  // Mobile menu
  const toggle = document.querySelector('.menu-toggle');
  const menu = document.getElementById('menu');
  if (toggle && menu) {
    toggle.addEventListener('click', () => {
      const open = menu.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    });
    menu.querySelectorAll('a').forEach(a => a.addEventListener('click', () => {
      menu.classList.remove('open');
      toggle.setAttribute('aria-expanded', 'false');
    }));
  }

  // Hero gallery
  const slides = [...document.querySelectorAll('#slides .slide')];
  const dotsWrap = document.getElementById('dots');
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let current = 0;
  let timer = null;

  const show = i => {
    slides[current].classList.remove('active');
    dotsWrap.children[current].setAttribute('aria-current', 'false');
    current = (i + slides.length) % slides.length;
    slides[current].classList.add('active');
    dotsWrap.children[current].setAttribute('aria-current', 'true');
  };
  const start = () => { if (!reduced) timer = setInterval(() => show(current + 1), 6000); };
  const restart = () => { clearInterval(timer); start(); };

  if (slides.length && dotsWrap) {
    slides.forEach((s, i) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.setAttribute('aria-label', 'Show image ' + (i + 1) + ' of ' + slides.length);
      b.setAttribute('aria-current', i === 0 ? 'true' : 'false');
      b.addEventListener('click', () => { show(i); restart(); });
      dotsWrap.appendChild(b);
    });
    start();
  }

  // Contact form → WhatsApp message
  const form = document.getElementById('contact-form');
  if (form) {
    form.addEventListener('submit', e => {
      e.preventDefault();
      const d = new FormData(form);
      const lines = [
        'Hi Steve, I found you on your website.',
        'Name: ' + d.get('name'),
        d.get('phone') ? 'Phone: ' + d.get('phone') : '',
        'Interested in: ' + d.get('treatment'),
        '',
        d.get('message')
      ].filter((l, i) => l !== '' || i === 4);
      window.open('https://wa.me/447542039366?text=' + encodeURIComponent(lines.join('\n')), '_blank', 'noopener');
    });
  }

  const y = document.getElementById('year');
  if (y) y.textContent = new Date().getFullYear();
}
