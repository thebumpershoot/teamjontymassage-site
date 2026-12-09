# Team Jonty Massage website

PHP site for teamjontymassage.com with its own booking system and admin area. Deployment: see [DEPLOY.md](DEPLOY.md).

## Structure
- Public pages: `/`, `/treatments/`, `/sports-massage/`, `/deep-tissue/`, `/pre-and-post-event-massage/`, `/postural-assessment/`, `/about-us/`, `/faqs/`, `/contact-us/`. URLs match the old WordPress site.
- `api/book.php`: booking request endpoint (validation, spam trap, rate limit, emails).
- `admin/`: dashboard, calendar, bookings, prices, content review, account and logins. One-off `setup.php`.
- `review/`: Steve's private monthly content review pages, media streaming and approvals.
- `app/`: shared code, never served (blocked by `.htaccess`). PHPMailer is in `app/vendor/phpmailer`.
- `assets/`: CSS and JS for the public site.
- `tools/build.py`: generates the public pages. `tools/src/home.html` is the homepage source.

## Booking statuses
Requested (new from the website) → Pending (waiting on the client) → Confirmed (has a date and time) → Completed. Also Cancelled and No-show.

## Security
- The config file lives outside `public_html`. Passwords are hashed with bcrypt, and clients' notes are encrypted with libsodium.
- Admin sessions use secure, HttpOnly, SameSite=Strict cookies and log out after 2 hours idle. Every admin form has a CSRF token.
- Login is rate limited per IP and per email. The booking form has a honeypot, a timing check, a same-site origin check and an hourly limit.
- Steve can permanently delete a booking, e.g. when a client asks for their data to be removed.

## Still to do
- Move the images off WordPress (`tools/fetch-images.sh`) before WordPress is removed.
- Replace the placeholder Instagram grid on the homepage with a live feed widget.
- Steve to review the body map text on the homepage.
