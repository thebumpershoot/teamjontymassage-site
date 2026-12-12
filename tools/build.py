#!/usr/bin/env python3
"""Builds the Team Jonty Massage static site (design B).

Run from the repo root:  python3 tools/build.py
Homepage body comes from v2/index.html; inner pages are defined below.
Shared header, footer, booking band and CSS are written once here.
"""
import html, json, re
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SRC = (ROOT / 'tools' / 'src' / 'home.html').read_text()
WA = 'https://wa.me/447542039366?text='
WA_BOOK = WA + 'Hi%20Steve%2C%20I%27d%20like%20to%20book%20a%20massage'
IMG = 'https://teamjontymassage.com/wp-content/uploads'
LOGO = IMG + '/2024/03/Team-Jonty-Logo-1.png'
ADDRESS = 'White Horse Leisure &amp; Tennis Centre, Audlett Drive, Abingdon, OX14 3PJ'

REVIEWS = [
    ('Faye Buttery', "Steve was amazing! Identified the issues with listening and physically assessing and recognised exactly what needed to be done. … He gave a clear picture throughout of what he was doing and why and provided simple tasks to maintain the work he had done to my shoulders. I will be rebooking again as I can honestly say the best restorative massage I've ever had."),
    ('Janice Nicholls', "I've now had two sessions with Steve and can already feel the benefit of greater movement/flexibility in of my neck, shoulders and arms. He explains clearly what he is doing and why, is respectful, and also gave good aftercare advice. Highly recommended."),
    ('Savell Martin', "I have been struggling with sore/stiff shoulders for a few months. I visited Team Jonty for a sports massage, and I'm pleased to say my shoulder pain is a thing of the past. Great service, professional setup, awesome team. Would highly recommend."),
]

def reviews_html():
    cards = ''.join(
        f'<figure><div class="st" aria-label="5 stars">★★★★★</div><blockquote>{html.escape(t)}</blockquote><cite>{html.escape(n)} · Google review</cite></figure>'
        for n, t in REVIEWS)
    return f'<div class="rv">{cards}</div>'

def PR(slug): return f"<?= h(price('{slug}')) ?>"
def DU(slug): return f"<?= h(dur('{slug}')) ?>"
def MIN(slug): return f"<?= (int) tr('{slug}')['duration_min'] ?>"
FV = "<?= first_visit_min('sports-massage') ?>"
PREPOST = "<?= h(prepost_price()) ?>"

# ---------- CSS ----------
styles = re.findall(r'<style>(.*?)</style>', SRC, re.S)
INNER_CSS = r"""
/* Booking widget */
.sr{position:absolute;left:-9999px}
.bk fieldset{border:0;padding:0;margin:0;display:grid;gap:16px;min-width:0}
.bk fieldset[hidden],.bk [hidden]{display:none}
.bk-steps{display:flex;gap:6px;list-style:none;margin:0;padding:0;counter-reset:s}
.bk-steps li{flex:1;counter-increment:s;font-size:13px;font-weight:700;color:var(--mute);border-top:3px solid var(--line);padding-top:8px}
.bk-steps li::before{content:counter(s) ". "}
.bk-steps li[aria-current],.bk-steps li.done{color:var(--ink);border-color:var(--green)}
.bk-treatments{display:grid;gap:8px}
.bk-t{display:grid;grid-template-columns:auto minmax(0,1fr) auto auto;gap:4px 14px;align-items:center;padding:14px 16px;border:1.5px solid #3a3f44;cursor:pointer;font-weight:400}
.bk-t:has(input:checked){border-color:var(--green);background:rgba(92,171,73,.08)}
.bk-t input{width:20px;height:20px;accent-color:var(--green);margin:0}
.bk-tn{font-weight:800}
.bk-tm{color:var(--mute);font-size:14px;white-space:nowrap}
.bk-tp{font-family:Anton,Impact,sans-serif;font-size:24px;color:var(--green);white-space:nowrap}
.bk-nav{display:flex;align-items:center;justify-content:space-between;gap:12px}
.bk-nav span{font-weight:800;text-align:center}
.bk-arrow{min-height:44px;padding:0 16px}
.bk-arrow:disabled{opacity:.3;cursor:default;transform:none}
.bk-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(118px,1fr));gap:8px}
.bk-day{display:grid;gap:6px;align-content:start}
.bk-day h3{margin:0;background:var(--green);color:#071005;font-size:14px;font-weight:800;text-align:center;padding:10px 6px}
.bk-day.off h3{background:#2a2e32;color:var(--mute)}
.bk-day .offnote{font-size:13px;color:var(--mute);text-align:center;padding:10px 4px;border:1px dashed #3a3f44}
.bk-slot{font:700 16px Montserrat,sans-serif;min-height:46px;border:1.5px solid #3a3f44;background:var(--bg);color:var(--ink);cursor:pointer}
.bk-slot:hover:not(:disabled){border-color:var(--green)}
.bk-slot[aria-pressed=true]{background:var(--green);border-color:var(--green);color:#071005}
.bk-slot:disabled{color:#5d646b;text-decoration:line-through;cursor:default;border-style:dashed}
.bk-row{display:flex;flex-wrap:wrap;gap:10px;justify-content:space-between}
.bk-summary{margin:0;padding:14px 16px;border-left:4px solid var(--green);background:rgba(92,171,73,.08);font-weight:700}
.bk-done{display:grid;gap:10px;padding:8px 0}
.bk-done h3{font-family:Anton,Impact,sans-serif;font-weight:400;text-transform:uppercase;font-size:clamp(30px,4vw,44px);line-height:1;margin:0;color:var(--green)}
@media(max-width:560px){.bk-t{grid-template-columns:auto minmax(0,1fr) auto}.bk-tm{grid-column:2;grid-row:2}.bk-tp{grid-row:1/3;grid-column:3}.bk-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}

/* Inner pages */
.phero{position:relative;padding:150px 0 clamp(44px,5vw,72px);border-bottom:1px solid var(--line);overflow:hidden;isolation:isolate}
.phero::before{content:"";position:absolute;inset:0;z-index:-2;background:var(--img,none) center 40%/cover;opacity:.22;filter:grayscale(1)}
.phero::after{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(180deg,rgba(11,12,13,.4),var(--bg) 95%)}
.crumbs{font-size:14px;color:var(--mute);margin:0 0 18px}
.crumbs a{text-decoration:none}.crumbs a:hover{color:var(--green2)}
.phero h1.disp{font-size:clamp(54px,9.5vw,128px)}
.phero h1 .gr{color:var(--green)}
.phero .lead{margin:22px 0 0;font-size:clamp(17px,1.6vw,20px);color:#d6dbd8}
.pills{display:flex;flex-wrap:wrap;gap:10px;margin-top:28px}
.pill{border:1px solid var(--line);background:rgba(20,22,24,.7);padding:10px 16px;font-weight:700;font-size:15px;white-space:nowrap}
.pill b{color:var(--green2)}
.cols{display:grid;grid-template-columns:minmax(0,1.65fr) minmax(0,1fr);gap:clamp(28px,5vw,80px);align-items:start}
.prose p{font-size:17px;color:#d6dbd8;max-width:64ch}
.prose h2{font-family:Anton,Impact,sans-serif;font-weight:400;text-transform:uppercase;font-size:clamp(30px,3.6vw,46px);line-height:1;margin:52px 0 18px}
.prose h2:first-child{margin-top:0}
.prose a{color:var(--green2)}
.ticks{list-style:none;padding:0;margin:0 0 8px;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 28px}
.ticks li{position:relative;padding-left:30px;color:#d6dbd8}
.ticks li::before{content:"";position:absolute;left:2px;top:.42em;width:14px;height:7px;border-left:3px solid var(--green);border-bottom:3px solid var(--green);transform:rotate(-45deg)}
.side{position:sticky;top:96px;background:var(--panel);border:1px solid var(--line);padding:28px}
.side h2{font-size:15px;font-weight:700;color:var(--mute);margin:0 0 6px;letter-spacing:0}
.side .price{font-family:Anton,Impact,sans-serif;font-size:clamp(56px,6vw,76px);color:var(--green);line-height:1}
.side .dur{font-weight:700;margin:6px 0 18px}
.side dl{margin:0 0 22px;padding-top:18px;border-top:1px solid var(--line);display:grid;gap:4px;font-size:15px}
.side dt{font-weight:700}.side dd{margin:0 0 10px;color:var(--mute)}
.side .btn{width:100%}
.side .btn+.btn{margin-top:10px}
.side .note{font-size:13px;color:var(--mute);margin:14px 0 0}
.tcards{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:12px}
.tcard{display:flex;flex-direction:column;gap:10px;background:var(--panel);border:1px solid var(--line);padding:28px;text-decoration:none;transition:border-color .2s,transform .2s}
.tcard:hover{border-color:var(--green);transform:translateY(-3px)}
.tcard h2{font-family:Anton,Impact,sans-serif;font-weight:400;text-transform:uppercase;font-size:34px;line-height:1;margin:0}
.tcard .p{font-family:Anton,Impact,sans-serif;font-size:44px;color:var(--green);line-height:1}
.tcard .d{font-weight:700;color:var(--mute);font-size:14px}
.tcard p{color:#cdd2cf;margin:0;flex:1}
.tcard .go{font-weight:800;color:var(--green2)}
.faq{border-top:2px solid var(--ink)}
.faq details{border-bottom:1px solid var(--line)}
.faq summary{list-style:none;cursor:pointer;display:flex;justify-content:space-between;gap:20px;align-items:center;padding:22px 0;font-weight:700;font-size:clamp(17px,1.6vw,20px)}
.faq summary::-webkit-details-marker{display:none}
.faq summary::after{content:"+";font-family:Anton,Impact,sans-serif;font-size:32px;color:var(--green);line-height:1;flex:none;transition:transform .2s}
.faq details[open] summary::after{transform:rotate(45deg)}
.faq .a{padding:0 0 24px;color:#d6dbd8;max-width:70ch}
.faq .a ul{margin:0;padding-left:20px}
.faq .a li{margin-bottom:6px}
.quals{list-style:none;padding:0;margin:0;display:grid;gap:12px}
.quals li{border-left:3px solid var(--green);padding:4px 0 4px 16px;color:#d6dbd8}
.quals b{display:block;color:var(--ink)}
.bform{background:var(--panel);border:1px solid var(--line);padding:clamp(22px,3vw,36px);display:grid;gap:16px}
.bform h2{font-family:Anton,Impact,sans-serif;font-weight:400;text-transform:uppercase;font-size:clamp(32px,3.6vw,46px);line-height:1;margin:0}
.bform .r2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.bform label{display:grid;gap:6px;font-weight:700;font-size:14px}
.bform label span{font-weight:400;color:var(--mute)}
.bform input,.bform select,.bform textarea{font:inherit;font-size:16px;color:var(--ink);background:var(--bg);border:1.5px solid #3a3f44;padding:12px 14px;border-radius:0;width:100%}
.bform input:focus,.bform select:focus,.bform textarea:focus{border-color:var(--green)}
.bform textarea{min-height:120px;resize:vertical}
.bform .check{display:flex;gap:12px;align-items:flex-start;font-weight:400;color:#d6dbd8}
.bform .check input{width:20px;height:20px;margin-top:3px;flex:none;accent-color:var(--green)}
.bform .hp{position:absolute;left:-9999px}
.bform .small{margin:0}
.bform .msg{padding:16px;border:1px solid var(--green);color:var(--ink);display:none}
.bform .msg.show{display:block}
.bform .msg.err{border-color:#e0a03a}
.contact-list{list-style:none;padding:0;margin:0 0 28px;display:grid;gap:18px}
.contact-list li{display:grid;gap:2px}
.contact-list b{font-size:14px;color:var(--mute)}
.contact-list a{color:var(--ink)}
.mapf{width:100%;height:320px;border:0;filter:grayscale(.6) invert(.9) hue-rotate(180deg)}
@media(max-width:860px){.cols{grid-template-columns:minmax(0,1fr)}.side{position:static}.ticks{grid-template-columns:minmax(0,1fr)}}
@media(max-width:560px){.bform .r2{grid-template-columns:minmax(0,1fr)}}
"""
css = '\n'.join(s.strip() for s in styles) + '\n' + INNER_CSS
# Header: always solid on inner pages
css += '\nbody.inner .top{background:rgba(11,12,13,.94);backdrop-filter:blur(8px);border-bottom:1px solid var(--line)}\n'
(ROOT / 'assets' / 'css').mkdir(parents=True, exist_ok=True)
(ROOT / 'assets' / 'css' / 'site.css').write_text(css)

# ---------- JS ----------
script = re.search(r'<script>(.*?)</script>', SRC, re.S).group(1)
home_js = script.split("  const top = document.getElementById('top');")[0] + '}\n'
site_js = """{
  const top = document.getElementById('top');
  if (top) { const onScroll = () => top.classList.toggle('solid', window.scrollY > 40); window.addEventListener('scroll', onScroll, {passive: true}); onScroll(); }
  const yr = document.getElementById('yr'); if (yr) yr.textContent = new Date().getFullYear();
}
"""
contact_js = r"""(() => {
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
"""
(ROOT / 'assets' / 'js').mkdir(parents=True, exist_ok=True)
(ROOT / 'assets' / 'js' / 'home.js').write_text(home_js)
(ROOT / 'assets' / 'js' / 'site.js').write_text(site_js)
(ROOT / 'assets' / 'js' / 'contact.js').write_text(contact_js)

# ---------- Shared chrome ----------
HEADER = f'''<header class="top" id="top">
  <div class="wrap">
    <a href="/" aria-label="Team Jonty Massage home"><img src="{LOGO}" alt="Team Jonty Massage" width="46" height="46"></a>
    <nav aria-label="Main"><a href="/#pain">Where it hurts</a><a href="/treatments/">Treatments</a><a href="/about-us/">About</a><a href="/faqs/">FAQs</a><a href="/contact-us/">Contact</a></nav>
    <a class="btn g" href="/contact-us/#book">Book now</a>
  </div>
</header>'''

BOOK_BAND = f'''<section class="band book" id="cta" aria-labelledby="book-title">
  <div class="wrap">
    <h2 class="disp" id="book-title">Book your<br>session</h2>
    <div class="book-grid">
      <div>
        <p style="font-size:18px;max-width:46ch;font-weight:600">Pick a time online, or message me on WhatsApp. Nothing to pay upfront: cash or bank transfer on the day.</p>
        <div class="btns"><a class="btn k" href="/contact-us/#book">Book online</a><a class="btn o" href="{WA_BOOK}" target="_blank" rel="noopener">WhatsApp 07542 039366</a></div>
      </div>
      <dl>
        <dt>Where</dt><dd>{ADDRESS} · <a href="https://www.google.com/maps/search/?api=1&amp;query=White+Horse+Leisure+and+Tennis+Centre+Abingdon+OX14+3PJ" target="_blank" rel="noopener">Directions</a></dd>
        <dt>Email</dt><dd><a href="mailto:info@teamjontymassage.com">info@teamjontymassage.com</a></dd>
        <dt>Hours</dt><dd>By appointment only</dd>
      </dl>
    </div>
  </div>
</section>'''

FOOTER = re.search(r'<footer>.*?</footer>', SRC, re.S).group(0)

def head(title, desc, path, extra=''):
    return f'''<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{title}</title>
<meta name="description" content="{desc}">
<link rel="canonical" href="https://teamjontymassage.com{path}">
<meta property="og:title" content="{title}">
<meta property="og:description" content="{desc}">
<meta property="og:url" content="https://teamjontymassage.com{path}">
<meta property="og:image" content="{IMG}/2026/08/Footballers-Training-at-Golden-Hour-%E2%80%94-Team-Jonty-Massage.jpg">
<link rel="icon" href="{IMG}/2024/03/Team-Jonty-FAVICON.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Montserrat:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/site.css">
{extra}</head>'''

def write(path, content):
    folder = ROOT / path.strip('/') if path != '/' else ROOT
    folder.mkdir(parents=True, exist_ok=True)
    old = folder / 'index.html'
    if old.exists(): old.unlink()
    loader = "__DIR__ . '/app/public.php'" if path == '/' else "__DIR__ . '/../app/public.php'"
    (folder / 'index.php').write_text(f"<?php require {loader}; ?>\n" + content)

# ---------- Homepage ----------
body = re.search(r'<body>(.*?)<script>', SRC, re.S).group(1)
body = re.sub(r'<style>.*?</style>\s*', '', body, flags=re.S)
body = re.sub(r'<header class="top".*?</header>', HEADER, body, flags=re.S)
body = re.sub(r'<section class="band book".*?</section>', BOOK_BAND.replace('id="cta"', 'id="book"'), body, flags=re.S)
body = re.sub(r'<!-- PLACEHOLDER: swap in real Google reviews.*?</div>\s*<p class="small">.*?</p>',
              '<h3 style="margin:48px 0 0;font-size:15px;color:var(--mute)">From Google reviews</h3>\n    ' + reviews_html() +
              '\n    <p class="small">The Instagram tiles are placeholders until the live feed widget goes in.</p>', body, flags=re.S)
for slug, dur_txt, price_txt in [('sports-massage','60 min','£55'),('deep-tissue','60 min','£60')]:
    body = body.replace(f'<span class="dur">{dur_txt}</span><span class="price">{price_txt}</span>', f'<span class="dur">{DU(slug)}</span><span class="price">{PR(slug)}</span>', 1)
body = body.replace('<span class="dur">30 min</span><span class="price">£30</span>', f'<span class="dur">{DU("pre-event")}</span><span class="price">{PR("pre-event")}</span>', 1)
body = body.replace('<span class="dur">30 min</span><span class="price">£30</span>', f'<span class="dur">{DU("post-event")}</span><span class="price">{PR("post-event")}</span>', 1)
body = body.replace('<b>From £30</b>', '<b>From <?= h(from_price()) ?></b>')
body = body.replace('runs to 1 hour 15 minutes', f'runs to {FV} minutes')
assert '£55' not in body and '£60' not in body, 'hard-coded price left on homepage'
home_schema = {
    "@context": "https://schema.org", "@type": "HealthAndBeautyBusiness", "name": "Team Jonty Massage",
    "url": "https://teamjontymassage.com/", "telephone": "+447542039366", "email": "info@teamjontymassage.com",
        "address": {"@type": "PostalAddress", "streetAddress": "White Horse Leisure & Tennis Centre, Audlett Drive",
                "addressLocality": "Abingdon", "addressRegion": "Oxfordshire", "postalCode": "OX14 3PJ", "addressCountry": "GB"},
    "areaServed": ["Abingdon", "Oxfordshire"],
    "sameAs": ["https://www.instagram.com/teamjontymassage/", "https://www.facebook.com/profile.php?id=61560412177020"]}
write('/', head('Sports Massage Abingdon | Team Jonty Massage',
                'Sports and remedial massage at White Horse Leisure &amp; Tennis Centre, Abingdon. ITEC Level 4 therapist for Oxfordshire runners, footballers, swimmers and gym-goers. From <?= h(from_price()) ?>.',
                '/', f'<script type="application/ld+json">{json.dumps(home_schema, ensure_ascii=False)}</script>\n')
      + '\n<body>\n' + body.strip() + '\n<script src="/assets/js/site.js"></script>\n<script src="/assets/js/home.js"></script>\n</body>\n</html>\n')

# ---------- Inner page builder ----------
def page(path, title, desc, crumb, h1, lead, main, side='', img=None, pills='', extra_head='', scripts=''):
    style = f' style="--img:url(\'{img}\')"' if img else ''
    sidebar = f'<aside class="side">{side}</aside>' if side else ''
    cols = f'<div class="cols"><div class="prose">{main}</div>{sidebar}</div>' if side else main
    return (head(title, desc, path, extra_head) + f'''
<body class="inner">
{HEADER}
<main>
<section class="phero"{style}>
  <div class="wrap">
    <p class="crumbs"><a href="/">Home</a> / {crumb}</p>
    <h1 class="disp">{h1}</h1>
    <p class="lead">{lead}</p>
    {pills}
  </div>
</section>
<section class="band">
  <div class="wrap">
    {cols}
  </div>
</section>
{BOOK_BAND if path != '/contact-us/' else ''}
</main>
{FOOTER}
<script src="/assets/js/site.js"></script>
{scripts}</body>
</html>
''')

def ticks(items):
    return '<ul class="ticks">' + ''.join(f'<li>{i}</li>' for i in items) + '</ul>'

def side_card(label, price, dur, book_text, extra=''):
    return f'''<h2>{label}</h2><div class="price">{price}</div><p class="dur">{dur}</p>
<dl><dt>Where</dt><dd>{ADDRESS}</dd><dt>Payment</dt><dd>Cash or bank transfer. Nothing to pay when you book.</dd></dl>
<a class="btn g" href="/contact-us/#book">Book online</a>
<a class="btn o" href="{WA}{book_text}" target="_blank" rel="noopener">Book on WhatsApp</a>{extra}'''

def pills(*items):
    return '<div class="pills">' + ''.join(f'<span class="pill">{i}</span>' for i in items) + '</div>'

P = IMG + '/2026/08/'
IMG_FOOT = P + 'Footballers-Training-at-Golden-Hour-%E2%80%94-Team-Jonty-Massage.jpg'
IMG_RUN = P + 'Oxfordshire-Runner-on-Riverside-Path-%E2%80%94-Team-Jonty-Massage.jpg'
IMG_GROUP = P + 'Abingdon-Athletes-Post-Training-%E2%80%94-Team-Jonty-Massage.jpg'
IMG_SWIM = P + 'Swimmer-at-White-Horse-Leisure-Centre-%E2%80%94-Team-Jonty-Massage.jpg'
IMG_AFTER = P + 'Footballers-After-Training-at-Golden-Hour-%E2%80%94-Team-Jonty-Massage.jpg'

# Sports massage
write('/sports-massage/', page('/sports-massage/', 'Sports Massage Abingdon | Team Jonty Massage',
  'Sports massage in Abingdon for athletes and active people. Tailored treatment for tight muscles, recurring injuries and postural problems. ' + MIN('sports-massage') + ' minutes, ' + PR('sports-massage') + '.',
  'Treatments / Sports massage', 'Sports<br><span class="gr">massage</span>',
  'Tailored treatment for athletes and anyone active, to treat and prevent sports or work-related injuries and postural imbalances.',
  f'''<h2>What it is</h2>
<p>Sports massage is a specialised form of massage therapy that addresses the needs of not just athletes but of any active individual. Each treatment is tailored to you, with both of us working together towards the goal you came in with.</p>
<p>A range of techniques is used to treat and prevent sports or work-related injuries and other postural imbalances.</p>
<h2>Techniques I use</h2>
{ticks(['Deep tissue massage','Soft tissue release','Myofascial release','Muscle stretching','Trigger point therapy','Myofascial cupping','Muscle energy technique','Compressions','Lymphatic drainage'])}
<h2>Who it helps</h2>
{ticks(['Athletes and active people','People with chronic pain','People with repetitive strain injuries','People with reduced mobility'])}
<h2>Benefits</h2>
{ticks(['Releases tension in muscles and fascia','Improves posture','Restores or increases mobility and flexibility','Pain relief','Faster recovery','Improved circulation','Better performance','Lower injury risk','Can reduce stress and anxiety','Better sleep'])}
<h2>Your first visit</h2>
<p>Your first sports massage runs to {FV} minutes and includes a <a href="/postural-assessment/">postural assessment</a> at no extra cost, so we can build a treatment plan around what's actually causing the problem.</p>''',
  side_card('Sports massage', PR('sports-massage'), MIN('sports-massage') + ' minutes · first visit ' + FV + ' min', 'Hi%20Steve%2C%20I%27d%20like%20to%20book%20a%20sports%20massage'),
  img=IMG_FOOT, pills=pills('<b>' + PR('sports-massage') + '</b> · ' + DU('sports-massage'), 'First visit includes free postural assessment', 'White Horse Leisure Centre')))

# Deep tissue
write('/deep-tissue/', page('/deep-tissue/', 'Deep Tissue Massage Abingdon | Team Jonty Massage',
  'Deep tissue massage in Abingdon for chronic muscle pain, stiffness and tension. Slow, firm pressure on deeper muscle layers. ' + MIN('deep-tissue') + ' minutes, ' + PR('deep-tissue') + '.',
  'Treatments / Deep tissue', 'Deep tissue<br><span class="gr">massage</span>',
  'Slow, firm pressure on the deeper layers of muscle and connective tissue, for tension that lighter massage won\'t shift.',
  f'''<h2>What it is</h2>
<p>Deep tissue massage uses slow, firm strokes and strong pressure to target the connective tissues and deeper layers of muscle. It's designed to release chronic muscle tension, break down adhesions (scar tissue), and reduce pain and stiffness.</p>
<p>Firm pressure is focused on specific areas of tension, often using fingers, thumbs or forearms.</p>
<h2>Who it helps</h2>
{ticks(['Chronic muscle pain','Long-held stiffness and tension','Recovery from injuries','Sports-related muscle problems'])}
<h2>Not sure which to book?</h2>
<p>If you're training regularly and want a mix of techniques, <a href="/sports-massage/">sports massage</a> is usually the better starting point. If you know you've got stubborn, deep-set tension, deep tissue is the one. Message me if you're unsure and I'll point you the right way.</p>''',
  side_card('Deep tissue massage', PR('deep-tissue'), MIN('deep-tissue') + ' minutes', 'Hi%20Steve%2C%20I%27d%20like%20to%20book%20a%20deep%20tissue%20massage'),
  img=IMG_GROUP, pills=pills('<b>' + PR('deep-tissue') + '</b> · ' + DU('deep-tissue'), 'Chronic pain and stiffness', 'White Horse Leisure Centre')))

# Pre and post event
write('/pre-and-post-event-massage/', page('/pre-and-post-event-massage/', 'Pre and Post-Event Massage Abingdon | Team Jonty Massage',
  'Pre-event massage to prepare for races and matches, and post-event massage to recover. ' + MIN('pre-event') + ' minutes, ' + PREPOST + ', at White Horse Leisure Centre, Abingdon.',
  'Treatments / Pre &amp; post-event', 'Pre &amp; post<br><span class="gr">event</span>',
  'Short, focused sessions to get you ready for race or match day, and to help you bounce back afterwards.',
  f'''<h2>Pre-event massage</h2>
<p>A short massage before an event that prepares your body and mind for activity. It gets the blood flowing, warms the body up and helps you feel mentally ready.</p>
<p>It works best about 2 hours before your event, but can also be effective up to 2 days beforehand.</p>
{ticks(['Warms up muscles','Increases blood flow','Decreases muscle tension','Improves range of motion','Sharpens focus','Reduces injury risk','Boosts confidence','Improves flexibility'])}
<h2>Post-event massage</h2>
<p>Designed to help your body recover and relax after an event.</p>
<p>Ideally done 30 minutes to 2 hours after exercise, but it can still be effective up to 3 days later.</p>
{ticks(['Calms and relaxes the muscles','Prevents or lessens soreness','Relieves cramps and spasms','Helps ease post-exercise stiffness','Speeds up recovery','Reduces fatigue'])}''',
  side_card('Pre or post-event', PREPOST, MIN('pre-event') + ' minutes', 'Hi%20Steve%2C%20I%27d%20like%20to%20book%20a%20pre%2Fpost-event%20massage'),
  img=IMG_RUN, pills=pills('<b>' + PREPOST + '</b> · ' + DU('pre-event'), 'Race and match day', 'White Horse Leisure Centre')))

# Postural assessment
write('/postural-assessment/', page('/postural-assessment/', 'Postural Assessment Abingdon | Team Jonty Massage',
  'Free ' + MIN('postural-assessment') + '-minute postural assessment in Abingdon. Find the muscle imbalances and weaknesses behind your pain. Included with your first sports massage.',
  'Treatments / Postural assessment', 'Postural<br><span class="gr">assessment</span>',
  'A ' + MIN('postural-assessment') + '-minute check of how you stand and move, to find what\'s actually behind your pain. Free, with no obligation.',
  f'''<h2>What happens</h2>
<p>A postural assessment analyses your body alignment and how you move.</p>
<p>Standing or sitting, the alignment of key joints such as your hips and shoulders is assessed. Muscle strength and range of motion tests then show how your muscles and joints are working together.</p>
<p>By looking at posture and movement patterns, the assessment pinpoints the muscle imbalances, deviations or weaknesses contributing to your pain or discomfort.</p>
<h2>What you get from it</h2>
{ticks(['A clear idea of what\'s causing the problem','A sports massage plan tailored to you','Simple things you can do at home','No obligation to book anything else'])}
<p>It's included free with your first <a href="/sports-massage/">sports massage</a>. You can also book one on its own, with no obligation to book further treatment.</p>''',
  side_card('Postural assessment', PR('postural-assessment'), MIN('postural-assessment') + ' minutes', 'Hi%20Steve%2C%20I%27d%20like%20to%20book%20a%20postural%20assessment'),
  img=IMG_SWIM, pills=pills('<b>' + PR('postural-assessment') + '</b> · ' + DU('postural-assessment'), 'No obligation', 'Included with first sports massage')))

# Treatments index
TREAT = [
    ('/sports-massage/', 'Sports massage', PR('sports-massage'), DU('sports-massage'), 'Targeted work on tight, overworked muscles to ease pain, restore movement and keep you training.'),
    ('/deep-tissue/', 'Deep tissue', PR('deep-tissue'), DU('deep-tissue'), 'Slow, firm pressure for chronic pain, stiffness and long-held tension.'),
    ('/pre-and-post-event-massage/', 'Pre &amp; post-event', PREPOST, DU('pre-event'), 'Get ready for race or match day, and recover faster afterwards.'),
    ('/postural-assessment/', 'Postural assessment', PR('postural-assessment'), DU('postural-assessment'), 'Find the imbalances behind your pain. Included with your first sports massage.'),
]
cards = '<div class="tcards">' + ''.join(
    f'<a class="tcard" href="{u}"><h2>{n}</h2><span class="p">{p}</span><span class="d">{d}</span><p>{t}</p><span class="go">Find out more →</span></a>'
    for u, n, p, d, t in TREAT) + '</div>'
write('/treatments/', page('/treatments/', 'Massage Treatments &amp; Prices Abingdon | Team Jonty Massage',
  'Sports massage ' + PR('sports-massage') + ', deep tissue ' + PR('deep-tissue') + ', pre and post-event massage ' + PREPOST + ' and postural assessments at White Horse Leisure Centre, Abingdon.',
  'Treatments', 'Treatments<br><span class="gr">&amp; prices</span>',
  'Every session is built around your sport, your training load and what\'s bothering you. No payment is taken when you book.',
  cards + '<p class="small" style="margin-top:24px">Not sure which to choose? <a href="/#pain" style="color:var(--green2)">Tap where it hurts</a> on the body map, or <a href="/contact-us/" style="color:var(--green2)">ask me</a>.</p>',
  img=IMG_AFTER))

# About
write('/about-us/', page('/about-us/', 'About Steve | Sports Massage Therapist Abingdon | Team Jonty Massage',
  'Meet Steve, ITEC Level 4 sports massage therapist and lifeguard, treating active people at White Horse Leisure Centre, Abingdon since 2023.',
  'About', 'Hi, I\'m<br><span class="gr">Steve</span>',
  'Sports massage therapist, lifeguard, and someone who knows first-hand what years of physical work does to a body.',
  f'''<div class="cols"><div class="prose">
<h2>Why I do this</h2>
<p>After 15 years in a physically demanding job, I developed severe back, neck and shoulder pain. I tried various treatments, and it was sports massage that finally gave me lasting relief. That's what inspired me to retrain in 2023.</p>
<p>I trained at the Cotswold Academy in Cirencester and hold a Level 4 ITEC qualification in Sports Massage. I'm also a lifeguard at Radley College Sports Centre, which gives me a good eye for posture, movement and the problems swimmers pick up.</p>
<h2>How I work</h2>
<p>I use an intelligent, anatomy-based approach tailored to you. The goal is simple: help you move more freely, reduce pain, and get back to doing what you enjoy.</p>
</div>
<aside class="side"><h2>Qualifications</h2>
<ul class="quals" style="margin-top:14px">
<li><b>Level 4 ITEC</b>Certificate in Sports Massage</li>
<li><b>Level 3 ITEC</b>Diploma in Anatomy &amp; Physiology</li>
<li><b>FHT</b>Certificate in Myofascial Cupping</li>
<li><b>Level 3 RLSS UK</b>Award in Pool Lifeguarding</li>
<li><b>FHT member</b>Fully insured</li>
</ul>
<a class="btn g" style="margin-top:24px" href="/contact-us/#book">Book with Steve</a></aside></div>
<div class="prose" style="margin-top:72px"><h2>What clients say</h2></div>
{reviews_html()}
<p class="small"><a href="https://www.google.com/search?q=Team+Jonty+Massage+Abingdon" target="_blank" rel="noopener" style="color:var(--green2)">Read all reviews on Google</a></p>''',
  img=IMG_SWIM, pills=pills('<b>ITEC Level 4</b>', 'FHT member', 'Lifeguard', 'Retrained in 2023')))

# FAQs
FAQS = [
    ('How do I book an appointment?', '<a href="/contact-us/#book">Book online</a>: choose your treatment and pick a time. You can also message me on WhatsApp on 07542 039366.'),
    ('How do you take payment?', 'I accept exact cash or bank transfer. Details are sent with your booking confirmation.'),
    ('What should I wear, and how much clothing will I need to remove?', '<ul><li>Your modesty will always be covered by a sarong, and you will never feel exposed at any point during the treatment.</li><li>If you wear a bra, please wear one that unclips at the back.</li><li>If you are uncomfortable removing trousers, please wear tight-fitting sports leggings.</li><li>I use a mixture of massage butter and oil, so wear clothes you don\'t mind getting a bit of residue on.</li><li>If you have long hair, please bring a bobble.</li></ul>'),
    ('What massage products do you use?', 'Shea butter and grapeseed oil.'),
    ('What are your qualifications?', '<ul><li>Level 4 ITEC Certificate in Sports Massage</li><li>Level 3 ITEC Diploma in Anatomy &amp; Physiology</li><li>FHT Certificate in Myofascial Cupping</li><li>Level 3 RLSS UK Award in Pool Lifeguarding</li></ul>'),
    ('What liability insurance do you hold?', 'I am a member of the Federation of Holistic Therapists (FHT) UK and insured through them for malpractice, public and products liability. The policy is underwritten by Hiscox. The Federation of Holistic Therapists is authorised and regulated by the Financial Conduct Authority (FCA), No. 502095.'),
    ('What is your policy for treating minors and vulnerable adults?', 'For safeguarding reasons, children under 16 and vulnerable adults must be accompanied by their parent or guardian.'),
    ('I am nervous about my first appointment. Can I bring a friend?', 'Of course. The room is cosy, but there\'s space for a friend.'),
    ('How do I find you at the White Horse Leisure and Tennis Centre?', 'If you\'re not a member of the leisure centre, just tell staff you\'re there for sports massage and they\'ll let you through. I\'ll always offer to meet you in reception.'),
    ('What is your cancellation policy?', 'I need at least 24 hours\' notice. After that, full payment will be charged.'),
    ('What if I\'m running late?', 'Please call or message me as soon as possible. I\'ll do my best to give you your full appointment time, but this may not always be possible because of other bookings.'),
    ('Are there circumstances where you would decline treatment?', '<ul><li>I am not yet qualified for pregnancy or oncology massage.</li><li>If you currently have a fever, flu, covid or a bad cold, please rearrange your booking. These are contagious, and massage will make you feel worse.</li><li>If you have just had a vaccine, please wait 3 days.</li><li>Some medical conditions aren\'t suitable for massage, such as deep vein thrombosis, cardiovascular conditions, or if you are currently under medical investigation by a doctor.</li></ul>If you\'re unsure whether any of these apply to you, message or call me.'),
    ('What is your privacy and data protection policy?', 'At your first appointment I\'ll need to take your personal information as part of your treatment consultation. This is a legal obligation. Your information will not be shared with any third parties. I won\'t add you to mailing lists or contact you unless it\'s about a current or future booking. Your data is destroyed after the period specified by my insurance. If you book online, your details are stored securely and only used to arrange your appointment, and you can ask me to delete them at any time.'),
]
faq_html = '<div class="faq">' + ''.join(f'<details><summary>{q}</summary><div class="a">{a}</div></details>' for q, a in FAQS) + '</div>'
faq_schema = {"@context": "https://schema.org", "@type": "FAQPage", "mainEntity": [
    {"@type": "Question", "name": html.unescape(q), "acceptedAnswer": {"@type": "Answer", "text": re.sub(r'\s+', ' ', html.unescape(re.sub(r'<[^>]+>', ' ', a))).strip()}} for q, a in FAQS]}
write('/faqs/', page('/faqs/', 'FAQs | Sports Massage Abingdon | Team Jonty Massage',
  'Answers on booking, payment, what to wear, qualifications, insurance, cancellations and finding Team Jonty Massage at White Horse Leisure Centre, Abingdon.',
  'FAQs', 'Your<br><span class="gr">questions</span>',
  'Everything people usually ask before their first appointment. Can\'t find your answer? <a href="/contact-us/" style="color:var(--green2)">Get in touch</a>.',
  faq_html, img=IMG_GROUP, extra_head=f'<script type="application/ld+json">{json.dumps(faq_schema, ensure_ascii=False)}</script>\n'))

# Contact + booking
form = '''<form class="bform bk" id="book-form" method="post" action="/api/book.php" novalidate>
  <h2 id="book">Book an appointment</h2>
  <noscript><p class="small">Online booking needs JavaScript. Message Steve on WhatsApp on 07542 039366 instead.</p></noscript>
  <ol class="bk-steps" aria-label="Booking steps"><li data-step-tab="1" aria-current="step">Treatment</li><li data-step-tab="2">Time</li><li data-step-tab="3">Your details</li></ol>

  <fieldset class="bk-step" data-step="1">
    <legend class="sr">Choose a treatment</legend>
    <div class="bk-treatments">
      <?php $i = 0; foreach (bookable_treatments() as $slug => $t): ?>
        <label class="bk-t"><input type="radio" name="treatment" value="<?= h($slug) ?>" data-first="<?= !empty($t['first_visit_min']) ? (int) $t['first_visit_min'] : '' ?>"<?= $i++ === 0 ? ' checked' : '' ?>>
          <span class="bk-tn"><?= h($t['name']) ?></span><span class="bk-tm"><?= (int) $t['duration_min'] ?> min</span><span class="bk-tp"><?= h(money((int) $t['price_pence'])) ?></span></label>
      <?php endforeach; ?>
    </div>
    <label class="check" for="b-first" id="b-first-wrap"><input id="b-first" name="first_visit" type="checkbox" value="yes">This is my first visit <span class="small" id="b-first-note"></span></label>
    <button class="btn g" type="button" data-next="2">Choose a time</button>
  </fieldset>

  <fieldset class="bk-step" data-step="2" hidden>
    <legend class="sr">Choose a time</legend>
    <p class="small" id="bk-intro">Pick a time that suits you.</p>
    <div class="bk-nav">
      <button class="btn o bk-arrow" type="button" id="bk-prev" aria-label="Earlier dates">←</button>
      <span id="bk-range" aria-live="polite"></span>
      <button class="btn o bk-arrow" type="button" id="bk-next" aria-label="Later dates">→</button>
    </div>
    <div class="bk-grid" id="bk-grid" aria-live="polite"><p class="small">Loading times…</p></div>
    <p class="small" id="bk-jump" hidden></p>
    <input type="hidden" name="slot" id="b-slot">
    <div class="bk-row"><button class="btn o" type="button" data-next="1">Back</button><button class="btn g" type="button" data-next="3" id="bk-to3" disabled>Continue</button></div>
  </fieldset>

  <fieldset class="bk-step" data-step="3" hidden>
    <legend class="sr">Your details</legend>
    <p class="bk-summary" id="bk-summary"></p>
    <div class="r2">
      <label for="b-name">Name<input id="b-name" name="name" autocomplete="name" required maxlength="100"></label>
      <label for="b-phone">Mobile<input id="b-phone" name="phone" type="tel" autocomplete="tel" required maxlength="30"></label>
    </div>
    <label for="b-email">Email<input id="b-email" name="email" type="email" autocomplete="email" required maxlength="150"></label>
    <label for="b-msg">What's bothering you? (optional)<textarea id="b-msg" name="message" maxlength="2000" placeholder="E.g. right calf tightens on long runs, training for the Oxford Half"></textarea></label>
    <label class="check" for="b-consent"><input id="b-consent" name="consent" type="checkbox" value="yes" required>I'm happy for Team Jonty Massage to use these details to arrange my appointment. They won't be shared or used for marketing.</label>
    <label class="hp" aria-hidden="true">Leave this empty<input name="website" tabindex="-1" autocomplete="off"></label>
    <input type="hidden" name="t" value="">
    <div class="bk-row"><button class="btn o" type="button" data-next="2">Back</button><button class="btn g" type="submit" id="bk-submit">Book appointment</button></div>
    <p class="small">No payment is taken now. Payment is cash or bank transfer on the day. Please give 24 hours' notice to cancel.</p>
  </fieldset>
  <div class="msg" id="book-msg" role="status" aria-live="polite"></div>
</form>'''
contact_main = f'''<div class="cols">
<div>{form}</div>
<aside class="side">
  <h2>Contact</h2>
  <ul class="contact-list" style="margin-top:14px">
    <li><b>WhatsApp &amp; phone</b><a href="{WA_BOOK}" target="_blank" rel="noopener">07542 039366</a></li>
    <li><b>Email</b><a href="mailto:info@teamjontymassage.com">info@teamjontymassage.com</a></li>
    <li><b>Opening times</b>By appointment only</li>
    <li><b>Address</b>{ADDRESS}</li>
  </ul>
  <iframe class="mapf" title="Map of White Horse Leisure and Tennis Centre, Abingdon" src="https://www.google.com/maps?q=White+Horse+Leisure+and+Tennis+Centre,+Audlett+Drive,+Abingdon,+OX14+3PJ&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
  <p class="note">Not a leisure centre member? Tell reception you're here for sports massage and they'll let you through.</p>
</aside>
</div>'''
write('/contact-us/', page('/contact-us/', 'Book &amp; Contact | Sports Massage Abingdon | Team Jonty Massage',
  'Book a sports massage at White Horse Leisure &amp; Tennis Centre, Abingdon. Request online, WhatsApp 07542 039366 or email info@teamjontymassage.com.',
  'Contact', 'Book &amp;<br><span class="gr">contact</span>',
  'Choose a treatment and pick a time that suits you, or message me on WhatsApp. No payment is taken when you book.',
  contact_main, img=IMG_AFTER, pills=pills('<b>WhatsApp</b> 07542 039366', 'By appointment only', 'Abingdon OX14 3PJ'),
  scripts='<script src="/assets/js/contact.js"></script>\n'))

import hashlib
def _ver(rel):
    return hashlib.md5((ROOT / rel.lstrip('/')).read_bytes()).hexdigest()[:8]
for f in ROOT.rglob('index.php'):
    if f.parts[len(ROOT.parts)] in ('admin', 'app'): continue
    t = f.read_text()
    for a in ['/assets/css/site.css', '/assets/js/site.js', '/assets/js/home.js', '/assets/js/contact.js']:
        t = re.sub(re.escape(a) + r'(\?v=[0-9a-f]+)?"', a + '?v=' + _ver(a) + '"', t)
    f.write_text(t)
print('Built:', sorted(str(p.relative_to(ROOT)) for p in ROOT.rglob('index.php') if p.parts[len(ROOT.parts)] not in ('admin', 'app')))
