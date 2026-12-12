<?php
/* Open appointment slots for a treatment: GET ?treatment=slug&from=YYYY-MM-DD&days=7&first=1 */
require_once __DIR__ . '/../app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

try {
    ensure_schema();
    $all = treatments();
    $slug = (string) ($_GET['treatment'] ?? '');
    if (!isset($all[$slug]) || (int) $all[$slug]['bookable'] !== 1) {
        http_response_code(404);
        exit(json_encode(['ok' => false, 'error' => 'Unknown treatment']));
    }
    $t = $all[$slug];
    $first = !empty($_GET['first']) && !empty($t['first_visit_min']);
    $duration = $first ? (int) $t['first_visit_min'] : (int) $t['duration_min'];
    $days = max(1, min(14, (int) ($_GET['days'] ?? 7)));
    $from = (string) ($_GET['from'] ?? '');
    $d = DateTime::createFromFormat('!Y-m-d', $from);
    if (!$d || $d->format('Y-m-d') !== $from || $from < date('Y-m-d')) $from = date('Y-m-d');
    $max_from = date('Y-m-d', strtotime('today +' . (int) setting('horizon') . ' days'));
    if ($from > $max_from) $from = $max_from;

    // Show only days that matter: working days, plus days off with a reason (e.g. "Winter break").
    // Regular non-working days (e.g. weekends) are skipped so the picker isn't half empty.
    $show = fn(array $day) => $day['off'] !== 'Not available';
    $collect = function (string $start, int $count, int $dir) use ($duration, $max_from, $show): array {
        $found = [];
        $cursor = $start;
        for ($guard = 0; $guard < 12 && count($found) < $count; $guard++) {
            $chunk_from = $dir > 0 ? $cursor : max(date('Y-m-d'), date('Y-m-d', strtotime($cursor . ' -13 days')));
            if ($dir < 0 && $cursor < date('Y-m-d')) break;
            $chunk = slot_grid($chunk_from, (int) ((strtotime($cursor) - strtotime($chunk_from)) / 86400) + ($dir > 0 ? 14 : 1), $duration);
            if ($dir < 0) $chunk = array_reverse($chunk);
            foreach ($chunk as $day) {
                if ($day['date'] > $max_from || $day['date'] < date('Y-m-d')) continue;
                if ($show($day)) $found[] = $day;
                if (count($found) >= $count) break;
            }
            $cursor = $dir > 0 ? date('Y-m-d', strtotime($cursor . ' +14 days')) : date('Y-m-d', strtotime($chunk_from . ' -1 day'));
            if ($dir > 0 && $cursor > $max_from) break;
        }
        return $dir < 0 ? array_reverse($found) : $found;
    };
    $grid = $collect($from, $days, 1);
    $last = $grid ? end($grid)['date'] : $from;
    $after = date('Y-m-d', strtotime($last . ' +1 day'));
    $before = $from > date('Y-m-d') ? $collect(date('Y-m-d', strtotime($from . ' -1 day')), $days, -1) : [];
    $next_has_days = $after <= $max_from && $collect($after, 1, 1);
    // Next date with an open slot (so the picker can offer to jump past full or closed weeks)
    $next = null;
    $scan_from = $after;
    for ($k = 0; $k < 8 && $next === null && $scan_from <= $max_from; $k++) {
        foreach (slot_grid($scan_from, 14, $duration) as $day) {
            foreach ($day['slots'] as $s) if ($s['ok']) { $next = $day['date']; break 2; }
        }
        $scan_from = date('Y-m-d', strtotime($scan_from . ' +14 days'));
    }
    echo json_encode([
        'ok' => true,
        'treatment' => ['slug' => $slug, 'name' => $t['name'], 'duration' => $duration, 'price' => money((int) $t['price_pence'])],
        'from' => $from,
        'days' => array_map(fn($day) => [
            'date' => $day['date'],
            'label' => date('D j M', strtotime($day['date'])),
            'off' => $day['off'],
            'slots' => $day['slots'],
        ], $grid),
        'prev' => $before ? $before[0]['date'] : null,
        'next' => $next_has_days ? $after : null,
        'next_open' => $next,
        'auto_confirm' => (bool) setting('auto_confirm'),
    ]);
} catch (Throwable $e) {
    error_log('TJM slots: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not load times']);
}
