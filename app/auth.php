<?php
defined('TJM') || exit;

const TJM_IDLE_SECONDS = 7200;          // log out after 2 hours idle
const TJM_LOGIN_IP_LIMIT = 6;           // failed attempts per IP per 15 minutes
const TJM_LOGIN_EMAIL_LIMIT = 10;       // failed attempts per email per hour

function admin_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('tjm_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/admin/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

function admin_headers(): void
{
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store, private');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' https://teamjontymassage.com data:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
}

function current_admin(): ?array
{
    admin_session_start();
    if (empty($_SESSION['admin_id'])) return null;
    if (time() - (int) ($_SESSION['last_seen'] ?? 0) > TJM_IDLE_SECONDS) {
        admin_logout();
        return null;
    }
    $_SESSION['last_seen'] = time();
    $st = db()->prepare('SELECT id, email, name FROM admins WHERE id = ?');
    $st->execute([(int) $_SESSION['admin_id']]);
    return $st->fetch() ?: null;
}

function require_admin(): array
{
    admin_headers();
    $a = current_admin();
    if (!$a) {
        header('Location: /admin/login.php');
        exit;
    }
    return $a;
}

function admin_login(string $email, string $password): string
{
    $ip = client_ip_hash();
    $email_key = hash_hmac('sha256', strtolower($email), (string) cfg('app_key'));
    if (throttle_count('login_ip', $ip, 900) >= TJM_LOGIN_IP_LIMIT || throttle_count('login_email', $email_key, 3600) >= TJM_LOGIN_EMAIL_LIMIT) {
        return 'Too many attempts. Please wait 15 minutes and try again.';
    }
    $st = db()->prepare('SELECT * FROM admins WHERE email = ?');
    $st->execute([strtolower(trim($email))]);
    $a = $st->fetch();
    // Always run password_verify so timing doesn't reveal whether the email exists
    $hash = $a['password_hash'] ?? '$2y$10$ntGyi/V0E5BAiNiXD2og.uGAoGfnkLIbvn2fxKa2HtCrTImJRsiIO';
    if (!password_verify($password, $hash) || !$a) {
        throttle_hit('login_ip', $ip);
        throttle_hit('login_email', $email_key);
        return 'Email or password is incorrect.';
    }
    if (password_needs_rehash($a['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $a['id']]);
    }
    admin_session_start();
    session_regenerate_id(true);
    $_SESSION = ['admin_id' => (int) $a['id'], 'last_seen' => time(), 'csrf' => bin2hex(random_bytes(32))];
    db()->prepare('UPDATE admins SET last_login_at = ? WHERE id = ?')->execute([now(), $a['id']]);
    return '';
}

function admin_logout(): void
{
    admin_session_start();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Strict']);
    }
    session_destroy();
}

function csrf_token(): string
{
    admin_session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_check(): void
{
    admin_session_start();
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
    if (!$ok) {
        http_response_code(400);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
}

function flash(string $msg, string $type = 'ok'): void
{
    admin_session_start();
    $_SESSION['flash'][] = [$type, $msg];
}

function take_flash(): array
{
    admin_session_start();
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $to): void
{
    header('Location: ' . $to, true, 303);
    exit;
}

function valid_password(string $p): string
{
    if (mb_strlen($p) < 12) return 'Use at least 12 characters.';
    return '';
}
