<?php
require __DIR__ . '/_init.php';
$admin = require_admin();

$counts = array_fill_keys(array_keys(booking_statuses()), 0);
foreach (db()->query('SELECT status, COUNT(*) AS n FROM bookings GROUP BY status') as $r) $counts[$r['status']] = (int) $r['n'];

$needs = db()->query("SELECT * FROM bookings WHERE status IN ('requested','pending') ORDER BY CASE status WHEN 'requested' THEN 0 ELSE 1 END, created_at")->fetchAll();

$st = db()->prepare("SELECT * FROM bookings WHERE status = 'confirmed' AND start_at >= ? AND start_at < ? ORDER BY start_at");
$st->execute([date('Y-m-d 00:00:00'), date('Y-m-d 00:00:00', strtotime('+8 days'))]);
$upcoming = $st->fetchAll();

$st = db()->prepare("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed' AND start_at < ?");
$st->execute([date('Y-m-d H:i:s', time() - 3600 * 3)]);
$past_confirmed = (int) $st->fetchColumn();

$first = explode(' ', trim($admin['name'] ?: 'Steve'))[0];
admin_header('Dashboard', 'dashboard', $admin);
?>
<h1>Hi <?= h($first) ?></h1>
<p class="sub"><?= h(date('l j F Y')) ?></p>

<div class="grid g4" style="margin-bottom:20px">
  <a class="card stat req" href="/admin/bookings.php?status=requested"><b><?= $counts['requested'] ?></b><span>New requests</span></a>
  <a class="card stat pen" href="/admin/bookings.php?status=pending"><b><?= $counts['pending'] ?></b><span>Pending</span></a>
  <a class="card stat con" href="/admin/calendar.php"><b><?= count($upcoming) ?></b><span>Confirmed, next 7 days</span></a>
  <a class="card stat" href="/admin/bookings.php?status=completed"><b><?= $counts['completed'] ?></b><span>Completed</span></a>
</div>

<?php if ($past_confirmed): ?>
  <div class="flash warn"><?= $past_confirmed ?> confirmed appointment<?= $past_confirmed === 1 ? ' is' : 's are' ?> in the past. <a href="/admin/bookings.php?status=confirmed&amp;past=1">Mark them completed or no-show</a>.</div>
<?php endif; ?>

<div class="grid g2">
  <section class="card">
    <h2>Needs action</h2>
    <?php if (!$needs): ?><p class="empty">Nothing waiting. Nice.</p><?php else: ?>
    <ul class="list">
      <?php foreach ($needs as $b): ?>
        <li><a href="/admin/booking.php?id=<?= (int) $b['id'] ?>">
          <span><span class="who"><?= h($b['client_name']) ?></span><small><?= h($b['treatment_name']) ?> · <?= h(booking_when($b)) ?></small></span>
          <?= status_badge($b['status']) ?></a></li>
      <?php endforeach; ?>
    </ul><?php endif; ?>
  </section>
  <section class="card">
    <h2>Coming up</h2>
    <?php if (!$upcoming): ?><p class="empty">No confirmed appointments in the next 7 days.</p><?php else: ?>
    <ul class="list">
      <?php foreach ($upcoming as $b): ?>
        <li><a href="/admin/booking.php?id=<?= (int) $b['id'] ?>">
          <span><span class="who"><?= h(date('D j M, g:ia', strtotime($b['start_at']))) ?></span><small><?= h($b['client_name']) ?> · <?= h($b['treatment_name']) ?></small></span>
          <?= status_badge($b['status']) ?></a></li>
      <?php endforeach; ?>
    </ul><?php endif; ?>
    <p style="margin:14px 0 0"><a href="/admin/calendar.php">Open calendar →</a></p>
  </section>
</div>
<?php admin_footer();
