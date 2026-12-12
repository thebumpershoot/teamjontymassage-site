<?php
declare(strict_types=1);

define('TJM', true);
define('TJM_APP', __DIR__);

(function () {
    // Config lives outside every web folder: the first folder above the site
    // whose path doesn't contain public_html (e.g. /home/u123/domains/site.com/).
    $candidates = [getenv('TJM_CONFIG') ?: null];
    $dir = dirname(__DIR__);
    for ($i = 0; $i < 6 && $dir !== dirname($dir); $i++) {
        $dir = dirname($dir);
        if (strpos($dir, '/public_html') === false) {
            $candidates[] = $dir . '/tjm-config.php';
            break;
        }
    }
    $candidates[] = __DIR__ . '/config.php';        // fallback, blocked by app/.htaccess
    $candidates = array_filter($candidates);
    foreach ($candidates as $file) {
        if (is_file($file)) {
            $GLOBALS['TJM_CONFIG_FILE'] = $file;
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

/** Private folder for uploads, next to the config file (outside every web folder). */
function storage_dir(): string
{
    $dir = cfg('storage_dir') ?: dirname((string) ($GLOBALS['TJM_CONFIG_FILE'] ?? __DIR__)) . '/tjm-storage';
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    return rtrim($dir, '/');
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
require_once __DIR__ . '/content.php';
require_once __DIR__ . '/availability.php';
