<?php
require __DIR__ . '/_init.php';
$admin = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $title = str_clean($_POST['title'] ?? '', 200);
    if ($title === '') {
        flash('Give the month a title, e.g. "January 2027".', 'err');
        redirect('/admin/content.php');
    }
    $id = create_plan($title);
    flash('Plan created. Add posts below, or import a brief.');
    redirect('/admin/content-plan.php?id=' . $id);
}

$plans = db()->query('SELECT * FROM content_plans ORDER BY created_at DESC')->fetchAll();
$counts = [];
foreach (db()->query('SELECT plan_id, review_status, COUNT(*) n FROM content_posts GROUP BY plan_id, review_status') as $r) {
    $counts[$r['plan_id']][$r['review_status']] = (int) $r['n'];
}

admin_header('Content', 'content', $admin);
?>
<div class="toolbar">
  <div><h1>Content review</h1><p class="sub" style="margin:0">Monthly social media plans for Steve to review and approve.</p></div>
  <div class="actions"><a class="btn" href="/admin/content-import.php">Import a brief</a></div>
</div>

<div class="grid g2" style="align-items:start">
  <section class="card">
    <h2>Plans</h2>
    <?php if (!$plans): ?><p class="empty">No plans yet. Import a brief or start a blank one.</p><?php else: ?>
    <ul class="list">
      <?php foreach ($plans as $p): $c = $counts[$p['id']] ?? []; $n = array_sum($c); ?>
        <li><a href="/admin/content-plan.php?id=<?= (int) $p['id'] ?>">
          <span><span class="who"><?= h($p['title']) ?></span>
            <small><?= $n ?> post<?= $n === 1 ? '' : 's' ?> · <?= (int) ($c['approved'] ?? 0) ?> approved · <?= (int) ($c['changes'] ?? 0) ?> changes<?= $p['feedback_at'] ? ' · feedback ' . h(date('j M', strtotime($p['feedback_at']))) : '' ?></small></span>
          <span class="badge <?= $p['status'] === 'published' ? 's-confirmed' : 's-completed' ?>"><?= $p['status'] === 'published' ? 'Live link' : 'Draft' ?></span></a></li>
      <?php endforeach; ?>
    </ul><?php endif; ?>
  </section>
  <section class="card">
    <h2>Start a blank plan</h2>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label for="t">Title<input id="t" name="title" placeholder="January 2027" maxlength="200" required></label>
      <button class="btn ghost" type="submit">Create plan</button>
    </form>
    <p class="muted" style="font-size:13px;margin:16px 0 0">Quicker: <a href="/admin/content-import.php">import the monthly brief</a> and every post is created for you.</p>
  </section>
</div>
<?php admin_footer();
