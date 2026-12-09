<?php
defined('TJM') || exit;

/**
 * Renders the client review page for a content plan.
 * $mode: 'public' (Steve reviewing via his link) or 'preview' (admin preview, read-only).
 */
function render_review_page(array $plan, array $posts, string $mode = 'public'): void
{
    $public = $mode === 'public';
    $media_url = fn(array $m) => $public
        ? '/review/media.php?p=' . rawurlencode($plan['slug']) . '&m=' . (int) $m['id']
        : '/admin/media.php?m=' . (int) $m['id'];
    $counts = review_counts($posts);
    $total = count($posts);
    $css_v = @substr(md5_file(dirname(__DIR__) . '/assets/css/site.css'), 0, 8);
    $js_v = @substr(md5_file(dirname(__DIR__) . '/assets/js/review.js'), 0, 8);
    $statuses = review_statuses();
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');
    ?><!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= h($plan['title']) ?> · Content review · Team Jonty Massage</title>
<link rel="icon" href="https://teamjontymassage.com/wp-content/uploads/2024/03/Team-Jonty-FAVICON.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Montserrat:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/site.css?v=<?= h($css_v) ?>">
<style>
.rv-top{position:sticky;top:0;z-index:40;background:rgba(11,12,13,.95);backdrop-filter:blur(8px);border-bottom:1px solid var(--line)}
.rv-top .wrap{display:flex;align-items:center;justify-content:space-between;gap:16px;min-height:64px}
.rv-top img{height:40px;width:auto}
.rv-prog{display:flex;align-items:center;gap:12px;font-size:13px;font-weight:700;color:var(--mute)}
.rv-bar{width:140px;height:6px;background:var(--line);display:flex;overflow:hidden}
.rv-bar i{display:block;height:100%}
.rv-bar .a{background:var(--green)}.rv-bar .c{background:#e0a03a}
.rv-head{padding:clamp(40px,6vw,80px) 0 28px;border-bottom:1px solid var(--line)}
.rv-head h1{font-size:clamp(48px,8vw,104px)}
.rv-head .lead{margin-top:16px}
.rv-confirm{margin-top:28px;background:var(--panel);border:1px solid var(--line);border-left:4px solid #e0a03a;padding:20px 22px;max-width:760px}
.rv-confirm h2{font-size:15px;margin:0 0 10px;font-family:Montserrat,sans-serif;font-weight:800;text-transform:none;letter-spacing:0}
.rv-confirm div{white-space:pre-line;color:#d6dbd8;font-size:15px}
.rv-phase{font-family:Anton,Impact,sans-serif;font-weight:400;text-transform:uppercase;font-size:clamp(26px,3.4vw,40px);color:var(--green);margin:56px 0 0;line-height:1}
.rv-post{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:clamp(20px,4vw,48px);padding:40px 0;border-bottom:1px solid var(--line);align-items:start}
.rv-meta{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:10px}
.rv-date{font-family:Anton,Impact,sans-serif;font-size:clamp(28px,3.4vw,40px);text-transform:uppercase;line-height:1;margin:0 0 12px}
.rv-pill{border:1px solid var(--line);padding:5px 10px;font-size:13px;font-weight:700}
.rv-st{padding:5px 10px;font-size:12px;font-weight:800;border-radius:999px;background:#2a2e32;color:#cfd4d1}
.rv-st.approved{background:var(--green);color:#071005}.rv-st.changes{background:#e0a03a;color:#1a1100}
.rv-topic{font-size:clamp(20px,2vw,24px);font-weight:800;margin:0 0 10px;line-height:1.25}
.rv-purpose{color:var(--mute);font-size:15px;margin:0 0 18px}
.rv-media{display:flex;gap:10px;overflow-x:auto;scroll-snap-type:x mandatory;padding-bottom:8px}
.rv-media>*{flex:0 0 auto;scroll-snap-align:start;max-height:560px;max-width:100%;background:#000;border:1px solid var(--line)}
.rv-media img{height:auto;width:min(420px,100%)}
.rv-media video{width:min(320px,100%)}
.rv-media.one>*{width:100%;max-width:440px}
.rv-nomedia{border:1px dashed #3a3f44;padding:28px;color:var(--mute);font-size:14px;text-align:center}
.rv-cap{background:#f4f6f5;color:#14171a;padding:18px 18px 14px;position:relative;font-size:15px;line-height:1.55}
.rv-cap p{white-space:pre-line;margin:0 0 12px}
.rv-cap p[data-caption]{padding-right:58px}
.rv-cap .tags{color:#2f6fde;font-weight:600;margin:0}
.rv-copy{position:absolute;top:10px;right:10px;font:700 12px Montserrat,sans-serif;background:#14171a;color:#fff;border:0;padding:7px 10px;cursor:pointer}
.rv-label{font-size:12px;font-weight:800;color:var(--mute);margin:0 0 8px}
details.rv-notes{margin-top:14px;border:1px solid var(--line);padding:12px 14px}
details.rv-notes summary{cursor:pointer;font-weight:700;font-size:14px}
details.rv-notes div{white-space:pre-line;color:#cdd2cf;font-size:14px;margin-top:10px}
.rv-act{margin-top:18px;background:var(--panel);border:1px solid var(--line);padding:16px;display:grid;gap:12px}
.rv-act .btns{display:flex;flex-wrap:wrap;gap:8px}
.rv-act button{font:800 14px Montserrat,sans-serif;min-height:46px;padding:0 18px;cursor:pointer;border:2px solid var(--line);background:transparent;color:var(--ink)}
.rv-act button.ok[aria-pressed=true]{background:var(--green);border-color:var(--green);color:#071005}
.rv-act button.ch[aria-pressed=true]{background:#e0a03a;border-color:#e0a03a;color:#1a1100}
.rv-act textarea{font:inherit;font-size:16px;color:var(--ink);background:var(--bg);border:1.5px solid #3a3f44;padding:10px 12px;min-height:84px;width:100%}
.rv-act .saved{font-size:13px;color:var(--mute);min-height:1.2em}
.rv-final{padding:56px 0 80px}
.rv-final .box{background:var(--green);color:#071005;padding:clamp(24px,4vw,44px);display:grid;gap:14px;max-width:820px}
.rv-final h2{font-size:clamp(36px,5vw,64px)}
.rv-final textarea{font:inherit;font-size:16px;border:0;padding:12px;min-height:110px;width:100%}
.rv-final button{justify-self:start}
.rv-final .done{font-weight:700}
.rv-preview{background:#e0a03a;color:#1a1100;text-align:center;font-weight:800;padding:10px 16px}
@media(max-width:860px){.rv-post{grid-template-columns:minmax(0,1fr)}.rv-prog .rv-bar{width:80px}}
</style>
</head>
<body data-slug="<?= h($plan['slug']) ?>" data-mode="<?= h($mode) ?>">
<?php if (!$public): ?><div class="rv-preview">Preview: this is what Steve sees<?= $plan['status'] !== 'published' ? '. Not published yet, so his link won\'t work until you publish it.' : '.' ?></div><?php endif; ?>
<header class="rv-top"><div class="wrap">
  <img src="https://teamjontymassage.com/wp-content/uploads/2024/03/Team-Jonty-Logo-1.png" alt="Team Jonty Massage">
  <div class="rv-prog" aria-live="polite"><span id="rv-count"><?= $counts['approved'] ?> of <?= $total ?> approved</span>
    <span class="rv-bar" aria-hidden="true"><i class="a" id="rv-bar-a" style="width:<?= $total ? round($counts['approved'] / $total * 100) : 0 ?>%"></i><i class="c" id="rv-bar-c" style="width:<?= $total ? round($counts['changes'] / $total * 100) : 0 ?>%"></i></span></div>
</div></header>

<main>
<section class="rv-head"><div class="wrap">
  <h1 class="disp"><?= h($plan['title']) ?></h1>
  <p class="lead">Have a look through each post below. Approve the ones you're happy with, or tap "Request changes" and say what you'd like different. When you're done, send your feedback at the bottom.</p>
  <?php if (trim((string) $plan['intro']) !== ''): ?>
    <div class="rv-confirm"><h2>Before anything goes live, please confirm</h2><div><?= h($plan['intro']) ?></div></div>
  <?php endif; ?>
</div></section>

<div class="wrap">
<?php $phase = null; foreach ($posts as $p):
    if ($p['phase'] !== '' && $p['phase'] !== $phase): $phase = $p['phase']; ?>
  <h2 class="rv-phase"><?= h($phase) ?></h2>
<?php endif; ?>
  <article class="rv-post" id="post-<?= (int) $p['id'] ?>" data-post="<?= (int) $p['id'] ?>">
    <div>
      <p class="rv-date"><?= h(post_date_label($p['post_date']) ?: 'Date to be set') ?></p>
      <div class="rv-meta">
        <?php if ($p['format'] !== ''): ?><span class="rv-pill"><?= h($p['format']) ?></span><?php endif; ?>
        <span class="rv-st <?= h($p['review_status']) ?>" data-status-badge><?= h($statuses[$p['review_status']] ?? '') ?></span>
      </div>
      <h3 class="rv-topic"><?= h($p['topic']) ?></h3>
      <?php if (trim((string) $p['purpose']) !== ''): ?><p class="rv-purpose"><?= h($p['purpose']) ?></p><?php endif; ?>
      <?php if ($p['media']): ?>
        <div class="rv-media<?= count($p['media']) === 1 ? ' one' : '' ?>">
          <?php foreach ($p['media'] as $m): $u = h($media_url($m)); ?>
            <?php if (str_starts_with($m['mime'], 'video/')): ?>
              <video src="<?= $u ?>" controls playsinline preload="metadata"></video>
            <?php else: ?>
              <img src="<?= $u ?>" alt="<?= h($p['topic']) ?>" loading="lazy">
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
        <?php if (count($p['media']) > 1): ?><p class="small" style="margin:6px 0 0">Swipe for all <?= count($p['media']) ?> slides</p><?php endif; ?>
      <?php else: ?>
        <div class="rv-nomedia">Graphic or video coming soon</div>
      <?php endif; ?>
    </div>
    <div>
      <p class="rv-label">Caption</p>
      <div class="rv-cap">
        <button class="rv-copy" type="button" data-copy>Copy</button>
        <p data-caption><?= h($p['caption']) ?></p>
        <?php if (trim((string) $p['hashtags']) !== ''): ?><p class="tags" data-tags><?= h($p['hashtags']) ?></p><?php endif; ?>
      </div>
      <?php if (trim((string) $p['notes']) !== ''): ?>
        <details class="rv-notes"><summary>Production notes</summary><div><?= h($p['notes']) ?></div></details>
      <?php endif; ?>
      <div class="rv-act">
        <div class="btns" role="group" aria-label="Your decision">
          <button type="button" class="ok" data-decision="approved" aria-pressed="<?= $p['review_status'] === 'approved' ? 'true' : 'false' ?>"<?= $public ? '' : ' disabled' ?>>Approve</button>
          <button type="button" class="ch" data-decision="changes" aria-pressed="<?= $p['review_status'] === 'changes' ? 'true' : 'false' ?>"<?= $public ? '' : ' disabled' ?>>Request changes</button>
        </div>
        <label class="rv-label" for="c-<?= (int) $p['id'] ?>" style="margin:0">Comments (optional)</label>
        <textarea id="c-<?= (int) $p['id'] ?>" data-comment maxlength="2000" placeholder="E.g. swap the photo, or change the second line"<?= $public ? '' : ' disabled' ?>><?= h($p['client_comment'] ?? '') ?></textarea>
        <span class="saved" data-saved aria-live="polite"><?= $p['reviewed_at'] ? 'Saved ' . h(fmt_dt($p['reviewed_at'])) : '' ?></span>
      </div>
    </div>
  </article>
<?php endforeach; ?>
<?php if (!$posts): ?><p class="lead" style="padding:40px 0">No posts in this plan yet.</p><?php endif; ?>
</div>

<section class="rv-final"><div class="wrap"><div class="box">
  <h2 class="disp">All done?</h2>
  <p style="margin:0;font-weight:600">Anything else to add, like answers to the questions at the top? Then send your feedback and Chris will get a summary.</p>
  <label for="rv-general" class="sr-only" style="position:absolute;left:-9999px">General comments</label>
  <textarea id="rv-general" maxlength="4000" placeholder="General comments"<?= $public ? '' : ' disabled' ?>><?= h($plan['feedback'] ?? '') ?></textarea>
  <button class="btn k" type="button" id="rv-send"<?= $public ? '' : ' disabled' ?>>Send feedback to Chris</button>
  <p class="done" id="rv-done" aria-live="polite"><?= $plan['feedback_at'] ? 'Last sent ' . h(fmt_dt($plan['feedback_at'])) : '' ?></p>
</div></div></section>
</main>
<script src="/assets/js/review.js?v=<?= h($js_v) ?>"></script>
</body>
</html>
<?php
}
