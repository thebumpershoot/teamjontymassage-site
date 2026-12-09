
{
  const WA = 'https://wa.me/447542039366?text=';
  const areas = [
    {id:'neck', v:'front', x:100, y:66, name:'Neck & upper traps', tag:'Desk workers, swimmers, lifters',
     cause:'Long hours at a screen, heavy shrugs and presses, or breathing-side bias in front crawl keep the upper traps switched on.',
     feel:'Stiff, achy neck, tension headaches, a shoulder that sits higher than the other.',
     fix:'Sports massage to the traps, levator scapulae and pecs, plus simple posture and mobility work to take home.', t:'Sports Massage'},
    {id:'shoulder', v:'front', x:145, y:86, name:'Shoulder', tag:'Swimmers, tennis players, gym-goers',
     cause:'Repetitive overhead strokes and serves, or a lot of pressing with not much pulling, tighten the chest and overload the rotator cuff.',
     feel:'Pinching at the front of the shoulder, reduced reach, ache after sessions.',
     fix:'Release work on pecs, lats and the rotator cuff, with a postural check to see why it keeps loading up.', t:'Sports Massage'},
    {id:'hip', v:'front', x:84, y:220, name:'Groin & hip flexors', tag:'Footballers, runners',
     cause:'Sprinting, kicking and quick changes of direction, especially early in pre-season, strain the adductors and hip flexors.',
     feel:'Tightness or a pull in the groin, pain when kicking or lifting the knee.',
     fix:'Treatment to the adductors and hip flexors with STR and MET techniques, and a sensible return-to-training plan.', t:'Sports Massage'},
    {id:'shin', v:'front', x:116, y:330, name:'Shins', tag:'Runners, newer runners especially',
     cause:'Adding mileage too fast, hard surfaces and tight calves overload the tissue along the shin bone.',
     feel:'Aching along the inside of the shin that builds as you run.',
     fix:'Work on the calves and lower leg to unload the shin, plus load-management advice so it stops coming back.', t:'Sports Massage'},
    {id:'lats', v:'back', x:66, y:120, name:'Upper back & lats', tag:'Swimmers, climbers, gym-goers',
     cause:'Pull-ups, rows and swimming volume tighten the lats, which pull the shoulders forward and limit overhead reach.',
     feel:'Tight, "stuck" upper back, restricted arm movement overhead.',
     fix:'Deep work through the lats and upper back, often with myofascial cupping.', t:'Deep Tissue Massage'},
    {id:'lowback', v:'back', x:100, y:190, name:'Lower back', tag:'Manual workers, lifters, golfers',
     cause:'Heavy lifting, long periods sitting, and tight hips and hamstrings all push extra load into the lower back.',
     feel:'Dull ache across the lower back, stiffness first thing or after sitting.',
     fix:'Deep tissue work on the lower back, glutes and hips, plus a postural assessment to find what\'s driving it.', t:'Deep Tissue Massage'},
    {id:'ham', v:'back', x:84, y:268, name:'Hamstrings', tag:'Footballers, sprinters, runners',
     cause:'Sprinting when fatigued, weak glutes and not enough warm-up are the usual culprits for tight or strained hamstrings.',
     feel:'Tightness at the back of the thigh, a twinge when striding out.',
     fix:'Hamstring and glute work to restore length and function, timed around your training and matches.', t:'Sports Massage'},
    {id:'calf', v:'back', x:116, y:330, name:'Calves & Achilles', tag:'Runners, tennis players',
     cause:'Higher mileage, hills, speedwork and lots of quick court movement load the calves and Achilles.',
     feel:'Calves that cramp or tighten on longer runs, stiffness around the Achilles in the morning.',
     fix:'Calf and lower-leg release, and pre-event or post-event sessions around race day.', t:'Sports Massage'}
  ];
  let view = 'front', active = areas[0].id;
  const spots = document.getElementById('spots'), card = document.getElementById('card'), chips = document.getElementById('chips');
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const render = () => {
    const a = areas.find(x => x.id === active);
    spots.innerHTML = areas.filter(x => x.v === view).map(x =>
      `<g class="spot${x.id === active ? ' on' : ''}" data-id="${x.id}" tabindex="0" role="button" aria-label="${esc(x.name)}"><circle class="r" cx="${x.x}" cy="${x.y}" r="16"/><circle class="d" cx="${x.x}" cy="${x.y}" r="8"/></g>`).join('');
    chips.innerHTML = areas.map(x => `<button type="button" data-id="${x.id}" class="${x.id === active ? 'on' : ''}">${esc(x.name)}</button>`).join('');
    card.innerHTML = `<p class="tag">${esc(a.tag)}</p><h3>${esc(a.name)}</h3>
      <dl><div><dt>Why it happens</dt><dd>${esc(a.cause)}</dd></div><div><dt>What it feels like</dt><dd>${esc(a.feel)}</dd></div><div><dt>How I'd treat it</dt><dd>${esc(a.fix)}</dd></div></dl>
      <a class="btn g" target="_blank" rel="noopener" href="${WA + encodeURIComponent('Hi Steve, I\'d like to book a ' + a.t + ' for my ' + a.name.toLowerCase() + '.')}">Book for ${esc(a.name.toLowerCase())}</a>
      <p class="warn">Sharp pain, swelling, numbness or pain after a fall? Get it checked by your GP or a physio first.</p>`;
    document.querySelectorAll('.views button').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.v === view)));
  };
  const pick = id => { const a = areas.find(x => x.id === id); if (!a) return; active = id; view = a.v; render(); };
  spots.addEventListener('click', e => { const g = e.target.closest('.spot'); if (g) pick(g.dataset.id); });
  spots.addEventListener('keydown', e => { const g = e.target.closest('.spot'); if (g && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); pick(g.dataset.id); } });
  chips.addEventListener('click', e => { const b = e.target.closest('button'); if (b) pick(b.dataset.id); });
  document.querySelectorAll('.views button').forEach(b => b.addEventListener('click', () => { view = b.dataset.v; active = areas.find(x => x.v === view).id; render(); }));
  render();

  // Hero: cycle sport photos inside the headline letters
  const fills = [...document.querySelectorAll('#fills .fill')];
  const now = document.getElementById('now'), nowName = document.getElementById('now-name'), nowBar = document.getElementById('now-bar');
  const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let f = -1;
  const nextFill = () => {
    if (f >= 0) fills[f].classList.remove('on');
    f = (f + 1) % fills.length;
    fills[f].classList.add('on');
    nowName.textContent = fills[f].dataset.name;
    nowBar.classList.remove('run'); void nowBar.offsetWidth; nowBar.classList.add('run');
  };
  if (fills.length) {
    if (still) { fills[0].classList.add('on'); }
    else {
      setTimeout(() => { nextFill(); now.classList.add('show'); setInterval(nextFill, 5000); }, 1100);
    }
  }

}
