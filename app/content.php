<?php
defined('TJM') || exit;

/* ================= Content review: plans, posts, media ================= */

function review_statuses(): array
{
    return ['pending' => 'Waiting for review', 'approved' => 'Approved', 'changes' => 'Changes requested'];
}

function new_plan_slug(string $title): string
{
    $base = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-');
    $base = substr($base ?: 'content', 0, 50);
    $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
    do {
        $suffix = '';
        for ($i = 0; $i < 8; $i++) $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        $slug = $base . '-' . $suffix;
        $st = db()->prepare('SELECT COUNT(*) FROM content_plans WHERE slug = ?');
        $st->execute([$slug]);
    } while ((int) $st->fetchColumn() > 0);
    return $slug;
}

function create_plan(string $title, string $intro = ''): int
{
    db()->prepare('INSERT INTO content_plans (slug, title, intro, status, created_at, updated_at) VALUES (?,?,?,?,?,?)')
        ->execute([new_plan_slug($title), $title, $intro, 'draft', now(), now()]);
    return (int) db()->lastInsertId();
}

function find_plan(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM content_plans WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function find_plan_by_slug(string $slug): ?array
{
    $st = db()->prepare('SELECT * FROM content_plans WHERE slug = ?');
    $st->execute([$slug]);
    return $st->fetch() ?: null;
}

function plan_posts(int $plan_id): array
{
    $st = db()->prepare('SELECT * FROM content_posts WHERE plan_id = ? ORDER BY sort_order, post_date, id');
    $st->execute([$plan_id]);
    $posts = $st->fetchAll();
    if (!$posts) return [];
    $ids = array_column($posts, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = db()->prepare("SELECT * FROM content_media WHERE post_id IN ($in) ORDER BY sort_order, id");
    $st->execute($ids);
    $media = [];
    foreach ($st->fetchAll() as $m) $media[$m['post_id']][] = $m;
    foreach ($posts as &$p) $p['media'] = $media[$p['id']] ?? [];
    return $posts;
}

function find_post(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM content_posts WHERE id = ?');
    $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) return null;
    $st = db()->prepare('SELECT * FROM content_media WHERE post_id = ? ORDER BY sort_order, id');
    $st->execute([$id]);
    $p['media'] = $st->fetchAll();
    return $p;
}

function save_post(array $d, ?int $id = null): int
{
    $f = [$d['phase'] ?? '', $d['post_date'] ?: null, $d['format'] ?? '', $d['topic'] ?? '', $d['purpose'] ?? '', $d['caption'] ?? '', $d['hashtags'] ?? '', $d['notes'] ?? ''];
    if ($id) {
        db()->prepare('UPDATE content_posts SET phase=?, post_date=?, format=?, topic=?, purpose=?, caption=?, hashtags=?, notes=?, updated_at=? WHERE id=?')
            ->execute([...$f, now(), $id]);
        return $id;
    }
    $st = db()->prepare('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM content_posts WHERE plan_id = ?');
    $st->execute([(int) $d['plan_id']]);
    $sort = isset($d['sort_order']) ? (int) $d['sort_order'] : (int) $st->fetchColumn();
    db()->prepare('INSERT INTO content_posts (plan_id, sort_order, phase, post_date, format, topic, purpose, caption, hashtags, notes, review_status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([(int) $d['plan_id'], $sort, ...$f, 'pending', now(), now()]);
    return (int) db()->lastInsertId();
}

function delete_post(int $id): void
{
    $p = find_post($id);
    if (!$p) return;
    foreach ($p['media'] as $m) delete_media((int) $m['id']);
    db()->prepare('DELETE FROM content_posts WHERE id = ?')->execute([$id]);
}

function delete_plan(int $id): void
{
    foreach (plan_posts($id) as $p) delete_post((int) $p['id']);
    db()->prepare('DELETE FROM content_plans WHERE id = ?')->execute([$id]);
}

function review_counts(array $posts): array
{
    $c = ['pending' => 0, 'approved' => 0, 'changes' => 0];
    foreach ($posts as $p) $c[$p['review_status']] = ($c[$p['review_status']] ?? 0) + 1;
    return $c;
}

function post_date_label(?string $ymd): string
{
    if (!$ymd) return '';
    $t = strtotime($ymd);
    return $t ? date('l jS F', $t) : '';
}

/* ================= Media uploads (stored privately) ================= */

const TJM_MEDIA_MAX_BYTES = 300 * 1024 * 1024;

function allowed_media_types(): array
{
    return [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif',
        'video/mp4' => 'mp4', 'video/quicktime' => 'mov', 'video/webm' => 'webm',
    ];
}

function media_dir(): string
{
    $d = storage_dir() . '/media';
    if (!is_dir($d)) @mkdir($d, 0750, true);
    return $d;
}

/** Stores one uploaded file ($_FILES entry). Returns an error message or ''. */
function store_media_upload(int $post_id, array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return match ($file['error'] ?? 0) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => ($file['name'] ?? 'File') . ' is too large for the server.',
            UPLOAD_ERR_NO_FILE => '',
            default => ($file['name'] ?? 'File') . ' did not upload. Try again.',
        };
    }
    if (!is_uploaded_file($file['tmp_name'])) return 'Upload refused.';
    if ($file['size'] > TJM_MEDIA_MAX_BYTES) return $file['name'] . ' is over 300 MB. Compress it first.';
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
    $types = allowed_media_types();
    if (!isset($types[$mime])) return $file['name'] . ' isn\'t a supported image or video (JPG, PNG, WebP, GIF, MP4, MOV, WebM).';
    $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], media_dir() . '/' . $name)) return 'Could not save ' . $file['name'] . '. Check the storage folder is writable.';
    @chmod(media_dir() . '/' . $name, 0640);
    $st = db()->prepare('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM content_media WHERE post_id = ?');
    $st->execute([$post_id]);
    db()->prepare('INSERT INTO content_media (post_id, file, mime, original_name, bytes, sort_order, created_at) VALUES (?,?,?,?,?,?,?)')
        ->execute([$post_id, $name, $mime, mb_substr(basename((string) $file['name']), 0, 200), (int) $file['size'], (int) $st->fetchColumn(), now()]);
    return '';
}

function find_media(int $id): ?array
{
    $st = db()->prepare('SELECT m.*, p.plan_id FROM content_media m JOIN content_posts p ON p.id = m.post_id WHERE m.id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function delete_media(int $id): void
{
    $m = find_media($id);
    if (!$m) return;
    $path = media_dir() . '/' . basename($m['file']);
    if (is_file($path)) @unlink($path);
    db()->prepare('DELETE FROM content_media WHERE id = ?')->execute([$id]);
}

/** Streams a media file with HTTP Range support (needed for video in Safari/iOS). */
function stream_media(array $m): never
{
    $path = media_dir() . '/' . basename($m['file']);
    if (!is_file($path)) { http_response_code(404); exit('Not found'); }
    $size = filesize($path);
    $start = 0;
    $end = $size - 1;
    header('Content-Type: ' . $m['mime']);
    header('Accept-Ranges: bytes');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=3600');
    header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $m['original_name'] ?: $m['file']) . '"');
    if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $r)) {
        if ($r[1] === '' && $r[2] !== '') { $start = max(0, $size - (int) $r[2]); }
        else { $start = (int) $r[1]; if ($r[2] !== '') $end = min((int) $r[2], $size - 1); }
        if ($start > $end || $start >= $size) {
            http_response_code(416);
            header("Content-Range: bytes */$size");
            exit;
        }
        http_response_code(206);
        header("Content-Range: bytes $start-$end/$size");
    }
    header('Content-Length: ' . ($end - $start + 1));
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') exit;
    $fh = fopen($path, 'rb');
    fseek($fh, $start);
    $left = $end - $start + 1;
    while ($left > 0 && !feof($fh)) {
        $chunk = fread($fh, min(1024 * 256, $left));
        if ($chunk === false) break;
        echo $chunk;
        $left -= strlen($chunk);
        flush();
    }
    fclose($fh);
    exit;
}

/* ================= Importing a monthly brief (markdown) ================= */

/**
 * Parses a TJM content brief in the project's markdown format:
 *   # Title
 *   ## Before anything goes live — ...     (becomes the intro for Steve)
 *   ## PHASE 1 — ...                      (optional phase headings)
 *   ## Wed 9 Dec — Topic                  (one section per post)
 *   **Format:** ...  **Purpose:** ...  **Caption:** (block)  **Hashtags:** ...
 * Everything else in a post section (slides, edit notes, sources) goes into notes.
 */
function parse_brief(string $md): array
{
    $md = str_replace(["\r\n", "\r"], "\n", $md);
    $lines = explode("\n", $md);
    $title = '';
    $year = (int) date('Y');
    foreach ($lines as $l) {
        if (preg_match('/^#\s+(.+)$/', $l, $m)) { $title = trim(strip_tags($m[1])); break; }
    }
    if (preg_match('/\b(20\d{2})\b/', $title . "\n" . implode("\n", array_slice($lines, 0, 8)), $m)) $year = (int) $m[1];
    $title = trim(preg_replace('/^TJM\s*[—–-]\s*/u', '', $title)) ?: 'Content plan';

    $sections = [];
    $cur = null;
    foreach ($lines as $l) {
        if (preg_match('/^##\s+(.+)$/', $l, $m)) {
            if ($cur) $sections[] = $cur;
            $cur = ['heading' => trim($m[1]), 'lines' => []];
        } elseif ($cur) {
            $cur['lines'][] = $l;
        }
    }
    if ($cur) $sections[] = $cur;

    $intro = '';
    $phase = '';
    $posts = [];
    $days = '(?:Mon|Tue|Wed|Thu|Fri|Sat|Sun)[a-z]*\.?';
    foreach ($sections as $s) {
        $h = $s['heading'];
        if (preg_match('/^PHASE\b/i', $h)) { $phase = clean_md($h); continue; }
        if (preg_match('/^before anything goes live/i', $h) || preg_match('/to confirm/i', $h)) {
            $intro = trim(implode("\n", array_map('clean_md', $s['lines'])), "\n -");
            continue;
        }
        if (!preg_match('/^' . $days . '\s+(\d{1,2})(?:st|nd|rd|th)?\s+([A-Za-z]+)\.?\s*[—–-]+\s*(.+)$/u', $h, $m)
            && !preg_match('/^' . $days . '\s+([A-Za-z]+)\s+(\d{1,2})(?:st|nd|rd|th)?\s*[—–-]+\s*(.+)$/u', $h, $m2)) {
            continue; // schedule tables, stories, risks etc.
        }
        if (isset($m2) && $m2) { $m = [$m2[0], $m2[2], $m2[1], $m2[3]]; }
        unset($m2);
        $ts = strtotime($m[1] . ' ' . $m[2] . ' ' . $year);
        $topic = trim(preg_replace('/\s*✅.*$/u', '', clean_md($m[3])));
        $post = ['phase' => $phase, 'post_date' => $ts ? date('Y-m-d', $ts) : null, 'topic' => $topic,
                 'format' => '', 'purpose' => '', 'caption' => '', 'hashtags' => '', 'notes' => ''];
        $notes = [];
        $block = null;      // 'caption' or 'notes'
        $buf = [];
        $flush = function () use (&$block, &$buf, &$post, &$notes) {
            $text = trim(implode("\n", $buf), "\n");
            if ($block === 'caption') $post['caption'] = $text;
            elseif ($block !== null && $text !== '') $notes[] = $text;
            $block = null; $buf = [];
        };
        foreach ($s['lines'] as $l) {
            if (trim($l) === '---') continue;
            if (preg_match('/^\*\*([^*]+?):\*\*\s*(.*)$/u', trim($l), $f)) {
                $flush();
                $label = trim($f[1]);
                $val = clean_md($f[2]);
                $key = strtolower(preg_replace('/[^a-z ]/i', '', $label));
                if ($key === 'format') $post['format'] = $val;
                elseif ($key === 'purpose') $post['purpose'] = $val;
                elseif ($key === 'hashtags') $post['hashtags'] = $val;
                elseif ($key === 'caption') { $block = 'caption'; if ($val !== '') $buf[] = $val; }
                else { $block = 'notes'; $buf[] = $label . ':' . ($val !== '' ? ' ' . $val : ''); }
                continue;
            }
            if ($block === 'caption' || $block === 'notes') { $buf[] = clean_md($l); continue; }
            if ($block === 'free') {
                if (trim($l) === '') { $flush(); } else { $buf[] = clean_md($l); }
                continue;
            }
            if (trim($l) !== '') { $block = 'free'; $buf[] = clean_md($l); }
        }
        $flush();
        $post['notes'] = trim(implode("\n\n", $notes));
        $post['caption'] = trim(preg_replace("/\n{3,}/", "\n\n", $post['caption']));
        $posts[] = $post;
    }
    return ['title' => $title, 'intro' => $intro, 'posts' => $posts];
}

/** Strips markdown emphasis and blockquote markers, keeps the text. */
function clean_md(string $s): string
{
    $s = preg_replace('/^\s*>\s?/', '', $s);
    $s = preg_replace('/\*\*(.+?)\*\*/u', '$1', $s);
    $s = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/u', '$1', $s);
    $s = preg_replace('/`([^`]+)`/', '$1', $s);
    return rtrim($s);
}

function import_brief(array $parsed, ?int $into_plan = null): int
{
    $plan_id = $into_plan ?: create_plan($parsed['title'], $parsed['intro']);
    $st = db()->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM content_posts WHERE plan_id = ?');
    $st->execute([$plan_id]);
    $sort = (int) $st->fetchColumn();
    foreach ($parsed['posts'] as $p) {
        $sort += 10;
        save_post($p + ['plan_id' => $plan_id, 'sort_order' => $sort]);
    }
    return $plan_id;
}
