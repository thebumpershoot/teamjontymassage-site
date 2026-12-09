<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_once TJM_APP . '/auth.php';
require_once TJM_APP . '/admin_layout.php';

if (!has_config()) {
    http_response_code(500);
    exit('Configuration file missing. See DEPLOY.md.');
}

try {
    ensure_schema();
} catch (Throwable $e) {
    error_log('TJM schema: ' . $e->getMessage());
}
