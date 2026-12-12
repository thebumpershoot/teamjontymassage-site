<?php require __DIR__ . '/../app/public.php'; ?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Book &amp; Contact | Sports Massage Abingdon | Team Jonty Massage</title>
<meta name="description" content="Book a sports massage at White Horse Leisure &amp; Tennis Centre, Abingdon. Request online, WhatsApp 07542 039366 or email info@teamjontymassage.com.">
<link rel="canonical" href="https://teamjontymassage.com/contact-us/">
<meta property="og:title" content="Book &amp; Contact | Sports Massage Abingdon | Team Jonty Massage">
<meta property="og:description" content="Book a sports massage at White Horse Leisure &amp; Tennis Centre, Abingdon. Request online, WhatsApp 07542 039366 or email info@teamjontymassage.com.">
<meta property="og:url" content="https://teamjontymassage.com/contact-us/">
<meta property="og:image" content="https://teamjontymassage.com/wp-content/uploads/2026/08/Footballers-Training-at-Golden-Hour-%E2%80%94-Team-Jonty-Massage.jpg">
<link rel="icon" href="https://teamjontymassage.com/wp-content/uploads/2024/03/Team-Jonty-FAVICON.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Montserrat:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/site.css?v=52227915">
</head>
<body class="inner">
<header class="top" id="top">
  <div class="wrap">
    <a href="/" aria-label="Team Jonty Massage home"><img src="https://teamjontymassage.com/wp-content/uploads/2024/03/Team-Jonty-Logo-1.png" alt="Team Jonty Massage" width="46" height="46"></a>
    <nav aria-label="Main"><a href="/#pain">Where it hurts</a><a href="/treatments/">Treatments</a><a href="/about-us/">About</a><a href="/faqs/">FAQs</a><a href="/contact-us/">Contact</a></nav>
    <a class="btn g" href="/contact-us/#book">Book now</a>
  </div>
</header>
<main>
<section class="phero" style="--img:url('https://teamjontymassage.com/wp-content/uploads/2026/08/Footballers-After-Training-at-Golden-Hour-%E2%80%94-Team-Jonty-Massage.jpg')">
  <div class="wrap">
    <p class="crumbs"><a href="/">Home</a> / Contact</p>
    <h1 class="disp">Book &amp;<br><span class="gr">contact</span></h1>
    <p class="lead">Choose a treatment and pick a time that suits you, or message me on WhatsApp. No payment is taken when you book.</p>
    <div class="pills"><span class="pill"><b>WhatsApp</b> 07542 039366</span><span class="pill">By appointment only</span><span class="pill">Abingdon OX14 3PJ</span></div>
  </div>
</section>
<section class="band">
  <div class="wrap">
    <div class="cols">
<div><form class="bform bk" id="book-form" method="post" action="/api/book.php" novalidate>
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
</form></div>
<aside class="side">
  <h2>Contact</h2>
  <ul class="contact-list" style="margin-top:14px">
    <li><b>WhatsApp &amp; phone</b><a href="https://wa.me/447542039366?text=Hi%20Steve%2C%20I%27d%20like%20to%20book%20a%20massage" target="_blank" rel="noopener">07542 039366</a></li>
    <li><b>Email</b><a href="mailto:info@teamjontymassage.com">info@teamjontymassage.com</a></li>
    <li><b>Opening times</b>By appointment only</li>
    <li><b>Address</b>White Horse Leisure &amp; Tennis Centre, Audlett Drive, Abingdon, OX14 3PJ</li>
  </ul>
  <iframe class="mapf" title="Map of White Horse Leisure and Tennis Centre, Abingdon" src="https://www.google.com/maps?q=White+Horse+Leisure+and+Tennis+Centre,+Audlett+Drive,+Abingdon,+OX14+3PJ&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
  <p class="note">Not a leisure centre member? Tell reception you're here for sports massage and they'll let you through.</p>
</aside>
</div>
  </div>
</section>

</main>
<footer>
  <div class="wrap">
    <div class="fg">
      <img src="https://teamjontymassage.com/wp-content/uploads/2024/03/Team-Jonty-Logo-1.png" alt="Team Jonty Massage" style="height:56px;width:auto">
      <nav aria-label="Footer"><a href="/sports-massage/">Sports Massage</a><a href="/deep-tissue/">Deep Tissue</a><a href="/pre-and-post-event-massage/">Pre &amp; Post-Event</a><a href="/postural-assessment/">Postural Assessment</a><a href="/about-us/">About</a><a href="/faqs/">FAQs</a><a href="https://www.instagram.com/teamjontymassage/" target="_blank" rel="noopener">Instagram</a><a href="https://www.facebook.com/profile.php?id=61560412177020" target="_blank" rel="noopener">Facebook</a></nav>
      <div class="acc"><img src="https://teamjontymassage.com/wp-content/uploads/elementor/thumbs/FHT-Logo-1-r4285t80sa7fawg84f73k1tto6v2tojb654ia4f5uk.png" alt="FHT member" loading="lazy"><img src="https://teamjontymassage.com/wp-content/uploads/elementor/thumbs/itecqualifiedlogo-rrcrlec9e9q3d6y3i1ms02z6cyc2h34hradc1gxvsy.png" alt="ITEC qualified" loading="lazy"></div>
    </div>
    <div class="base"><span>© <span id="yr">2026</span> Team Jonty Massage</span><span>Website by <a href="https://creativetap.co.uk" target="_blank" rel="noopener">Creative Tap</a></span></div>
  </div>
</footer>
<script src="/assets/js/site.js?v=dc70485c"></script>
<script src="/assets/js/contact.js?v=f8906af8"></script>
</body>
</html>
