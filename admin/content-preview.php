<?php
/* Shows the review page exactly as Steve will see it, read-only, for drafts too. */
require __DIR__ . '/_init.php';
require_admin();
require_once TJM_APP . '/content_view.php';
$plan = find_plan((int) ($_GET['id'] ?? 0));
if (!$plan) { http_response_code(404); exit('Plan not found'); }
render_review_page($plan, plan_posts((int) $plan['id']), 'preview');
