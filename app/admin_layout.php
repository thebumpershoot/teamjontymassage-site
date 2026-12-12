<?php
defined('TJM') || exit;

function admin_header(string $title, string $active = '', ?array $admin = null): void
{
    $nav = [
        'dashboard' => ['/admin/', 'Dashboard'],
        'calendar' => ['/admin/calendar.php', 'Calendar'],
        'availability' => ['/admin/availability.php', 'Availability'],
        'bookings' => ['/admin/bookings.php', 'Bookings'],
        'treatments' => ['/admin/treatments.php', 'Prices'],
        'content' => ['/admin/content.php', 'Content'],
        'account' => ['/admin/account.php', 'Account'],
    ];
    ?><!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= h($title) ?> · TJM Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Montserrat:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/admin/admin.css?v=<?= h(substr(md5_file(dirname(__DIR__) . '/admin/admin.css'), 0, 8)) ?>">
</head>
<body>
<?php if ($admin): ?>
<header class="bar">
  <a class="brand" href="/admin/">TJM <span>Admin</span></a>
  <nav aria-label="Admin">
    <?php foreach ($nav as $k => [$href, $label]): ?>
      <a href="<?= h($href) ?>"<?= $k === $active ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="bar-right">
    <a class="btn sm" href="/admin/booking.php?new=1">+ Booking</a>
    <form method="post" action="/admin/logout.php"><?= csrf_field() ?><button class="link" type="submit">Log out</button></form>
  </div>
</header>
<?php endif; ?>
<main class="page">
<?php foreach (take_flash() as [$type, $msg]): ?>
  <div class="flash <?= h($type) ?>" role="status"><?= h($msg) ?></div>
<?php endforeach;
}

function admin_footer(): void
{
    ?></main>
<script src="/admin/admin.js?v=<?= h(substr(md5_file(dirname(__DIR__) . '/admin/admin.js'), 0, 8)) ?>"></script>
</body>
</html>
<?php
}

function status_badge(string $status): string
{
    $labels = booking_statuses();
    return '<span class="badge s-' . h($status) . '">' . h($labels[$status] ?? $status) . '</span>';
}

function booking_when(array $b): string
{
    if ($b['start_at']) return fmt_dt($b['start_at']);
    return 'Wants: ' . ($b['preferred_date'] ? fmt_date($b['preferred_date']) : 'any day') . ', ' . strtolower($b['preferred_time'] ?: 'any time');
}

function wa_link(string $phone, string $text = ''): string
{
    $digits = preg_replace('/\D+/', '', $phone);
    if (str_starts_with($digits, '0')) $digits = '44' . substr($digits, 1);
    return 'https://wa.me/' . $digits . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}
