<?php
/* Saves Steve's decisions and sends the feedback summary. POST only, JSON. */
require_once __DIR__ . '/../app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

function out(bool $ok, array $extra = [], int $code = 200): never
{
    http_response_code($code);
    echo json_encode(['ok' => $ok] + $extra);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, ['error' => 'Method not allowed'], 405);
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''))) out(false, ['error' => 'Refused'], 403);

try {
    $ip = client_ip_hash();
    throttle_prune();
    if (throttle_count('review', $ip, 3600) >= 300) out(false, ['error' => 'Too many changes in a short time. Wait a few minutes.'], 429);

    $slug = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($_POST['p'] ?? '')));
    $plan = $slug !== '' ? find_plan_by_slug($slug) : null;
    if (!$plan || $plan['status'] !== 'published') out(false, ['error' => 'This review link is no longer active'], 404);
    throttle_hit('review', $ip);

    $action = $_POST['action'] ?? '';
    if ($action === 'review') {
        $post = find_post((int) ($_POST['post'] ?? 0));
        if (!$post || (int) $post['plan_id'] !== (int) $plan['id']) out(false, ['error' => 'Post not found'], 404);
        $decision = in_array($_POST['decision'] ?? '', ['pending', 'approved', 'changes'], true) ? $_POST['decision'] : 'pending';
        $comment = str_clean($_POST['comment'] ?? '', 2000);
        db()->prepare('UPDATE content_posts SET review_status = ?, client_comment = ?, reviewed_at = ? WHERE id = ?')
            ->execute([$decision, $comment, now(), $post['id']]);
        out(true, ['counts' => review_counts(plan_posts((int) $plan['id']))]);
    }

    if ($action === 'done') {
        if (throttle_count('review_done', $ip, 3600) >= 6) out(false, ['error' => 'Feedback was sent a few times already. Chris has it.'], 429);
        throttle_hit('review_done', $ip);
        $feedback = str_clean($_POST['feedback'] ?? '', 4000);
        db()->prepare('UPDATE content_plans SET feedback = ?, feedback_at = ? WHERE id = ?')->execute([$feedback, now(), $plan['id']]);
        $plan = find_plan((int) $plan['id']);
        $sent = mail_review_summary($plan, plan_posts((int) $plan['id']));
        if (!$sent) out(false, ['error' => 'Saved, but the email to Chris failed'], 502);
        out(true);
    }
    out(false, ['error' => 'Unknown action'], 400);
} catch (Throwable $e) {
    error_log('TJM review action: ' . $e->getMessage());
    out(false, ['error' => 'Something went wrong'], 500);
}
