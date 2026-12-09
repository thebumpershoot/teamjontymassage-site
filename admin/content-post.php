<?php
require __DIR__ . '/_init.php';
$admin = require_admin();

$post = isset($_GET['id']) ? find_post((int) $_GET['id']) : null;
$plan = find_plan((int) ($post['plan_id'] ?? ($_GET['plan'] ?? 0)));
if (!$plan || (isset($_GET['id']) && !$post)) { http_response_code(404); admin_header('Not found', 'content', $admin); echo '<h1>Post not found</h1><p><a href="/admin/content.php">Back</a></p>'; admin_footer(); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? 'save';
    if ($a === 'delete' && $post) {
        delete_post((int) $post['id']);
        flash('Post deleted.');
        redirect('/admin/content-plan.php?id=' . (int) $plan['id']);
    }
    if ($a === 'delmedia' && $post) {
        $m = find_media((int) ($_POST['media'] ?? 0));
        if ($m && (int) $m['post_id'] === (int) $post['id']) delete_media((int) $m['id']);
        flash('File removed.');
        redirect('/admin/content-post.php?id=' . (int) $post['id']);
    }
    if ($a === 'movemedia' && $post) {
        $ids = array_map('intval', array_column($post['media'], 'id'));
        $i = array_search((int) ($_POST['media'] ?? 0), $ids, true);
        $j = ($_POST['dir'] ?? '') === 'left' ? $i - 1 : $i + 1;
        if ($i !== false && isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            $st = db()->prepare('UPDATE content_media SET sort_order = ? WHERE id = ?');
            foreach ($ids as $n => $mid) $st->execute([($n + 1) * 10, $mid]);
        }
        redirect('/admin/content-post.php?id=' . (int) $post['id'] . '#media');
    }

    $d = [
        'plan_id' => (int) $plan['id'],
        'phase' => str_clean($_POST['phase'] ?? '', 200),
        'post_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['post_date'] ?? '') ? $_POST['post_date'] : null,
        'format' => str_clean($_POST['format'] ?? '', 200),
        'topic' => str_clean($_POST['topic'] ?? '', 300),
        'purpose' => str_clean($_POST['purpose'] ?? '', 4000),
        'caption' => str_clean($_POST['caption'] ?? '', 6000),
        'hashtags' => str_clean($_POST['hashtags'] ?? '', 1000),
        'notes' => str_clean($_POST['notes'] ?? '', 8000),
    ];
    if ($d['topic'] === '') $errors[] = 'Add a topic so Steve knows what the post is.';
    $tags = preg_match_all('/#\w+/u', $d['hashtags']);
    if ($tags > 5) $errors[] = 'That\'s ' . $tags . ' hashtags. The TJM rule is 5 at most.';
    if (!$errors) {
        $pid = save_post($d, $post ? (int) $post['id'] : null);
        $reset = $_POST['review_status'] ?? '';
        if (isset(review_statuses()[$reset]) && (!$post || $reset !== $post['review_status'])) {
            db()->prepare('UPDATE content_posts SET review_status = ? WHERE id = ?')->execute([$reset, $pid]);
        }
        $up_errors = [];
        if (!empty($_FILES['media']['name']) && is_array($_FILES['media']['name'])) {
            foreach (array_keys($_FILES['media']['name']) as $k) {
                $f = ['name' => $_FILES['media']['name'][$k], 'type' => $_FILES['media']['type'][$k], 'tmp_name' => $_FILES['media']['tmp_name'][$k], 'error' => $_FILES['media']['error'][$k], 'size' => $_FILES['media']['size'][$k]];
                if ($msg = store_media_upload($pid, $f)) $up_errors[] = $msg;
            }
        }
        foreach ($up_errors as $e) flash($e, 'err');
        flash($post ? 'Post saved.' : 'Post added.');
        redirect('/admin/content-post.php?id=' . $pid);
    }
}

$v = $post ?? ['phase' => '', 'post_date' => null, 'format' => '', 'topic' => '', 'purpose' => '', 'caption' => '', 'hashtags' => '', 'notes' => '', 'review_status' => 'pending', 'client_comment' => '', 'media' => []];
if ($errors) $v = array_merge($v, $d);
$phases = db()->prepare("SELECT DISTINCT phase FROM content_posts WHERE plan_id = ? AND phase <> '' ORDER BY phase");
$phases->execute([$plan['id']]);
$phases = $phases->fetchAll(PDO::FETCH_COLUMN);

admin_header($post ? ($post['topic'] ?: 'Post') : 'New post', 'content', $admin);
?>
<p style="margin:0 0 6px"><a href="/admin/content-plan.php?id=<?= (int) $plan['id'] ?>">← <?= h($plan['title']) ?></a></p>
<h1><?= $post ? h($post['topic'] ?: 'Post') : 'New post' ?></h1>
<?php foreach ($errors as $e): ?><div class="flash err" role="alert"><?= h($e) ?></div><?php endforeach; ?>

<?php if ($post && $post['client_comment']): ?>
  <div class="flash <?= $post['review_status'] === 'changes' ? 'warn' : '' ?>"><strong>Steve (<?= h(review_statuses()[$post['review_status']]) ?>):</strong> <?= nl2br(h($post['client_comment'])) ?></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="grid g2" style="align-items:start">
  <?= csrf_field() ?>
  <div class="card form">
    <div class="grid g2">
      <label for="pd">Post date<input id="pd" name="post_date" type="date" value="<?= h($v['post_date'] ?? '') ?>"></label>
      <label for="ph">Phase <span class="hint">Optional heading</span><input id="ph" name="phase" value="<?= h($v['phase']) ?>" list="phases" maxlength="200"></label>
    </div>
    <datalist id="phases"><?php foreach ($phases as $ph): ?><option value="<?= h($ph) ?>"><?php endforeach; ?></datalist>
    <label for="fm">Format<input id="fm" name="format" value="<?= h($v['format']) ?>" placeholder="Reel, Carousel (7 slides), Single image…" maxlength="200"></label>
    <label for="tp">Topic<input id="tp" name="topic" value="<?= h($v['topic']) ?>" maxlength="300" required></label>
    <label for="pu">Purpose<textarea id="pu" name="purpose" style="min-height:80px"><?= h($v['purpose']) ?></textarea></label>
    <label for="ca">Caption<textarea id="ca" name="caption" style="min-height:220px"><?= h($v['caption']) ?></textarea></label>
    <label for="ht">Hashtags <span class="hint">Max 5</span><input id="ht" name="hashtags" value="<?= h($v['hashtags']) ?>" maxlength="1000"></label>
    <label for="nt">Production notes <span class="hint">Slide text, edit notes, footage. Steve sees these folded away.</span><textarea id="nt" name="notes" style="min-height:140px"><?= h($v['notes']) ?></textarea></label>
  </div>
  <div class="grid">
    <section class="card form" id="media">
      <h2>Graphics &amp; video</h2>
      <?php if ($v['media']): ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:10px">
          <?php foreach ($v['media'] as $n => $m): $src = '/admin/media.php?m=' . (int) $m['id']; ?>
            <figure style="margin:0;border:1px solid var(--line);border-radius:4px;overflow:hidden;background:#fff">
              <?php if (str_starts_with($m['mime'], 'video/')): ?><video src="<?= h($src) ?>" preload="metadata" muted playsinline style="width:100%;aspect-ratio:4/5;object-fit:cover;background:#000"></video>
              <?php else: ?><img src="<?= h($src) ?>" alt="" style="width:100%;aspect-ratio:4/5;object-fit:cover"><?php endif; ?>
              <figcaption style="padding:6px;font-size:11px;display:flex;justify-content:space-between;gap:4px;align-items:center">
                <span><?= $n + 1 ?></span>
                <span style="display:flex;gap:2px">
                  <button class="btn ghost sm" style="min-height:28px;padding:0 6px" form="mf-l-<?= (int) $m['id'] ?>"<?= $n === 0 ? ' disabled' : '' ?> aria-label="Move earlier">←</button>
                  <button class="btn ghost sm" style="min-height:28px;padding:0 6px" form="mf-r-<?= (int) $m['id'] ?>"<?= $n === count($v['media']) - 1 ? ' disabled' : '' ?> aria-label="Move later">→</button>
                  <button class="btn danger sm" style="min-height:28px;padding:0 6px" form="mf-d-<?= (int) $m['id'] ?>" data-confirm="Remove this file?" aria-label="Remove">✕</button>
                </span>
              </figcaption>
            </figure>
          <?php endforeach; ?>
        </div>
      <?php else: ?><p class="muted" style="margin:0">Nothing uploaded yet.</p><?php endif; ?>
      <label for="up">Add files <span class="hint">JPG, PNG, WebP, GIF, MP4, MOV, WebM up to 300 MB each. Pick several for a carousel, in slide order.</span><input id="up" name="media[]" type="file" multiple accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/quicktime,video/webm"></label>
    </section>
    <section class="card form">
      <h2>Review status</h2>
      <label for="rs">Status<select id="rs" name="review_status">
        <?php foreach (review_statuses() as $k => $label): ?><option value="<?= h($k) ?>"<?= $v['review_status'] === $k ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
      </select></label>
      <p class="muted" style="margin:0;font-size:13px">After making Steve's changes, set this back to "Waiting for review" so he checks it again.</p>
    </section>
    <div class="actions">
      <button class="btn" type="submit"><?= $post ? 'Save post' : 'Add post' ?></button>
      <a class="btn ghost" href="/admin/content-plan.php?id=<?= (int) $plan['id'] ?>">Back to plan</a>
    </div>
    <?php if ($post): ?>
      <button class="btn danger" type="submit" form="pdel" data-confirm="Delete this post and its files?">Delete post</button>
    <?php endif; ?>
  </div>
</form>
<?php if ($post): ?>
  <form id="pdel" method="post" hidden><?= csrf_field() ?><input type="hidden" name="action" value="delete"></form>
  <?php foreach ($v['media'] as $m): $mid = (int) $m['id']; ?>
    <form id="mf-l-<?= $mid ?>" method="post" hidden><?= csrf_field() ?><input type="hidden" name="action" value="movemedia"><input type="hidden" name="media" value="<?= $mid ?>"><input type="hidden" name="dir" value="left"></form>
    <form id="mf-r-<?= $mid ?>" method="post" hidden><?= csrf_field() ?><input type="hidden" name="action" value="movemedia"><input type="hidden" name="media" value="<?= $mid ?>"><input type="hidden" name="dir" value="right"></form>
    <form id="mf-d-<?= $mid ?>" method="post" hidden><?= csrf_field() ?><input type="hidden" name="action" value="delmedia"><input type="hidden" name="media" value="<?= $mid ?>"></form>
  <?php endforeach; ?>
<?php endif; ?>
<?php admin_footer();
