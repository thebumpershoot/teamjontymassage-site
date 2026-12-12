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
    $slot = str_clean($_POST['slot'] ?? '', 16);
    $message = str_clean($_POST['message'] ?? '', 2000);
    $first = !empty($_POST['first_visit']);
    $consent = !empty($_POST['consent']);

    if ($name === '' || $phone === '') respond(false, 'Please add your name and mobile number.', 422);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) respond(false, 'Please check your email address.', 422);
    if (!preg_match('/^[0-9 +()\-]{7,30}$/', $phone)) respond(false, 'Please check your mobile number.', 422);
    if (!$consent) respond(false, 'Please tick the box so I can use your details to arrange the appointment.', 422);

    ensure_schema();
    $all = treatments();
    if (!isset($all[$slug]) || (int) $all[$slug]['bookable'] !== 1) respond(false, 'Please choose a treatment.', 422);
    $treatment = $all[$slug];
    $duration = ($first && !empty($treatment['first_visit_min'])) ? (int) $treatment['first_visit_min'] : (int) $treatment['duration_min'];
    $dt = DateTime::createFromFormat('!Y-m-d H:i', $slot);
    if (!$dt || $dt->format('Y-m-d H:i') !== $slot) respond(false, 'Please pick a time.', 422);

    throttle_hit('book', $ip);
    $auto = (bool) setting('auto_confirm');
    $b = with_booking_lock(function () use ($slot, $duration, $auto, $treatment, $name, $email, $phone, $first, $message, $consent, $ip) {
        if (!slot_is_open($slot, $duration)) return null;
        return create_booking([
            'source' => 'website', 'status' => $auto ? 'confirmed' : 'requested', 'treatment' => $treatment,
            'client_name' => $name, 'client_email' => $email, 'client_phone' => $phone,
            'first_visit' => $first, 'preferred_date' => substr($slot, 0, 10), 'preferred_time' => substr($slot, 11, 5),
            'start_at' => $slot . ':00', 'duration_min' => $duration,
            'message' => $message, 'consent' => $consent, 'ip_hash' => $ip,
        ]);
    });
    if (!$b) respond(false, 'Sorry, that time has just been taken. Please pick another.', 409);

    $sent_steve = mail_new_request_to_steve($b);
    $sent_client = $auto ? mail_confirmed($b) : mail_request_received($b);
    booking_event((int) $b['id'], 'email', ($sent_steve ? 'Alert sent to Steve' : 'Alert to Steve FAILED') . '; ' . ($sent_client ? ($auto ? 'confirmation' : 'acknowledgement') . ' sent to client' : 'email to client FAILED'));
    if ($wants_json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true, 'confirmed' => $auto, 'when' => fmt_dt($b['start_at']), 'ref' => $b['ref']]);
        exit;
    }
    respond(true);
} catch (Throwable $e) {
    error_log('TJM booking error: ' . $e->getMessage());
    respond(false, 'Something went wrong saving your request.', 500);
}
