<?php
defined('TJM') || exit;

/* ================= Settings (stored in the meta table) ================= */

function availability_defaults(): array
{
    return [
        'slot_step' => 90,          // minutes between appointment start times
        'buffer' => 0,              // minutes kept free after each appointment
        'min_notice' => 12,         // hours: earliest a client can book ahead
        'horizon' => 56,            // days: how far ahead clients can book
        'auto_confirm' => 1,        // 1: online bookings are confirmed straight away
    ];
}

function setting(string $key)
{
    static $cache = null;
    if ($cache === null) {
        $cache = availability_defaults();
        try {
            foreach (db()->query("SELECT k, v FROM meta WHERE k LIKE 'av_%'") as $r) $cache[substr($r['k'], 3)] = $r['v'];
        } catch (Throwable $e) { /* defaults */ }
    }
    return isset($cache[$key]) ? (int) $cache[$key] : null;
}

function set_setting(string $key, int $value): void
{
    db()->prepare('DELETE FROM meta WHERE k = ?')->execute(['av_' . $key]);
    db()->prepare('INSERT INTO meta (k, v) VALUES (?, ?)')->execute(['av_' . $key, (string) $value]);
}

/** First run: Steve's current pattern (Mon–Thu, 12:00 / 13:30 / 15:00). Only if nothing is set yet. */
function seed_availability(): void
{
    $has = (int) db()->query('SELECT COUNT(*) FROM availability_hours')->fetchColumn();
    $seeded = db()->query("SELECT COUNT(*) FROM meta WHERE k = 'av_seeded'")->fetchColumn();
    if ($has || $seeded) return;
    $ins = db()->prepare('INSERT INTO availability_hours (weekday, start_time, end_time) VALUES (?,?,?)');
    foreach ([1, 2, 3, 4] as $wd) $ins->execute([$wd, '12:00', '16:30']);
    db()->prepare('INSERT INTO meta (k, v) VALUES (?, ?)')->execute(['av_seeded', '1']);
}

/* ================= Working hours ================= */

function weekday_names(): array
{
    return [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
}

/** [weekday => [[start, end], ...]] */
function weekly_hours(): array
{
    $out = array_fill_keys(array_keys(weekday_names()), []);
    try {
        foreach (db()->query('SELECT weekday, start_time, end_time FROM availability_hours ORDER BY weekday, start_time') as $r) {
            $out[(int) $r['weekday']][] = [$r['start_time'], $r['end_time']];
        }
    } catch (Throwable $e) { /* none */ }
    return $out;
}

/** Extra or changed working hours on specific dates: [date => [[start, end, note], ...]] */
function special_days(string $from, string $to): array
{
    $st = db()->prepare('SELECT day, start_time, end_time, note FROM availability_days WHERE day >= ? AND day <= ? ORDER BY day, start_time');
    $st->execute([$from, $to]);
    $out = [];
    foreach ($st->fetchAll() as $r) $out[$r['day']][] = [$r['start_time'], $r['end_time'], $r['note']];
    return $out;
}

function time_off_between(string $from_dt, string $to_dt): array
{
    $st = db()->prepare('SELECT * FROM time_off WHERE start_at < ? AND end_at > ? ORDER BY start_at');
    $st->execute([$to_dt, $from_dt]);
    return $st->fetchAll();
}

function busy_bookings_between(string $from_dt, string $to_dt, int $exclude_id = 0): array
{
    $st = db()->prepare("SELECT id, start_at, duration_min FROM bookings WHERE status IN ('requested','pending','confirmed') AND start_at IS NOT NULL AND start_at >= ? AND start_at < ? AND id <> ?");
    $st->execute([date('Y-m-d H:i:s', strtotime($from_dt) - 86400), $to_dt, $exclude_id]);
    return $st->fetchAll();
}

/* ================= Slots ================= */

/**
 * Builds the slot grid for $days days from $from, for a treatment lasting $duration minutes.
 * Returns [['date'=>..., 'off'=>reason|null, 'slots'=>[['time'=>'12:00','ok'=>bool], ...]], ...]
 */
function slot_grid(string $from, int $days, int $duration, int $exclude_booking = 0): array
{
    $step = max(5, (int) setting('slot_step'));
    $buffer = max(0, (int) setting('buffer'));
    $earliest = time() + 3600 * max(0, (int) setting('min_notice'));
    $last_day = date('Y-m-d', strtotime('today +' . max(1, (int) setting('horizon')) . ' days'));
    $to = date('Y-m-d', strtotime($from . ' +' . ($days - 1) . ' days'));

    $weekly = weekly_hours();
    $special = special_days($from, $to);
    $off = time_off_between($from . ' 00:00:00', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00');
    $busy = [];
    foreach (busy_bookings_between($from . ' 00:00:00', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00', $exclude_booking) as $b) {
        $s = strtotime($b['start_at']);
        $busy[] = [$s, $s + 60 * ((int) $b['duration_min'] + $buffer)];
    }
    $offs = array_map(fn($o) => [strtotime($o['start_at']), strtotime($o['end_at']), $o['reason']], $off);

    $grid = [];
    for ($i = 0; $i < $days; $i++) {
        $date = date('Y-m-d', strtotime($from . " +$i days"));
        $wd = (int) date('N', strtotime($date));
        $windows = isset($special[$date]) ? array_map(fn($w) => [$w[0], $w[1]], $special[$date]) : $weekly[$wd];
        $day = ['date' => $date, 'off' => null, 'slots' => []];
        $day_start = strtotime($date . ' 00:00:00');
        $day_end = $day_start + 86400;
        if (!$windows) {
            $day['off'] = 'Not available';          // not a working day anyway
        } else {
            foreach ($offs as [$os, $oe, $reason]) {
                if ($os <= $day_start && $oe >= $day_end) { $day['off'] = $reason !== '' ? $reason : 'Not available'; break; }
            }
            if ($date > $last_day) $day['off'] = $day['off'] ?? 'Not open for booking yet';
        }
        if (!$day['off']) {
            foreach ($windows as [$ws, $we]) {
                $t = strtotime("$date $ws");
                $end = strtotime("$date $we");
                for (; $t + 60 * $duration <= $end; $t += 60 * $step) {
                    $s_end = $t + 60 * ($duration + $buffer);
                    $ok = $t >= $earliest;
                    if ($ok) foreach ($offs as [$os, $oe]) if ($t < $oe && $s_end > $os) { $ok = false; break; }
                    if ($ok) foreach ($busy as [$bs, $be]) if ($t < $be && $s_end > $bs) { $ok = false; break; }
                    $day['slots'][] = ['time' => date('H:i', $t), 'ok' => $ok];
                }
            }
            if (!$day['slots']) $day['off'] = 'Not available';
        }
        $grid[] = $day;
    }
    return $grid;
}

/** True if $start (Y-m-d H:i) is an open slot for this length right now. */
function slot_is_open(string $start, int $duration, int $exclude_booking = 0): bool
{
    $date = substr($start, 0, 10);
    $time = substr($start, 11, 5);
    foreach (slot_grid($date, 1, $duration, $exclude_booking)[0]['slots'] as $s) {
        if ($s['time'] === $time) return $s['ok'];
    }
    return false;
}

/** Holds a lock while a booking is checked and saved, so two people can't take the same slot. */
function with_booking_lock(callable $fn)
{
    $mysql = db_driver() === 'mysql';
    if ($mysql) db()->query("SELECT GET_LOCK('tjm_booking', 10)")->fetchColumn();
    try {
        return $fn();
    } finally {
        if ($mysql) db()->query("SELECT RELEASE_LOCK('tjm_booking')")->fetchColumn();
    }
}

/* ================= Bank holidays ================= */

/** England & Wales bank holidays, checked against GOV.UK (Dec 2026). Used if GOV.UK can't be reached. */
function fallback_bank_holidays(): array
{
    return [
        '2026-12-25' => 'Christmas Day', '2026-12-28' => 'Boxing Day (substitute day)',
        '2027-01-01' => 'New Year\'s Day', '2027-03-26' => 'Good Friday', '2027-03-29' => 'Easter Monday',
        '2027-05-03' => 'Early May bank holiday', '2027-05-31' => 'Spring bank holiday', '2027-08-30' => 'Summer bank holiday',
        '2027-12-27' => 'Christmas Day (substitute day)', '2027-12-28' => 'Boxing Day (substitute day)',
    ];
}

/** Returns [[date => title], source] for the next $months months. */
function upcoming_bank_holidays(int $months = 13): array
{
    $list = [];
    $source = 'GOV.UK';
    $ctx = stream_context_create(['http' => ['timeout' => 8, 'header' => "User-Agent: TJM-website\r\n"]]);
    $json = @file_get_contents('https://www.gov.uk/bank-holidays.json', false, $ctx);
    $data = $json ? json_decode($json, true) : null;
    if (!empty($data['england-and-wales']['events'])) {
        foreach ($data['england-and-wales']['events'] as $e) {
            if (!empty($e['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $e['date'])) $list[$e['date']] = (string) ($e['title'] ?? 'Bank holiday');
        }
    } else {
        $list = fallback_bank_holidays();
        $source = 'built-in list';
    }
    $from = date('Y-m-d');
    $to = date('Y-m-d', strtotime("+$months months"));
    $list = array_filter($list, fn($d) => $d >= $from && $d <= $to, ARRAY_FILTER_USE_KEY);
    ksort($list);
    return [$list, $source];
}

/** Adds any upcoming bank holidays not already blocked. Returns [added count, source]. */
function block_bank_holidays(): array
{
    [$list, $source] = upcoming_bank_holidays();
    $added = 0;
    $chk = db()->prepare("SELECT COUNT(*) FROM time_off WHERE source = 'bank_holiday' AND start_at = ?");
    $ins = db()->prepare('INSERT INTO time_off (start_at, end_at, reason, source, created_at) VALUES (?,?,?,?,?)');
    foreach ($list as $date => $title) {
        $start = $date . ' 00:00:00';
        $chk->execute([$start]);
        if ((int) $chk->fetchColumn() > 0) continue;
        $ins->execute([$start, date('Y-m-d', strtotime($date . ' +1 day')) . ' 00:00:00', $title, 'bank_holiday', now()]);
        $added++;
    }
    return [$added, $source, count($list)];
}

function valid_hhmm(string $t): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
}
