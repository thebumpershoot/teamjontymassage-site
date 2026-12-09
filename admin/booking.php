<?php
require __DIR__ . '/_init.php';
$admin = require_admin();

$is_new = isset($_GET['new']);
$b = $is_new ? null : find_booking((int) ($_GET['id'] ?? 0));
if (!$is_new && !$b) { http_response_code(404); admin_header('Not found', 'bookings', $admin); echo '<h1>Booking not found</h1><p><a href="/admin/bookings.php">Back to bookings</a></p>'; admin_footer(); exit; }

$statuses = booking_statuses();
$all_t = treatments(true);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (($_POST['action'] ?? '') === 'delete' && $b) {
        db()->prepare('DELETE FROM booking_events WHERE booking_id = ?')->execute([$b['id']]);
        db()->prepare('DELETE FROM bookings WHERE id = ?')->execute([$b['id']]);
        flash('Booking ' . $b['ref'] . ' and its details have been permanently deleted.');
        redirect('/admin/bookings.php');
    }

    $in = [
        'status' => isset($statuses[$_POST['status'] ?? '']) ? $_POST['status'] : 'requested',
        'client_name' => str_clean($_POST['client_name'] ?? '', 100),
        'client_email' => str_clean($_POST['client_email'] ?? '', 150),
        'client_phone' => str_clean($_POST['client_phone'] ?? '', 30),
        'first_visit' => !empty($_POST['first_visit']) ? 1 : 0,
        'treatment_slug' => str_clean($_POST['treatment'] ?? '', 60),
        'price' => str_clean($_POST['price'] ?? '', 10),
        'duration_min' => max(5, min(240, (int) ($_POST['duration_min'] ?? 60))),
        'date' => str_clean($_POST['date'] ?? '', 10),
        'time' => str_clean($_POST['time'] ?? '', 5),
        'notes' => str_clean($_POST['notes'] ?? '', 4000),
        'message' => str_clean($_POST['message'] ?? '', 2000),
        'email_client' => !empty($_POST['email_client']),
    ];

    if ($in['client_name'] === '') $errors[] = 'Add the client\'s name.';
    if ($in['client_email'] !== '' && !filter_var($in['client_email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'The email address doesn\'t look right.';
    if (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', $in['price'])) $errors[] = 'Enter the price as a number, e.g. 55 or 27.50.';

    $start = null;
    if ($in['date'] !== '' || $in['time'] !== '') {
        $dt = DateTime::createFromFormat('!Y-m-d H:i', $in['date'] . ' ' . $in['time']);
        if (!$dt || $dt->format('Y-m-d H:i') !== $in['date'] . ' ' . $in['time']) $errors[] = 'Enter both a date and a time for the appointment.';
        else $start = $dt->format('Y-m-d H:i:00');
    }
    if ($in['status'] === 'confirmed' && !$start) $errors[] = 'A confirmed booking needs a date and time.';

    if ($in['treatment_slug'] === '__keep' && $b) {
        $treat = ['id' => $b['treatment_id'], 'name' => $b['treatment_name']];
    } elseif (isset($all_t[$in['treatment_slug']])) {
        $treat = $all_t[$in['treatment_slug']];
    } else {
        $errors[] = 'Choose a treatment.';
    }

    if (!$errors) {
        $price_pence = (int) round(((float) $in['price']) * 100);
        if ($is_new) {
            $b = create_booking([
                'source' => 'manual', 'status' => $in['status'], 'treatment' => $treat,
                'client_name' => $in['client_name'], 'client_email' => $in['client_email'], 'client_phone' => $in['client_phone'],
                'first_visit' => $in['first_visit'], 'preferred_date' => $start ? substr($start, 0, 10) : null, 'preferred_time' => '',
                'start_at' => $start, 'message' => $in['message'], 'notes' => $in['notes'],
                'price_pence' => $price_pence, 'duration_min' => $in['duration_min'],
            ]);
            $old = ['status' => '', 'start_at' => null, 'treatment_name' => ''];
        } else {
            $old = $b;
            db()->prepare('UPDATE bookings SET status=?, treatment_id=?, treatment_name=?, price_pence=?, duration_min=?, client_name=?, client_email=?, client_phone=?, first_visit=?, start_at=?, notes_enc=?, message_enc=?, updated_at=? WHERE id=?')
                ->execute([$in['status'], $treat['id'] ?? null, $treat['name'], $price_pence, $in['duration_min'], $in['client_name'], $in['client_email'], $in['client_phone'], $in['first_visit'], $start, enc($in['notes']), $b['source'] === 'manual' ? enc($in['message']) : $b['message_enc'], now(), $b['id']]);
            if ($old['status'] !== $in['status']) booking_event((int) $b['id'], 'status', $statuses[$old['status']] . ' → ' . $statuses[$in['status']]);
            if ($old['start_at'] !== $start) booking_event((int) $b['id'], 'time', $start ? 'Appointment set for ' . fmt_dt($start) : 'Appointment time cleared');
            $b = find_booking((int) $b['id']);
        }

        // Emails to the client
        if ($in['email_client'] && filter_var($b['client_email'], FILTER_VALIDATE_EMAIL)) {
            $sent = null;
            if ($b['status'] === 'confirmed' && $old['status'] !== 'confirmed') {
                $sent = mail_confirmed($b); $what = 'Confirmation email';
            } elseif ($b['status'] === 'confirmed' && ($old['start_at'] !== $b['start_at'] || $old['treatment_name'] !== $b['treatment_name'])) {
                $sent = mail_confirmed($b, true); $what = 'Updated appointment email';
            } elseif ($b['status'] === 'cancelled' && $old['status'] !== 'cancelled') {
                $sent = mail_cancelled($b); $what = 'Cancellation email';
            }
            if ($sent !== null) {
                booking_event((int) $b['id'], 'email', $what . ($sent ? ' sent to client' : ' FAILED to send'));
                flash($what . ($sent ? ' sent to ' . $b['client_email'] . '.' : ' could not be sent. Check the email settings, or contact the client directly.'), $sent ? 'ok' : 'err');
            }
        }

        if ($b['status'] === 'confirmed' && $b['start_at']) {
            foreach (booking_clashes($b['start_at'], (int) $b['duration_min'], (int) $b['id']) as $c) {
                flash('Heads up: this overlaps with ' . $c['client_name'] . ' at ' . date('g:ia', strtotime($c['start_at'])) . '.', 'warn');
            }
        }
        flash($is_new ? 'Booking added.' : 'Booking saved.');
        redirect('/admin/booking.php?id=' . (int) $b['id']);
    }
}

// Values for the form
$v = $b ?? ['status' => 'confirmed', 'client_name' => '', 'client_email' => '', 'client_phone' => '', 'first_visit' => 0, 'treatment_name' => '', 'treatment_id' => null,
    'price_pence' => reset($all_t)['price_pence'] ?? 0, 'duration_min' => reset($all_t)['duration_min'] ?? 60, 'start_at' => null, 'preferred_date' => null, 'notes' => '', 'message' => '', 'source' => 'manual'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errors) {
    $v = array_merge($v, ['status' => $in['status'], 'client_name' => $in['client_name'], 'client_email' => $in['client_email'], 'client_phone' => $in['client_phone'],
        'first_visit' => $in['first_visit'], 'notes' => $in['notes'], 'message' => $in['message'], 'duration_min' => $in['duration_min']]);
}
$cur_slug = '';
foreach ($all_t as $slug => $t) if ((int) ($t['id'] ?? 0) === (int) ($v['treatment_id'] ?? -1)) $cur_slug = $slug;
$date_val = $v['start_at'] ? substr($v['start_at'], 0, 10) : ($_POST['date'] ?? ($v['preferred_date'] ?? ''));
$time_val = $v['start_at'] ? substr($v['start_at'], 11, 5) : ($_POST['time'] ?? '');

$events = [];
if ($b) {
    $st = db()->prepare('SELECT * FROM booking_events WHERE booking_id = ? ORDER BY at DESC, id DESC');
    $st->execute([$b['id']]);
    $events = $st->fetchAll();
}

admin_header($is_new ? 'New booking' : $b['client_name'], 'bookings', $admin);
?>
<div class="toolbar">
  <div>
    <h1><?= $is_new ? 'New booking' : h($b['client_name']) ?></h1>
    <?php if ($b): ?><p class="sub" style="margin:0"><?= status_badge($b['status']) ?> &nbsp;<?= h($b['ref']) ?> · <?= $b['source'] === 'website' ? 'Requested on website' : 'Added by you' ?> <?= h(fmt_dt($b['created_at'])) ?></p><?php endif; ?>
  </div>
  <?php if ($b): ?>
  <div class="actions">
    <?php if ($b['client_phone']): ?>
      <a class="btn sm" href="<?= h(wa_link($b['client_phone'], 'Hi ' . explode(' ', $b['client_name'])[0] . ', it\'s Steve from Team Jonty Massage. ')) ?>" target="_blank" rel="noopener">WhatsApp</a>
      <a class="btn ghost sm" href="tel:<?= h(preg_replace('/[^0-9+]/', '', $b['client_phone'])) ?>">Call</a>
    <?php endif; ?>
    <?php if ($b['client_email']): ?><a class="btn ghost sm" href="mailto:<?= h($b['client_email']) ?>?subject=<?= rawurlencode('Your booking ' . $b['ref']) ?>">Email</a><?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<?php foreach ($errors as $e): ?><div class="flash err" role="alert"><?= h($e) ?></div><?php endforeach; ?>

<div class="grid g2" style="align-items:start">
<form method="post" class="card form">
  <?= csrf_field() ?>
  <h2>Appointment</h2>
  <div class="grid g2">
    <label for="f-status">Status<select id="f-status" name="status">
      <?php foreach ($statuses as $k => $label): ?><option value="<?= h($k) ?>"<?= $v['status'] === $k ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
    </select></label>
    <label for="f-treatment">Treatment<select id="f-treatment" name="treatment">
      <?php if ($b && $cur_slug === ''): ?><option value="__keep" selected><?= h($b['treatment_name']) ?></option><?php endif; ?>
      <?php foreach ($all_t as $slug => $t): ?>
        <option value="<?= h($slug) ?>" data-price="<?= h(number_format($t['price_pence'] / 100, 2, '.', '')) ?>" data-duration="<?= (int) $t['duration_min'] ?>"<?= $slug === $cur_slug ? ' selected' : '' ?>><?= h($t['name']) ?><?= (int) $t['active'] ? '' : ' (hidden)' ?></option>
      <?php endforeach; ?>
    </select></label>
  </div>
  <div class="grid g2">
    <label for="f-date">Date<input id="f-date" name="date" type="date" value="<?= h($date_val) ?>"></label>
    <label for="f-time">Time<input id="f-time" name="time" type="time" step="300" value="<?= h($time_val) ?>"></label>
  </div>
  <div class="grid g2">
    <label for="f-price">Price<span class="money"><input id="f-price" name="price" inputmode="decimal" value="<?= h($_POST['price'] ?? number_format(((int) $v['price_pence']) / 100, 2, '.', '')) ?>"></span></label>
    <label for="f-duration">Length (minutes)<input id="f-duration" name="duration_min" type="number" min="5" max="240" step="5" value="<?= (int) $v['duration_min'] ?>"></label>
  </div>
  <?php if ($b && $b['source'] === 'website'): ?>
    <p class="muted" style="margin:0;font-size:13px">Client asked for: <?= h($b['preferred_date'] ? fmt_date($b['preferred_date']) : 'any day') ?>, <?= h(strtolower($b['preferred_time'] ?: 'any time')) ?>.</p>
  <?php endif; ?>

  <h2 style="margin-top:8px">Client</h2>
  <label for="f-name">Name<input id="f-name" name="client_name" value="<?= h($v['client_name']) ?>" required maxlength="100"></label>
  <div class="grid g2">
    <label for="f-phone">Mobile<input id="f-phone" name="client_phone" type="tel" value="<?= h($v['client_phone']) ?>" maxlength="30"></label>
    <label for="f-email">Email<input id="f-email" name="client_email" type="email" value="<?= h($v['client_email']) ?>" maxlength="150"></label>
  </div>
  <label class="check"><input type="checkbox" name="first_visit" value="1"<?= $v['first_visit'] ? ' checked' : '' ?>> First visit</label>
  <?php if (!$b || $b['source'] === 'manual'): ?>
    <label for="f-message">What's bothering them <span class="hint">(optional)</span><textarea id="f-message" name="message" maxlength="2000"><?= h($v['message']) ?></textarea></label>
  <?php endif; ?>
  <label for="f-notes">Your private notes <span class="hint">Only you see these. Stored encrypted.</span><textarea id="f-notes" name="notes" maxlength="4000"><?= h($v['notes']) ?></textarea></label>

  <label class="check"><input type="checkbox" name="email_client" value="1" checked> Email the client when I confirm, change or cancel</label>
  <div class="actions">
    <button class="btn" type="submit"><?= $is_new ? 'Add booking' : 'Save changes' ?></button>
    <a class="btn ghost" href="<?= $b ? '/admin/bookings.php' : '/admin/' ?>">Back</a>
  </div>
</form>

<?php if ($b): ?>
<div class="grid">
  <?php if ($b['source'] === 'website'): ?>
  <section class="card">
    <h2>From the client</h2>
    <dl class="kv">
      <dt>Treatment</dt><dd><?= h($b['treatment_name']) ?></dd>
      <dt>Preferred</dt><dd><?= h($b['preferred_date'] ? fmt_date($b['preferred_date']) : 'Any day') ?>, <?= h(strtolower($b['preferred_time'] ?: 'any time')) ?></dd>
      <dt>First visit</dt><dd><?= $b['first_visit'] ? 'Yes' : 'No' ?></dd>
      <dt>Message</dt><dd><?= $b['message'] !== '' ? nl2br(h($b['message'])) : '<span class="muted">None</span>' ?></dd>
      <dt>Consent</dt><dd><?= $b['consent_at'] ? 'Given ' . h(fmt_dt($b['consent_at'])) : 'Not recorded' ?></dd>
    </dl>
  </section>
  <?php endif; ?>
  <section class="card">
    <h2>History</h2>
    <ul class="timeline">
      <?php foreach ($events as $e): ?><li><time><?= h(fmt_dt($e['at'])) ?></time><br><?= h($e['detail'] ?: $e['action']) ?></li><?php endforeach; ?>
    </ul>
  </section>
  <section class="card">
    <h2>Delete</h2>
    <p class="muted" style="margin-top:0">Permanently removes this booking and everything stored about it, e.g. if the client asks you to delete their data.</p>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete">
      <button class="btn danger" type="submit" data-confirm="Permanently delete this booking? This can't be undone.">Delete booking</button></form>
  </section>
</div>
<?php endif; ?>
</div>
<?php admin_footer();
