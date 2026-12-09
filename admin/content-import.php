<?php
require __DIR__ . '/_init.php';
$admin = require_admin();

$plans = db()->query('SELECT id, title FROM content_plans ORDER BY created_at DESC')->fetchAll();
$md = '';
$parsed = null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $md = (string) ($_POST['brief'] ?? '');
    if (!empty($_FILES['file']['tmp_name']) && is_uploaded_file($_FILES['file']['tmp_name'])) {
        if ($_FILES['file']['size'] > 2 * 1024 * 1024) $errors[] = 'That file is over 2 MB. Paste the text instead.';
        else $md = (string) file_get_contents($_FILES['file']['tmp_name']);
    }
    $md = mb_substr($md, 0, 400000);
    if (trim($md) === '' && !$errors) $errors[] = 'Paste the brief, or choose a .md or .txt file.';
    if (!$errors) {
        $parsed = parse_brief($md);
        if (!$parsed['posts']) $errors[] = 'No posts found. Each post needs a heading like "## Wed 9 Dec — Topic".';
    }
    if (!$errors && ($_POST['go'] ?? '') === 'import') {
        $into = (int) ($_POST['into'] ?? 0);
        if ($into && !find_plan($into)) $into = 0;
        if (!$into && trim((string) ($_POST['title'] ?? '')) !== '') $parsed['title'] = str_clean($_POST['title'], 200);
        $id = import_brief($parsed, $into ?: null);
        flash(count($parsed['posts']) . ' posts imported. Add the graphics and videos, then publish and send Steve the link.');
        redirect('/admin/content-plan.php?id=' . $id);
    }
}

admin_header('Import a brief', 'content', $admin);
?>
<h1>Import a brief</h1>
<p class="sub">Paste the monthly content brief (the markdown plan from the TJM project). Each <code>## Day date — Topic</code> section becomes a post with its format, purpose, caption and hashtags. Slide text and edit notes go into the production notes, and the "Steve to confirm" list becomes the questions at the top of his page.</p>
<?php foreach ($errors as $e): ?><div class="flash err" role="alert"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="card form">
  <?= csrf_field() ?>
  <label for="brief">Brief<textarea id="brief" name="brief" style="min-height:260px;font-family:ui-monospace,Menlo,monospace;font-size:14px" placeholder="# TJM — January 2027 Content Plan&#10;&#10;## Mon 4 Jan — ..."><?= h($md) ?></textarea></label>
  <label for="file">Or upload the .md file<input id="file" name="file" type="file" accept=".md,.txt,text/markdown,text/plain"></label>
  <?php if ($parsed && $parsed['posts'] && !$errors): ?>
    <div class="card" style="background:#fafbfa">
      <h2>Preview: <?= count($parsed['posts']) ?> posts found</h2>
      <div class="scroll"><table class="tbl stack">
        <thead><tr><th>Date</th><th>Topic</th><th>Format</th><th>Caption</th></tr></thead>
        <tbody><?php foreach ($parsed['posts'] as $p): ?>
          <tr><td><?= h($p['post_date'] ? date('D j M', strtotime($p['post_date'])) : '—') ?></td><td><?= h($p['topic']) ?></td><td><small><?= h(mb_strimwidth($p['format'], 0, 60, '…')) ?></small></td><td><small><?= h(mb_strimwidth($p['caption'], 0, 90, '…')) ?></small></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
      <?php if ($parsed['intro'] !== ''): ?><p style="margin:14px 0 0"><strong>Questions for Steve:</strong></p><p class="muted" style="white-space:pre-line;margin:4px 0 0"><?= h($parsed['intro']) ?></p><?php endif; ?>
      <div class="grid g2" style="margin-top:16px">
        <label for="title">Plan title<input id="title" name="title" value="<?= h($parsed['title']) ?>" maxlength="200"></label>
        <label for="into">Add to<select id="into" name="into"><option value="0">A new plan</option>
          <?php foreach ($plans as $pl): ?><option value="<?= (int) $pl['id'] ?>"><?= h($pl['title']) ?> (existing)</option><?php endforeach; ?></select></label>
      </div>
    </div>
    <div class="actions">
      <button class="btn" type="submit" name="go" value="import">Import <?= count($parsed['posts']) ?> posts</button>
      <button class="btn ghost" type="submit" name="go" value="preview">Refresh preview</button>
    </div>
  <?php else: ?>
    <div class="actions"><button class="btn" type="submit" name="go" value="preview">Preview</button><a class="btn ghost" href="/admin/content.php">Cancel</a></div>
  <?php endif; ?>
</form>
<?php admin_footer();
