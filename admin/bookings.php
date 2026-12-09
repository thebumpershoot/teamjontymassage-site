<?php
require __DIR__ . '/_init.php';
$admin = require_admin();

$statuses = booking_statuses();
$status = isset($statuses[$_GET['status'] ?? '']) ? $_GET['status'] : '';
$q = str_clean($_GET['q'] ?? '', 100);
$past = !empty($_GET['past']);
$page = max(1, (int) ($_GET['p'] ?? 1));
$per = 50;

$where = [];
$args = [];
if ($status) { $where[] = 'status = ?'; $args[] = $status; }
if ($past) { $where[] = 'start_at < ?'; $args[] = date('Y-m-d H:i:s', time() - 3600 * 3); }
if ($q !== '') {
    $where[] = '(client_name LIKE ? OR client_email LIKE ? OR client_phone LIKE ? OR ref LIKE ?)';
    $like = '%' . $q . '%';
    array_push($args, $like, $like, $like, $like);
}
$sql_where = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$st = db()->prepare('SELECT COUNT(*) FROM bookings' . $sql_where);
$st->execute($args);
$total = (int) $st->fetchColumn();

$order = in_array($status, ['requested', 'pending'], true) ? 'created_at ASC' : 'COALESCE(start_at, preferred_date, created_at) DESC';
$st = db()->prepare('SELECT * FROM bookings' . $sql_where . " ORDER BY $order LIMIT $per OFFSET " . (($page - 1) * $per));
$st->execute($args);
$rows = $st->fetchAll();

$link = fn(array $over) => '/admin/bookings.php?' . h(http_build_query(array_filter(array_merge(['status' => $status, 'q' => $q], $over))));

admin_header('Bookings', 'bookings', $admin);
?>
<div class="toolbar">
  <h1>Bookings</h1>
  <form method="get" role="search">
    <?php if ($status): ?><input type="hidden" name="status" value="<?= h($status) ?>"><?php endif; ?>
    <input name="q" value="<?= h($q) ?>" placeholder="Name, email, phone or ref" aria-label="Search bookings">
    <button class="btn ghost" type="submit">Search</button>
  </form>
</div>
<nav class="tabs" aria-label="Filter by status">
  <a href="<?= $link(['status' => '']) ?>"<?= $status === '' ? ' aria-current="true"' : '' ?>>All</a>
  <?php foreach ($statuses as $k => $label): ?>
    <a href="<?= $link(['status' => $k]) ?>"<?= $status === $k ? ' aria-current="true"' : '' ?>><?= h($label) ?></a>
  <?php endforeach; ?>
</nav>

<?php if (!$rows): ?>
  <div class="card"><p class="empty">No bookings found.</p></div>
<?php else: ?>
<div class="scroll card" style="padding:0">
<table class="tbl stack">
  <thead><tr><th>Client</th><th>Treatment</th><th>When</th><th>Status</th><th class="r">Price</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $b): ?>
    <tr>
      <td><a class="row" href="/admin/booking.php?id=<?= (int) $b['id'] ?>"><?= h($b['client_name']) ?></a><br><small><?= h($b['ref']) ?> · <?= h($b['client_phone']) ?></small></td>
      <td><?= h($b['treatment_name']) ?><?= $b['first_visit'] ? ' <small>(first visit)</small>' : '' ?></td>
      <td><?= h(booking_when($b)) ?></td>
      <td><?= status_badge($b['status']) ?></td>
      <td class="r"><?= h(money((int) $b['price_pence'])) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php if ($total > $per): ?>
  <div class="actions" style="margin-top:14px">
    <?php if ($page > 1): ?><a class="btn ghost sm" href="<?= $link(['p' => $page - 1]) ?>">← Newer</a><?php endif; ?>
    <?php if ($page * $per < $total): ?><a class="btn ghost sm" href="<?= $link(['p' => $page + 1]) ?>">Older →</a><?php endif; ?>
    <span class="muted"><?= $total ?> bookings</span>
  </div>
<?php endif; ?>
<?php endif; ?>
<?php admin_footer();
