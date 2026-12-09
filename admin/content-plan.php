<?php
require __DIR__ . '/_init.php';
$admin = require_admin();

$plan = find_plan((int) ($_GET['id'] ?? 0));
if (!$plan) { http_response_code(404); admin_header('Not found', 'content', $admin); echo '<h1>Plan not found</h1><p><a href="/admin/content.php">Back</a></p>'; admin_footer(); exit; }
$id = (int) $plan['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? '';
    if ($a === 'save') {
        $title = str_clean($_POST['title'] ?? '', 200) ?: $plan['title'];
        $intro = str_clean($_POST['intro'] ?? '', 4000);
        db()->prepare('UPDATE content_plans SET title = ?, intro = ?, updated_at = ? WHERE id = ?')->execute([$title, $intro, now(), $id]);
        flash('Plan saved.');
    } elseif ($a === 'publish' || $a === 'unpublish') {
        db()->prepare('UPDATE content_plans SET status = ?, updated_at = ? WHERE id = ?')->execute([$a === 'publish' ? 'published' : 'draft', now(), $id]);
        flash($a === 'publish' ? 'Published. Copy the link and send it to Steve.' : 'Unpublished. Steve\'s link no longer works.');
    } elseif ($a === 'newlink') {
        db()->prepare('UPDATE content_plans SET slug = ?, updated_at = ? WHERE id = ?')->execute([new_plan_slug($plan['title']), now(), $id]);
        flash('New private link created. The old one no longer works.', 'warn');
    } elseif ($a === 'move') {
        $posts = plan_posts($id);
        $ids = array_map('intval', array_column($posts, 'id'));
        $i = array_search((int) ($_POST['post'] ?? 0), $ids, true);
        $j = ($_POST['dir'] ?? '') === 'up' ? $i - 1 : $i + 1;
        if ($i !== false && isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            $st = db()->prepare('UPDATE content_posts SET sort_order = ? WHERE id = ?');
            foreach ($ids as $n => $pid) $st->execute([($n + 1) * 10, $pid]);
        }
    } elseif ($a === 'sortdate') {
        $st = db()->prepare('SELECT id FROM content_posts WHERE plan_id = ? ORDER BY post_date IS NULL, post_date, sort_order');
        $st->execute([$id]);
        $up = db()->prepare('UPDATE content_posts SET sort_order = ? WHERE id = ?');
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $n => $pid) $up->execute([($n + 1) * 10, $pid]);
        flash('Posts sorted by date.');
    } elseif ($a === 'delete') {
        delete_plan($id);
        flash('Plan "' . $plan['title'] . '" and its uploads were deleted.');
        redirect('/admin/content.php');
    }
    redirect('/admin/content-plan.php?id=' . $id);
}

$posts = plan_posts($id);
$c = review_counts($posts);
$link = rtrim((string) cfg('site_url'), '/') . '/review/' . $plan['slug'] . '/';
$no_media = count(array_filter($posts, fn($p) => !$p['media']));
$statuses = review_statuses();

admin_header($plan['title'], 'content', $admin);
?>
<div class="toolbar">
  <div><h1><?= h($plan['title']) ?></h1>
    <p class="sub" style="margin:0"><span class="badge <?= $plan['status'] === 'published' ? 's-confirmed' : 's-completed' ?>"><?= $plan['status'] === 'published' ? 'Live link' : 'Draft' ?></span>
    &nbsp;<?= count($posts) ?> posts · <strong style="color:var(--con)"><?= $c['approved'] ?> approved</strong> · <strong style="color:var(--pen)"><?= $c['changes'] ?> changes</strong> · <?= $c['pending'] ?> waiting</p></div>
  <div class="actions">
    <a class="btn ghost" href="/admin/content-preview.php?id=<?= $id ?>" target="_blank" rel="noopener">Preview</a>
    <a class="btn" href="/admin/content-post.php?plan=<?= $id ?>">+ Add post</a>
  </div>
</div>

<div class="grid g2" style="align-items:start;margin-bottom:16px">
  <section class="card">
    <h2>Steve's link</h2>
    <?php if ($plan['status'] === 'published'): ?>
      <input readonly value="<?= h($link) ?>" aria-label="Review link" data-select>
      <div class="actions" style="margin-top:10px">
        <a class="btn sm" href="<?= h(wa_link('07542039366', 'Hi Steve, here are next month\'s posts for you to review: ' . $link)) ?>" target="_blank" rel="noopener">Send on WhatsApp</a>
        <a class="btn ghost sm" href="<?= h($link) ?>" target="_blank" rel="noopener">Open</a>
        <form method="post" style="display:inline"><?= csrf_field() ?><button class="btn ghost sm" name="action" value="unpublish">Unpublish</button></form>
        <form method="post" style="display:inline"><?= csrf_field() ?><button class="btn ghost sm" name="action" value="newlink" data-confirm="Make a new private link? The current one will stop working.">New link</button></form>
      </div>
    <?php else: ?>
      <p class="muted" style="margin-top:0">The link only works once you publish.<?= $no_media ? ' ' . $no_media . ' post' . ($no_media === 1 ? ' has' : 's have') . ' no graphic or video yet. Steve will see "coming soon" for those.' : '' ?></p>
      <form method="post"><?= csrf_field() ?><button class="btn" name="action" value="publish">Publish and get link</button></form>
    <?php endif; ?>
    <?php if ($plan['feedback_at']): ?>
      <h2 style="margin-top:20px">Steve's general feedback <small class="muted" style="font-weight:400">sent <?= h(fmt_dt($plan['feedback_at'])) ?></small></h2>
      <p style="white-space:pre-line;margin:0"><?= $plan['feedback'] !== '' ? h($plan['feedback']) : '<span class="muted">No general comments</span>' ?></p>
    <?php endif; ?>
  </section>
  <form method="post" class="card form">
    <?= csrf_field() ?><input type="hidden" name="action" value="save">
    <h2>Plan details</h2>
    <label for="pt">Title<input id="pt" name="title" value="<?= h($plan['title']) ?>" maxlength="200"></label>
    <label for="pi">Questions for Steve <span class="hint">Shown at the top of his page. Leave blank for none.</span><textarea id="pi" name="intro" maxlength="4000"><?= h($plan['intro']) ?></textarea></label>
    <div class="actions"><button class="btn ghost" type="submit">Save</button></div>
  </form>
</div>

<section class="card" style="padding:0">
  <div class="toolbar" style="padding:16px 20px 0;margin:0"><h2 style="margin:0">Posts</h2>
    <form method="post"><?= csrf_field() ?><button class="btn ghost sm" name="action" value="sortdate">Sort by date</button></form></div>
  <?php if (!$posts): ?><p class="empty" style="padding:0 20px 20px">No posts yet.</p><?php else: ?>
  <div class="scroll"><table class="tbl stack">
    <thead><tr><th>Date</th><th>Post</th><th>Media</th><th>Steve</th><th class="r">Order</th></tr></thead>
    <tbody>
    <?php foreach ($posts as $n => $p): ?>
      <tr>
        <td style="white-space:nowrap"><?= h($p['post_date'] ? date('D j M', strtotime($p['post_date'])) : '—') ?></td>
        <td><a class="row" href="/admin/content-post.php?id=<?= (int) $p['id'] ?>"><?= h($p['topic'] ?: 'Untitled post') ?></a><br><small><?= h(mb_strimwidth($p['format'], 0, 70, '…')) ?><?= $p['phase'] ? ' · ' . h($p['phase']) : '' ?></small></td>
        <td><?= $p['media'] ? count($p['media']) . ' file' . (count($p['media']) === 1 ? '' : 's') : '<span style="color:var(--pen);font-weight:700">None yet</span>' ?></td>
        <td><span class="badge <?= ['approved' => 's-confirmed', 'changes' => 's-pending'][$p['review_status']] ?? 's-completed' ?>"><?= h($statuses[$p['review_status']]) ?></span>
          <?php if ($p['client_comment']): ?><br><small>“<?= h(mb_strimwidth($p['client_comment'], 0, 140, '…')) ?>”</small><?php endif; ?></td>
        <td class="r"><form method="post" style="display:inline-flex;gap:4px"><?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="post" value="<?= (int) $p['id'] ?>">
          <button class="btn ghost sm" name="dir" value="up" aria-label="Move up"<?= $n === 0 ? ' disabled' : '' ?>>↑</button>
          <button class="btn ghost sm" name="dir" value="down" aria-label="Move down"<?= $n === count($posts) - 1 ? ' disabled' : '' ?>>↓</button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div><?php endif; ?>
</section>

<section class="card" style="margin-top:16px">
  <h2>Delete plan</h2>
  <p class="muted" style="margin-top:0">Removes the plan, all its posts and uploaded files.</p>
  <form method="post"><?= csrf_field() ?><button class="btn danger" name="action" value="delete" data-confirm="Delete this plan, all posts and uploads? This can't be undone.">Delete plan</button></form>
</section>
<?php admin_footer();
