<?php
defined('TJM') || exit;

function h($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(int $pence): string
{
    if ($pence <= 0) return 'Free';
    return '£' . ($pence % 100 === 0 ? number_format($pence / 100) : number_format($pence / 100, 2));
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function client_ip_hash(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return hash_hmac('sha256', $ip, (string) cfg('app_key', 'tjm'));
}

function str_clean(?string $s, int $max): string
{
    $s = trim((string) $s);
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
    return mb_substr($s, 0, $max);
}

/* ---------- Encryption for health notes (libsodium) ---------- */
function app_key_bytes(): string
{
    $k = base64_decode((string) cfg('app_key', ''), true);
    if ($k === false || strlen($k) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
        throw new RuntimeException('app_key must be 32 random bytes, base64-encoded.');
    }
    return $k;
}

function enc(?string $plain): ?string
{
    if ($plain === null || $plain === '') return null;
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return 'v1:' . base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, app_key_bytes()));
}

function dec(?string $stored): string
{
    if (!$stored) return '';
    if (strncmp($stored, 'v1:', 3) !== 0) return '';
    $raw = base64_decode(substr($stored, 3), true);
    if ($raw === false || strlen($raw) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) return '';
    $out = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), app_key_bytes());
    return $out === false ? '[could not decrypt]' : $out;
}

/* ---------- Throttling (booking form, login) ---------- */
function throttle_hit(string $bucket, string $key): void
{
    db()->prepare('INSERT INTO throttle (bucket, key_hash, at) VALUES (?, ?, ?)')->execute([$bucket, $key, now()]);
}

function throttle_count(string $bucket, string $key, int $seconds): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM throttle WHERE bucket = ? AND key_hash = ? AND at >= ?');
    $st->execute([$bucket, $key, date('Y-m-d H:i:s', time() - $seconds)]);
    return (int) $st->fetchColumn();
}

function throttle_prune(): void
{
    if (random_int(1, 50) === 1) {
        db()->prepare('DELETE FROM throttle WHERE at < ?')->execute([date('Y-m-d H:i:s', time() - 86400 * 2)]);
    }
}

function fmt_date(?string $ymd): string
{
    if (!$ymd) return '';
    $t = strtotime($ymd);
    return $t ? date('D j M Y', $t) : '';
}

function fmt_dt(?string $dt): string
{
    if (!$dt) return '';
    $t = strtotime($dt);
    return $t ? date('D j M Y, g:ia', $t) : '';
}
