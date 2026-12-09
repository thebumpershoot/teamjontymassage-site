<?php
/* Loaded by the public pages: gives them live treatment prices from the database. */
require_once __DIR__ . '/bootstrap.php';

// Test sites stay out of Google
if (cfg('noindex')) header('X-Robots-Tag: noindex, nofollow');

function tr(string $slug): array
{
    $all = treatments(true);
    return $all[$slug] ?? (default_treatments_by_slug()[$slug] ?? ['name' => '', 'price_pence' => 0, 'duration_min' => 0, 'first_visit_min' => null, 'summary' => '', 'active' => 0]);
}

function default_treatments_by_slug(): array
{
    $o = [];
    foreach (default_treatments() as $t) $o[$t['slug']] = $t;
    return $o;
}

/** "£55" or "Free" */
function price(string $slug): string
{
    return money((int) tr($slug)['price_pence']);
}

/** "60 min" */
function dur(string $slug): string
{
    return (int) tr($slug)['duration_min'] . ' min';
}

function first_visit_min(string $slug): int
{
    $t = tr($slug);
    return (int) ($t['first_visit_min'] ?: $t['duration_min']);
}

/** Pre and post-event share a page: "£30" if equal, "£30 / £35" if not. */
function prepost_price(): string
{
    $a = price('pre-event');
    $b = price('post-event');
    return $a === $b ? $a : "$a / $b";
}

/** Lowest paid price, e.g. "£30". */
function from_price(): string
{
    $p = array_filter(array_map(fn($t) => (int) $t['price_pence'], treatments()), fn($v) => $v > 0);
    return $p ? money(min($p)) : '';
}

function bookable_treatments(): array
{
    return array_filter(treatments(), fn($t) => (int) $t['bookable'] === 1);
}
