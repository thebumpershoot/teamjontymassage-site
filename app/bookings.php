<?php
defined('TJM') || exit;

function booking_statuses(): array
{
    return [
        'requested' => 'Requested',
        'pending'   => 'Pending',
        'confirmed' => 'Confirmed',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'no_show'   => 'No-show',
    ];
}

function new_ref(): string
{
    $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    do {
        $ref = '';
        for ($i = 0; $i < 6; $i++) $ref .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        $ref = 'TJ' . $ref;
        $st = db()->prepare('SELECT COUNT(*) FROM bookings WHERE ref = ?');
        $st->execute([$ref]);
    } while ((int) $st->fetchColumn() > 0);
    return $ref;
}

function booking_event(int $booking_id, string $action, string $detail = ''): void
{
    db()->prepare('INSERT INTO booking_events (booking_id, at, action, detail) VALUES (?,?,?,?)')
        ->execute([$booking_id, now(), $action, mb_substr($detail, 0, 255)]);
}

/** $d keys: source, status, treatment (row), client_name, client_email, client_phone, first_visit, preferred_date, preferred_time, start_at, message, notes, consent, price_pence, duration_min */
function create_booking(array $d): array
{
    $t = $d['treatment'];
    $ref = new_ref();
    $ts = now();
    $pdo = db();
    $pdo->prepare('INSERT INTO bookings (ref, source, status, treatment_id, treatment_name, price_pence, duration_min, client_name, client_email, client_phone, first_visit, preferred_date, preferred_time, start_at, message_enc, notes_enc, consent_at, ip_hash, created_at, updated_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([
        $ref,
        $d['source'] ?? 'website',
        $d['status'] ?? 'requested',
        $t['id'] ?? null,
        $t['name'],
        (int) ($d['price_pence'] ?? $t['price_pence']),
        (int) ($d['duration_min'] ?? (!empty($d['first_visit']) && !empty($t['first_visit_min']) ? $t['first_visit_min'] : $t['duration_min'])),
        $d['client_name'],
        $d['client_email'] ?? '',
        $d['client_phone'] ?? '',
        !empty($d['first_visit']) ? 1 : 0,
        $d['preferred_date'] ?: null,
        $d['preferred_time'] ?? '',
        $d['start_at'] ?: null,
        enc($d['message'] ?? null),
        enc($d['notes'] ?? null),
        !empty($d['consent']) ? $ts : null,
        $d['ip_hash'] ?? null,
        $ts,
        $ts,
    ]);
    $id = (int) $pdo->lastInsertId();
    booking_event($id, 'created', ($d['source'] ?? 'website') === 'website' ? 'Requested on website' : 'Added by admin');
    return find_booking($id);
}

function find_booking(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM bookings WHERE id = ?');
    $st->execute([$id]);
    $b = $st->fetch();
    if (!$b) return null;
    $b['message'] = dec($b['message_enc']);
    $b['notes'] = dec($b['notes_enc']);
    return $b;
}

function booking_end(array $b): ?string
{
    if (empty($b['start_at'])) return null;
    return date('Y-m-d H:i:s', strtotime($b['start_at']) + 60 * (int) $b['duration_min']);
}

/** Confirmed bookings that overlap the given slot (excluding one booking). */
function booking_clashes(string $start, int $minutes, int $exclude_id = 0): array
{
    $end = date('Y-m-d H:i:s', strtotime($start) + 60 * $minutes);
    $day = substr($start, 0, 10);
    $st = db()->prepare("SELECT * FROM bookings WHERE status = 'confirmed' AND id <> ? AND start_at >= ? AND start_at < ?");
    $st->execute([$exclude_id, $day . ' 00:00:00', date('Y-m-d', strtotime($day . ' +1 day')) . ' 00:00:00']);
    $out = [];
    foreach ($st->fetchAll() as $o) {
        $oe = date('Y-m-d H:i:s', strtotime($o['start_at']) + 60 * (int) $o['duration_min']);
        if ($o['start_at'] < $end && $oe > $start) $out[] = $o;
    }
    return $out;
}

/** Bookings to show on the calendar between two dates (inclusive). */
function calendar_bookings(string $from, string $to, bool $show_cancelled = false): array
{
    $sql = "SELECT * FROM bookings WHERE (
                (start_at IS NOT NULL AND start_at >= ? AND start_at < ?)
             OR (start_at IS NULL AND preferred_date >= ? AND preferred_date <= ?)
            )";
    if (!$show_cancelled) $sql .= " AND status NOT IN ('cancelled','no_show')";
    $sql .= ' ORDER BY COALESCE(start_at, preferred_date), created_at';
    $st = db()->prepare($sql);
    $st->execute([$from . ' 00:00:00', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00', $from, $to]);
    return $st->fetchAll();
}

function booking_day(array $b): ?string
{
    return $b['start_at'] ? substr($b['start_at'], 0, 10) : ($b['preferred_date'] ?: null);
}
