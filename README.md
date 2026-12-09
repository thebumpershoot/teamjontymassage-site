# Team Jonty Massage: static site

Redesign of teamjontymassage.com as a plain HTML/CSS site (no WordPress).

## Structure

- `index.html`: homepage
- `assets/css/styles.css`: all styles (brand green #5CAB49, black, charcoal #3F444B, Montserrat)
- `assets/js/main.js`: mobile menu, hero gallery, contact form → WhatsApp

## Before launch

1. **Images**: these currently load from the live WordPress uploads folder. Run `./fetch-images.sh` on a Mac, then switch the URLs in `index.html` to `assets/img/...` so the site doesn't depend on WordPress.
2. **Reviews**: replace the three placeholder review cards with real Google reviews.
3. **Instagram**: replace the placeholder tile grid with a live feed widget (Behold, LightWidget or similar).
4. **Inner pages**: build `/about-us/`, `/faqs/`, `/sports-massage/`, `/deep-tissue/`, `/pre-and-post-event-massage/`, `/postural-assessment/` as folders with an `index.html` each, so existing URLs (and Google rankings) carry over.
5. **Booking**: Bookly doesn't work on a static site. For now booking goes through WhatsApp and email. Add a booking embed later if you want one.
