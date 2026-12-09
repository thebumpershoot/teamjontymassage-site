<?php
declare(strict_types=1);

define('TJM', true);
define('TJM_APP', __DIR__);

(function () {
    $candidates = array_filter([
        getenv('TJM_CONFIG') ?: null,
        dirname(__DIR__, 2) . '/tjm-config.php',   // one level above public_html
        __DIR__ . '/config.php',                    // fallback, blocked by app/.htaccess
    ]);
    foreach ($candidates as $file) {
        if (is_file($file)) {
            $GLOBALS['TJM_CONFIG'] = require $file;
            return;
        }
    }
    $GLOBALS['TJM_CONFIG'] = null;
})();

function cfg(string $key, $default = null)
{
    $c = $GLOBALS['TJM_CONFIG'] ?? null;
    return is_array($c) && array_key_exists($key, $c) ? $c[$key] : $default;
}

function has_config(): bool
{
    return is_array($GLOBALS['TJM_CONFIG'] ?? null);
}

date_default_timezone_set((string) cfg('timezone', 'Europe/London'));
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/treatments.php';
require_once __DIR__ . '/bookings.php';
require_once __DIR__ . '/mail.php';
