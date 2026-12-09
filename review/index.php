<?php
/* Client review page: /review/<slug>/ (rewritten to ?p=<slug>) */
require_once __DIR__ . '/../app/bootstrap.php';
require_once TJM_APP . '/content_view.php';

$slug = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($_GET['p'] ?? '')));
$plan = null;
try {
    ensure_schema();
    $plan = $slug !== '' ? find_plan_by_slug($slug) : null;
} catch (Throwable $e) {
    error_log('TJM review: ' . $e->getMessage());
}
if (!$plan || $plan['status'] !== 'published') {
    http_response_code(404);
    header('X-Robots-Tag: noindex');
    exit('<!DOCTYPE html><meta name="viewport" content="width=device-width"><title>Not found</title><p style="font-family:sans-serif;padding:24px">This review link isn\'t available. It may have been unpublished. Ask Chris for the latest link.</p>');
}
render_review_page($plan, plan_posts((int) $plan['id']), 'public');
