<?php
defined('TJM') || exit;

/** Default treatments: used to seed the database and as a fallback if it's unreachable. */
function default_treatments(): array
{
    return [
        ['slug' => 'sports-massage', 'name' => 'Sports massage', 'duration_min' => 60, 'first_visit_min' => 75, 'price_pence' => 5500, 'summary' => 'Targeted work on tight, overworked muscles to ease pain, restore movement and keep you training.', 'active' => 1, 'bookable' => 1, 'sort_order' => 10],
        ['slug' => 'deep-tissue', 'name' => 'Deep tissue massage', 'duration_min' => 60, 'first_visit_min' => null, 'price_pence' => 6000, 'summary' => 'Slow, firm pressure for chronic pain, stiffness and long-held tension.', 'active' => 1, 'bookable' => 1, 'sort_order' => 20],
        ['slug' => 'pre-event', 'name' => 'Pre-event massage', 'duration_min' => 30, 'first_visit_min' => null, 'price_pence' => 3000, 'summary' => 'Get ready for race or match day.', 'active' => 1, 'bookable' => 1, 'sort_order' => 30],
        ['slug' => 'post-event', 'name' => 'Post-event massage', 'duration_min' => 30, 'first_visit_min' => null, 'price_pence' => 3000, 'summary' => 'Recover faster after your event.', 'active' => 1, 'bookable' => 1, 'sort_order' => 40],
        ['slug' => 'postural-assessment', 'name' => 'Postural assessment', 'duration_min' => 15, 'first_visit_min' => null, 'price_pence' => 0, 'summary' => 'Find the imbalances behind your pain. Included with your first sports massage.', 'active' => 1, 'bookable' => 1, 'sort_order' => 50],
    ];
}

function seed_treatments(): void
{
    $pdo = db();
    $exists = $pdo->prepare('SELECT COUNT(*) FROM treatments WHERE slug = ?');
    $ins = $pdo->prepare('INSERT INTO treatments (slug, name, duration_min, first_visit_min, price_pence, summary, active, bookable, sort_order, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)');
    foreach (default_treatments() as $t) {
        $exists->execute([$t['slug']]);
        if ((int) $exists->fetchColumn() === 0) {
            $ins->execute([$t['slug'], $t['name'], $t['duration_min'], $t['first_visit_min'], $t['price_pence'], $t['summary'], $t['active'], $t['bookable'], $t['sort_order'], now()]);
        }
    }
}

/** All treatments keyed by slug. Falls back to defaults if the database can't be read. */
function treatments(bool $include_inactive = false): array
{
    static $cache = [];
    $k = $include_inactive ? 'all' : 'active';
    if (isset($cache[$k])) return $cache[$k];
    try {
        $sql = 'SELECT * FROM treatments' . ($include_inactive ? '' : ' WHERE active = 1') . ' ORDER BY sort_order, name';
        $rows = db()->query($sql)->fetchAll();
        if (!$rows) throw new RuntimeException('no treatments');
    } catch (Throwable $e) {
        error_log('TJM treatments fallback: ' . $e->getMessage());
        $rows = default_treatments();
    }
    $out = [];
    foreach ($rows as $r) {
        $r['duration_min'] = (int) $r['duration_min'];
        $r['price_pence'] = (int) $r['price_pence'];
        $r['first_visit_min'] = $r['first_visit_min'] !== null ? (int) $r['first_visit_min'] : null;
        $out[$r['slug']] = $r;
    }
    return $cache[$k] = $out;
}

function treatment_by_id(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM treatments WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}
