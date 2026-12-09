<?php
/* Public booking request endpoint. POST only. */
require_once __DIR__ . '/../app/bootstrap.php';

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$wants_json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function respond(bool $ok, string $error = '', int $code = 200): never
{
    global $wants_json;
    if ($wants_json) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($ok ? ['ok' => true] : ['ok' => false, 'error' => $error]);
    } else {
        header('Location: /contact-us/?' . ($ok ? 'booked=1' : 'error=' . rawurlencode($error)) . '#book', true, 303);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(false, 'Method not allowed.', 405);

// Same-site check: browsers send Origin on POST; refuse other sites posting here
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')) && parse_url($origin, PHP_URL_HOST) !== parse_url((string) cfg('site_url'), PHP_URL_HOST)) {
    respond(false, 'Request refused.', 403);
}

// Honeypot and too-fast submissions: pretend success so bots learn nothing
if (!empty($_POST['website'])) respond(true);
$t = (int) ($_POST['t'] ?? 0);
if ($t > 0 && (time() * 1000 - $t) < 3000) respond(true);

try {
    $ip = client_ip_hash();
    throttle_prune();
    if (throttle_count('book', $ip, 3600) >= 5) {
        respond(false, 'Too many requests from this connection. Please message Steve on WhatsApp instead.', 429);
    }

    $name = str_clean($_POST['name'] ?? '', 100);
    $email = str_clean($_POST['email'] ?? '', 150);
    $phone = str_clean($_POST['phone'] ?? '', 30);
    $slug = str_clean($_POST['treatment'] ?? '', 60);
    $date = str_clean($_POST['date'] ?? '', 10);
    $time = str_clean($_POST['time'] ?? '', 20);
    $message = str_clean($_POST['message'] ?? '', 2000);
    $first = !empty($_POST['first_visit']);
    $consent = !empty($_POST['consent']);

    if ($name === '' || $phone === '') respond(false, 'Please add your name and mobile number.', 422);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) respond(false, 'Please check your email address.', 422);
    if (!preg_match('/^[0-9 +()\-]{7,30}$/', $phone)) respond(false, 'Please check your mobile number.', 422);
    if (!$consent) respond(false, 'Please tick the box so I can use your details to arrange the appointment.', 422);
    if (!in_array($time, ['Any time', 'Morning', 'Afternoon', 'Evening'], true)) $time = 'Any time';
    if ($date !== '') {
        $d = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date || $date < date('Y-m-d') || $date > date('Y-m-d', strtotime('+1 year'))) $date = '';
    }

    $all = treatments();
    if ($slug === 'not-sure' || !isset($all[$slug]) || (int) $all[$slug]['bookable'] !== 1) {
        $treatment = ['id' => null, 'name' => 'Not sure yet', 'price_pence' => 0, 'duration_min' => 60, 'first_visit_min' => null];
    } else {
        $treatment = $all[$slug];
    }

    throttle_hit('book', $ip);
    $b = create_booking([
        'source' => 'website', 'status' => 'requested', 'treatment' => $treatment,
        'client_name' => $name, 'client_email' => $email, 'client_phone' => $phone,
        'first_visit' => $first, 'preferred_date' => $date, 'preferred_time' => $time,
        'message' => $message, 'consent' => $consent, 'ip_hash' => $ip,
    ]);

    $sent_steve = mail_new_request_to_steve($b);
    $sent_client = mail_request_received($b);
    booking_event((int) $b['id'], 'email', ($sent_steve ? 'Alert sent to Steve' : 'Alert to Steve FAILED') . '; ' . ($sent_client ? 'acknowledgement sent to client' : 'acknowledgement to client FAILED'));

    respond(true);
} catch (Throwable $e) {
    error_log('TJM booking error: ' . $e->getMessage());
    respond(false, 'Something went wrong saving your request.', 500);
}
