<?php
require __DIR__ . '/_init.php';
$admin = require_admin();

$names = weekday_names();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? '';

    if ($a === 'hours') {
        $rows = [];
        foreach ($names as $wd => $label) {
            if (empty($_POST['on'][$wd])) continue;
            foreach ([0, 1] as $k) {
                $s = (string) ($_POST['start'][$wd][$k] ?? '');
                $e = (string) ($_POST['end'][$wd][$k] ?? '');
                if ($s === '' && $e === '') continue;
                if (!valid_hhmm($s) || !valid_hhmm($e) || $e <= $s) { $errors[] = "$label: check the times (finish must be after start)."; continue; }
                $rows[] = [$wd, $s, $e];
            }
        }
        if (!$errors) {
            db()->exec('DELETE FROM availability_hours');
            $ins = db()->prepare('INSERT INTO availability_hours (weekday, start_time, end_time) VALUES (?,?,?)');
            foreach ($rows as $r) $ins->execute($r);
            flash('Working hours saved. The booking page now uses them.');
            redirect('/admin/availability.php#hours');
        }
    } elseif ($a === 'rules') {
        $allowed = ['slot_step' => [30, 45, 60, 75, 90, 105, 120], 'buffer' => [0, 5, 10, 15, 30], 'min_notice' => [0, 2, 4, 12, 24, 48], 'horizon' => [14, 28, 42, 56, 84, 182], 'auto_confirm' => [0, 1]];
        foreach ($allowed as $k => $vals) {
            $v = (int) ($_POST[$k] ?? -1);
            if (in_array($v, $vals, true)) set_setting($k, $v);
        }
        flash('Booking rules saved.');
        redirect('/admin/availability.php#rules');
    } elseif ($a === 'addoff') {
        $from = (string) ($_POST['from'] ?? '');
        $to = (string) ($_POST['to'] ?? '') ?: $from;
        $allday = !empty($_POST['allday']);
        $ts = (string) ($_POST['tstart'] ?? '');
        $te = (string) ($_POST['tend'] ?? '');
        $reason = str_clean($_POST['reason'] ?? '', 200);
        $df = DateTime::createFromFormat('!Y-m-d', $from);
        $dt = DateTime::createFromFormat('!Y-m-d', $to);
        if (!$df || !$dt || $df->format('Y-m-d') !== $from || $dt->format('Y-m-d') !== $to || $to < $from) $errors[] = 'Choose the date (and an end date on or after it).';
        elseif (!$allday && (!valid_hhmm($ts) || !valid_hhmm($te) || $te <= $ts)) $errors[] = 'Enter a start and finish time, or tick "All day".';
        elseif (!$allday && $to !== $from) $errors[] = 'Part-day time off is for a single date. Tick "All day" for a date range.';
        if (!$errors) {
            $start = $allday ? "$from 00:00:00" : "$from $ts:00";
            $end = $allday ? date('Y-m-d', strtotime("$to +1 day")) . ' 00:00:00' : "$from $te:00";
            db()->prepare('INSERT INTO time_off (start_at, end_at, reason, source, created_at) VALUES (?,?,?,?,?)')->execute([$start, $end, $reason, 'manual', now()]);
            flash('Time off added. Those times can no longer be booked online.');
            $st = db()->prepare("SELECT client_name, start_at FROM bookings WHERE status IN ('requested','pending','confirmed') AND start_at < ? AND start_at >= ? ORDER BY start_at");
            $st->execute([$end, date('Y-m-d H:i:s', strtotime($start) - 4 * 3600)]);
            foreach ($st->fetchAll() as $b) {
                if (strtotime($b['start_at']) < strtotime($end)) flash('You already have ' . $b['client_name'] . ' booked ' . fmt_dt($b['start_at']) . '. Time off doesn\'t cancel bookings, so rearrange it with them if needed.', 'warn');
            }
            redirect('/admin/availability.php#off');
        }
    } elseif ($a === 'deloff') {
        db()->prepare('DELETE FROM time_off WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        flash('Time off removed. Those times are bookable again.');
        redirect('/admin/availability.php#off');
    } elseif ($a === 'bank') {
        [$added, $source, $total] = block_bank_holidays();
        flash($added ? "$added bank holiday" . ($added === 1 ? '' : 's') . " blocked (from $source)." : "All $total upcoming bank holidays were already blocked.");
        redirect('/admin/availability.php#off');
    } elseif ($a === 'addday') {
        $day = (string) ($_POST['day'] ?? '');
        $s = (string) ($_POST['dstart'] ?? '');
        $e = (string) ($_POST['dend'] ?? '');
        $d = DateTime::createFromFormat('!Y-m-d', $day);
        if (!$d || $d->format('Y-m-d') !== $day || !valid_hhmm($s) || !valid_hhmm($e) || $e <= $s) $errors[] = 'Choose a date and a start and finish time.';
        else {
            db()->prepare('INSERT INTO availability_days (day, start_time, end_time, note) VALUES (?,?,?,?)')->execute([$day, $s, $e, str_clean($_POST['note'] ?? '', 200)]);
            flash('Hours added for ' . fmt_date($day) . '. On that date these replace your usual hours.');
            redirect('/admin/availability.php#days');
        }
    } elseif ($a === 'delday') {
        db()->prepare('DELETE FROM availability_days WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        flash('Removed.');
        redirect('/admin/availability.php#days');
    }
}

$hours = weekly_hours();
$st = db()->prepare('SELECT * FROM time_off WHERE end_at > ? ORDER BY start_at');
$st->execute([now()]);
$offs = $st->fetchAll();
$st = db()->prepare('SELECT * FROM availability_days WHERE day >= ? ORDER BY day, start_time');
$st->execute([date('Y-m-d')]);
$days = $st->fetchAll();
$blocked_bh = array_flip(array_map(fn($o) => substr($o['start_at'], 0, 10), array_filter($offs, fn($o) => $o['source'] === 'bank_holiday')));

// What clients see for a standard 60-minute treatment on each weekday
$preview = [];
$step = (int) setting('slot_step');
foreach ($names as $wd => $label) {
    $times = [];
    foreach ($hours[$wd] as [$s, $e]) {
        for ($t = strtotime("2000-01-01 $s"); $t + 3600 <= strtotime("2000-01-01 $e"); $t += 60 * $step) $times[] = date('H:i', $t);
    }
    $preview[$wd] = $times;
}

$opt = function (string $name, array $values, callable $label) {
    $cur = (int) setting($name);
    $o = '';
    foreach ($values as $v) $o .= '<option value="' . $v . '"' . ($v === $cur ? ' selected' : '') . '>' . h($label($v)) . '</option>';
    return $o;
};

admin_header('Availability', 'availability', $admin);
?>
<h1>Availability</h1>
<p class="sub">Set when clients can book online. Booked appointments, time off and bank holidays are taken out automatically, so there's no need to book yourself in to block time.</p>
<?php foreach ($errors as $e): ?><div class="flash err" role="alert"><?= h($e) ?></div><?php endforeach; ?>

<div class="grid g2" style="align-items:start">
  <form method="post" class="card form" id="hours">
    <?= csrf_field() ?><input type="hidden" name="action" value="hours">
    <h2>Usual working hours</h2>
    <p class="muted" style="margin:0;font-size:13px">Appointments start at the beginning of each block and then every <?= (int) $step ?> minutes, as long as the treatment finishes by the end time. Add a second block for a split day.</p>
    <?php foreach ($names as $wd => $label): $h = $hours[$wd]; $on = (bool) $h; ?>
      <div style="display:grid;grid-template-columns:130px minmax(0,1fr);gap:8px 12px;align-items:center;padding:10px 0;border-top:1px solid var(--line)">
        <label class="check"><input type="checkbox" name="on[<?= $wd ?>]" value="1"<?= $on ? ' checked' : '' ?>> <?= h($label) ?></label>
        <div style="display:grid;gap:6px">
          <?php foreach ([0, 1] as $k): ?>
            <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
              <input type="time" step="300" name="start[<?= $wd ?>][<?= $k ?>]" value="<?= h($h[$k][0] ?? '') ?>" aria-label="<?= h($label) ?> start <?= $k + 1 ?>" style="width:auto">
              <span class="muted">to</span>
              <input type="time" step="300" name="end[<?= $wd ?>][<?= $k ?>]" value="<?= h($h[$k][1] ?? '') ?>" aria-label="<?= h($label) ?> finish <?= $k + 1 ?>" style="width:auto">
              <?php if ($k === 1): ?><span class="muted" style="font-size:12px">optional 2nd block</span><?php endif; ?>
            </div>
          <?php endforeach; ?>
          <?php if ($preview[$wd]): ?><small class="muted">60-min slots: <?= h(implode(', ', $preview[$wd])) ?></small><?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <div class="actions"><button class="btn" type="submit">Save hours</button></div>
  </form>

  <div class="grid">
    <form method="post" class="card form" id="rules">
      <?= csrf_field() ?><input type="hidden" name="action" value="rules">
      <h2>Booking rules</h2>
      <div class="grid g2">
        <label>Appointments every<select name="slot_step"><?= $opt('slot_step', [30, 45, 60, 75, 90, 105, 120], fn($v) => $v . ' minutes') ?></select></label>
        <label>Gap after each appointment<select name="buffer"><?= $opt('buffer', [0, 5, 10, 15, 30], fn($v) => $v ? $v . ' minutes' : 'None') ?></select></label>
        <label>Minimum notice<select name="min_notice"><?= $opt('min_notice', [0, 2, 4, 12, 24, 48], fn($v) => $v ? $v . ' hours' : 'None') ?></select></label>
        <label>Bookable up to<select name="horizon"><?= $opt('horizon', [14, 28, 42, 56, 84, 182], fn($v) => ($v / 7) . ' weeks ahead') ?></select></label>
      </div>
      <label>Online bookings<select name="auto_confirm"><?= $opt('auto_confirm', [1, 0], fn($v) => $v ? 'Confirm straight away (like Bookly)' : 'Wait for me to confirm each one') ?></select></label>
      <div class="actions"><button class="btn ghost" type="submit">Save rules</button></div>
    </form>

    <section class="card" id="off">
      <h2>Time off</h2>
      <form method="post" class="form">
        <?= csrf_field() ?><input type="hidden" name="action" value="addoff">
        <div class="grid g2">
          <label>From<input type="date" name="from" min="<?= date('Y-m-d') ?>" required></label>
          <label>Until <span class="hint">Optional, for several days</span><input type="date" name="to" min="<?= date('Y-m-d') ?>"></label>
        </div>
        <label class="check"><input type="checkbox" name="allday" value="1" checked> All day</label>
        <div class="grid g2">
          <label>Or from (time)<input type="time" step="300" name="tstart"></label>
          <label>To (time)<input type="time" step="300" name="tend"></label>
        </div>
        <label>Reason <span class="hint">Shown to clients on the booking page, e.g. "Winter break"</span><input name="reason" maxlength="200" placeholder="Winter break"></label>
        <div class="actions"><button class="btn" type="submit">Add time off</button></div>
      </form>
      <form method="post" style="margin-top:14px"><?= csrf_field() ?><input type="hidden" name="action" value="bank">
        <button class="btn ghost" type="submit">Block bank holidays (England &amp; Wales, next 12 months)</button></form>
      <h3 style="font-size:14px;margin:18px 0 8px">Coming up</h3>
      <?php if (!$offs): ?><p class="empty">No time off booked.</p><?php else: ?>
      <ul class="list">
        <?php foreach ($offs as $o):
            $allday = substr($o['start_at'], 11) === '00:00:00' && substr($o['end_at'], 11) === '00:00:00';
            $last = date('Y-m-d', strtotime($o['end_at']) - 1);
            $when = $allday ? (substr($o['start_at'], 0, 10) === $last ? fmt_date($o['start_at']) : fmt_date($o['start_at']) . ' – ' . fmt_date($last)) : fmt_date($o['start_at']) . ', ' . date('G:i', strtotime($o['start_at'])) . '–' . date('G:i', strtotime($o['end_at'])); ?>
          <li style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 12px;border:1px solid var(--line);border-radius:6px;background:#fff">
            <span><span class="who"><?= h($when) ?></span><small><?= h($o['reason'] ?: 'Time off') ?><?= $o['source'] === 'bank_holiday' ? ' · bank holiday' : '' ?></small></span>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="deloff"><input type="hidden" name="id" value="<?= (int) $o['id'] ?>"><button class="btn ghost sm" aria-label="Remove time off">Remove</button></form>
          </li>
        <?php endforeach; ?>
      </ul><?php endif; ?>
    </section>

    <section class="card" id="days">
      <h2>Extra or different hours on a date</h2>
      <p class="muted" style="margin-top:0;font-size:13px">E.g. working a Saturday before a marathon. On that date these hours replace your usual ones.</p>
      <form method="post" class="form">
        <?= csrf_field() ?><input type="hidden" name="action" value="addday">
        <div class="grid g3">
          <label>Date<input type="date" name="day" min="<?= date('Y-m-d') ?>" required></label>
          <label>From<input type="time" step="300" name="dstart" required></label>
          <label>To<input type="time" step="300" name="dend" required></label>
        </div>
        <label>Note <span class="hint">Just for you</span><input name="note" maxlength="200" placeholder="Pre-marathon Saturday"></label>
        <div class="actions"><button class="btn ghost" type="submit">Add hours</button></div>
      </form>
      <?php if ($days): ?><ul class="list" style="margin-top:12px">
        <?php foreach ($days as $d): ?>
          <li style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 12px;border:1px solid var(--line);border-radius:6px;background:#fff">
            <span><span class="who"><?= h(fmt_date($d['day'])) ?>, <?= h($d['start_time']) ?>–<?= h($d['end_time']) ?></span><?= $d['note'] ? '<small>' . h($d['note']) . '</small>' : '' ?></span>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delday"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><button class="btn ghost sm">Remove</button></form>
          </li>
        <?php endforeach; ?>
      </ul><?php endif; ?>
    </section>
  </div>
</div>
<?php admin_footer();
