<?php
require __DIR__ . '/_init.php';
$admin = require_admin();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $rows = $_POST['t'] ?? [];
    $new = $_POST['new'] ?? [];
    $clean = function (array $r, string $label) use (&$errors): ?array {
        $name = str_clean($r['name'] ?? '', 120);
        $price = str_clean($r['price'] ?? '', 10);
        $dur = (int) ($r['duration_min'] ?? 0);
        $fv = trim((string) ($r['first_visit_min'] ?? ''));
        if ($name === '') { $errors[] = "$label: add a name."; return null; }
        if (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', $price)) { $errors[] = "$name: enter the price as a number, e.g. 55 or 27.50 (0 for free)."; return null; }
        if ($dur < 5 || $dur > 240) { $errors[] = "$name: length must be between 5 and 240 minutes."; return null; }
        if ($fv !== '' && ((int) $fv < 5 || (int) $fv > 240)) { $errors[] = "$name: first visit length must be between 5 and 240 minutes."; return null; }
        return [
            'name' => $name,
            'price_pence' => (int) round((float) $price * 100),
            'duration_min' => $dur,
            'first_visit_min' => $fv === '' ? null : (int) $fv,
            'summary' => str_clean($r['summary'] ?? '', 500),
            'active' => !empty($r['active']) ? 1 : 0,
            'bookable' => !empty($r['bookable']) ? 1 : 0,
            'sort_order' => (int) ($r['sort_order'] ?? 0),
        ];
    };

    $updates = [];
    foreach ($rows as $id => $r) {
        $c = $clean($r, 'Row ' . (int) $id);
        if ($c) $updates[(int) $id] = $c;
    }
    $insert = null;
    if (trim((string) ($new['name'] ?? '')) !== '') {
        $insert = $clean($new, 'New treatment');
    }

    if (!$errors) {
        $before = [];
        foreach (db()->query('SELECT id, name, price_pence FROM treatments') as $r) $before[(int) $r['id']] = $r;
        $up = db()->prepare('UPDATE treatments SET name=?, price_pence=?, duration_min=?, first_visit_min=?, summary=?, active=?, bookable=?, sort_order=?, updated_at=? WHERE id=?');
        $changed = [];
        foreach ($updates as $id => $c) {
            $up->execute([$c['name'], $c['price_pence'], $c['duration_min'], $c['first_visit_min'], $c['summary'], $c['active'], $c['bookable'], $c['sort_order'], now(), $id]);
            if (isset($before[$id]) && (int) $before[$id]['price_pence'] !== $c['price_pence']) {
                $changed[] = $c['name'] . ' ' . money((int) $before[$id]['price_pence']) . ' → ' . money($c['price_pence']);
            }
        }
        if ($insert) {
            $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($insert['name'])), '-') ?: 'treatment';
            $base = $slug; $n = 2;
            $chk = db()->prepare('SELECT COUNT(*) FROM treatments WHERE slug = ?');
            while (true) { $chk->execute([$slug]); if ((int) $chk->fetchColumn() === 0) break; $slug = $base . '-' . $n++; }
            db()->prepare('INSERT INTO treatments (slug, name, duration_min, first_visit_min, price_pence, summary, active, bookable, sort_order, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$slug, $insert['name'], $insert['duration_min'], $insert['first_visit_min'], $insert['price_pence'], $insert['summary'], $insert['active'], $insert['bookable'], $insert['sort_order'], now()]);
        }
        flash($changed ? 'Prices updated: ' . implode('; ', $changed) . '. The website now shows the new prices.' : 'Treatments saved.');
        if ($insert) flash('New treatment added to the booking form. To give it its own page on the website, ask Chris.', 'warn');
        redirect('/admin/treatments.php');
    }
}

$all = treatments(true);
admin_header('Prices', 'treatments', $admin);
?>
<h1>Treatments &amp; prices</h1>
<p class="sub">Changes show on the website straight away: treatment pages, the homepage price list and the booking form. Bookings already made keep the price they were booked at.</p>
<?php foreach ($errors as $e): ?><div class="flash err" role="alert"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" class="card">
  <?= csrf_field() ?>
  <?php foreach ($all as $slug => $t): $id = (int) $t['id']; $p = "t[$id]"; ?>
    <div class="price-row">
      <label>Name<input name="<?= $p ?>[name]" value="<?= h($t['name']) ?>" maxlength="120" required></label>
      <label>Price<span class="money"><input name="<?= $p ?>[price]" inputmode="decimal" value="<?= h(number_format($t['price_pence'] / 100, 2, '.', '')) ?>" required></span></label>
      <label>Minutes<input name="<?= $p ?>[duration_min]" type="number" min="5" max="240" step="5" value="<?= (int) $t['duration_min'] ?>" required></label>
      <label>First visit <span class="hint">mins</span><input name="<?= $p ?>[first_visit_min]" type="number" min="5" max="240" step="5" value="<?= h($t['first_visit_min'] ?? '') ?>" placeholder="Same"></label>
      <label>Order<input name="<?= $p ?>[sort_order]" type="number" value="<?= (int) $t['sort_order'] ?>"></label>
      <div style="display:grid;gap:6px">
        <label class="check"><input type="checkbox" name="<?= $p ?>[active]" value="1"<?= (int) $t['active'] ? ' checked' : '' ?>> Show on site</label>
        <label class="check"><input type="checkbox" name="<?= $p ?>[bookable]" value="1"<?= (int) $t['bookable'] ? ' checked' : '' ?>> Bookable</label>
      </div>
      <label class="wide">Short description <span class="hint">Used on the treatments page and homepage</span><input name="<?= $p ?>[summary]" value="<?= h($t['summary']) ?>" maxlength="500"></label>
    </div>
  <?php endforeach; ?>

  <h2 style="margin-top:22px">Add a treatment</h2>
  <div class="price-row" style="border-bottom:0">
    <label>Name<input name="new[name]" maxlength="120" placeholder="E.g. Sports massage (90 min)"></label>
    <label>Price<span class="money"><input name="new[price]" inputmode="decimal" placeholder="0.00"></span></label>
    <label>Minutes<input name="new[duration_min]" type="number" min="5" max="240" step="5" value="60"></label>
    <label>First visit <span class="hint">mins</span><input name="new[first_visit_min]" type="number" min="5" max="240" step="5" placeholder="Same"></label>
    <label>Order<input name="new[sort_order]" type="number" value="60"></label>
    <div style="display:grid;gap:6px">
      <label class="check"><input type="checkbox" name="new[active]" value="1" checked> Show on site</label>
      <label class="check"><input type="checkbox" name="new[bookable]" value="1" checked> Bookable</label>
    </div>
    <label class="wide">Short description<input name="new[summary]" maxlength="500"></label>
  </div>
  <div class="actions" style="margin-top:12px"><button class="btn" type="submit">Save all</button></div>
</form>
<p class="muted" style="font-size:13px">Unticking "Show on site" hides a treatment from the booking form and price lists. Its own page stays live until Chris removes it.</p>
<?php admin_footer();
