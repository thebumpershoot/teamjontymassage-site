<?php
require __DIR__ . '/_init.php';
$admin = require_admin();

$m = preg_match('/^\d{4}-\d{2}$/', $_GET['m'] ?? '') ? $_GET['m'] : date('Y-m');
$show_cancelled = !empty($_GET['cancelled']);
$first = new DateTimeImmutable($m . '-01');
$grid_start = $first->modify('-' . ((int) $first->format('N') - 1) . ' days');           // Monday on or before the 1st
$last = $first->modify('last day of this month');
$grid_end = $last->modify('+' . (7 - (int) $last->format('N')) . ' days');                 // Sunday on or after the last day

$by_day = [];
foreach (calendar_bookings($grid_start->format('Y-m-d'), $grid_end->format('Y-m-d'), $show_cancelled) as $b) {
    $by_day[booking_day($b)][] = $b;
}

function chip(array $b): string
{
    $label = $b['start_at'] ? date('G:i', strtotime($b['start_at'])) . ' ' : ($b['status'] === 'requested' ? 'Req: ' : '');
    $label .= $b['client_name'];
    $title = $b['client_name'] . ' · ' . $b['treatment_name'] . ' · ' . booking_statuses()[$b['status']] . ($b['start_at'] ? '' : ' · ' . ($b['preferred_time'] ?: 'any time'));
    return '<a class="chip c-' . h($b['status']) . '" href="/admin/booking.php?id=' . (int) $b['id'] . '" title="' . h($title) . '">' . h($label) . '</a>';
}

$q = fn(string $month) => '/admin/calendar.php?m=' . $month . ($show_cancelled ? '&amp;cancelled=1' : '');
$today = date('Y-m-d');

admin_header('Calendar', 'calendar', $admin);
?>
<div class="toolbar">
  <div class="calnav">
    <a class="btn ghost sm" href="<?= $q($first->modify('-1 month')->format('Y-m')) ?>" aria-label="Previous month">←</a>
    <h2><?= h($first->format('F Y')) ?></h2>
    <a class="btn ghost sm" href="<?= $q($first->modify('+1 month')->format('Y-m')) ?>" aria-label="Next month">→</a>
    <a class="btn ghost sm" href="/admin/calendar.php">Today</a>
  </div>
  <div class="legend">
    <span><i style="background:var(--req)"></i>Requested (on preferred day)</span>
    <span><i style="background:var(--pen)"></i>Pending</span>
    <span><i style="background:var(--con)"></i>Confirmed</span>
    <span><i style="background:var(--com)"></i>Completed</span>
    <a href="/admin/calendar.php?m=<?= h($m) ?><?= $show_cancelled ? '' : '&amp;cancelled=1' ?>"><?= $show_cancelled ? 'Hide' : 'Show' ?> cancelled</a>
  </div>
</div>

<div class="cal" role="grid" aria-label="<?= h($first->format('F Y')) ?>">
  <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d): ?><div class="dow"><?= $d ?></div><?php endforeach; ?>
  <?php for ($d = $grid_start; $d <= $grid_end; $d = $d->modify('+1 day')):
      $key = $d->format('Y-m-d');
      $cls = 'day' . ($d->format('m') !== $first->format('m') ? ' out' : '') . ($key === $today ? ' today' : ''); ?>
    <div class="<?= $cls ?>">
      <span class="num"><?= $d->format('j') ?></span>
      <?php foreach ($by_day[$key] ?? [] as $b) echo chip($b); ?>
    </div>
  <?php endfor; ?>
</div>

<div class="agenda">
  <?php $any = false;
  for ($d = $first; $d <= $last; $d = $d->modify('+1 day')):
      $key = $d->format('Y-m-d');
      if (empty($by_day[$key])) continue; $any = true; ?>
    <div class="aday"><h3><?= h($d->format('l j F')) ?><?= $key === $today ? ' · Today' : '' ?></h3>
      <div class="list" style="display:grid;gap:6px"><?php foreach ($by_day[$key] as $b) echo chip($b); ?></div></div>
  <?php endfor; if (!$any): ?><p class="empty">No bookings this month.</p><?php endif; ?>
</div>

<p class="muted" style="margin-top:14px;font-size:13px">Requests without a confirmed time show on the day the client asked for. Requests with no preferred day appear in <a href="/admin/bookings.php?status=requested">Bookings</a>.</p>
<?php admin_footer();
