<?php
/* Media for a published review page, authorised by the plan's private link. */
require_once __DIR__ . '/../app/bootstrap.php';
$slug = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($_GET['p'] ?? '')));
$m = find_media((int) ($_GET['m'] ?? 0));
$plan = $slug !== '' ? find_plan_by_slug($slug) : null;
if (!$m || !$plan || (int) $m['plan_id'] !== (int) $plan['id'] || $plan['status'] !== 'published') {
    http_response_code(404);
    exit('Not found');
}
stream_media($m);
