<?php
declare(strict_types=1);
/* Pricing: page ranges, document and item cost, tarpaulin/photo catalog, estimated ready dates, job descriptions. */
defined('ROOT') or exit;

/** "1-5, 8, 10-12" -> [count of distinct pages, normalized text], or null if invalid. */
function parse_page_range(string $s): ?array
{
    $s = preg_replace('/\s+/', '', $s);
    if ($s === '' || !preg_match('/^\d{1,4}(-\d{1,4})?(,\d{1,4}(-\d{1,4})?)*$/', $s)) {
        return null;
    }
    $pages = [];
    foreach (explode(',', $s) as $part) {
        if (strpos($part, '-') !== false) {
            [$a, $b] = array_map('intval', explode('-', $part));
        } else {
            $a = $b = (int) $part;
        }
        if ($a < 1 || $b < $a || $b > 1000) {
            return null;
        }
        for ($i = $a; $i <= $b; $i++) {
            $pages[$i] = true;
        }
    }
    return [count($pages), str_replace(',', ', ', $s)];
}

function parse_ids(string $text): array
{
    $ids = [];
    foreach (preg_split('/[\s,;]+/', $text) as $t) {
        if (preg_match('/^\d{2}-\d{4}$/', trim($t))) {
            $ids[trim($t)] = true;
        }
    }
    return array_keys($ids);
}

function calc_cost(int $pages, int $copies, string $type, array $prices): float
{
    return round($pages * $copies * (float) $prices[$type], 2);
}

/** Catalog with the shop's saved prices and estimated days applied over the defaults. */
function catalog(): array
{
    $saved = load_json(SET_F, [])['items'] ?? [];
    $out = [];
    foreach (CATALOG as $k => $d) {
        $s = is_array($saved[$k] ?? null) ? $saved[$k] : [];
        $d['price'] = isset($s['price']) ? max(0.0, (float) $s['price']) : $d['price'];
        $min = isset($s['eta_min']) ? (int) $s['eta_min'] : $d['eta_min'];
        $max = isset($s['eta_max']) ? (int) $s['eta_max'] : $d['eta_max'];
        $d['eta_min'] = max(1, $min);
        $d['eta_max'] = max($d['eta_min'], $max);
        $out[$k] = $d;
    }
    return $out;
}

function shipping_fee(): float
{
    return max(0.0, (float) (load_json(SET_F, [])['shipping_fee'] ?? DEFAULT_SHIPPING));
}

/** Tarpaulin: width x height (ft) x quantity x price per sq ft. Everything else: quantity x price. */
function calc_item_cost(string $kind, float $w, float $h, int $qty, array $cat): float
{
    $price = (float) $cat[$kind]['price'];
    return round($kind === 'tarp' ? $w * $h * $qty * $price : $qty * $price, 2);
}

function num($v): string
{
    return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
}

function eta_days(int $min, int $max): string
{
    return $min === $max ? $min . ' day' . ($min === 1 ? '' : 's') : $min . '-' . $max . ' days';
}

/** "Dec 20 - Dec 22, 2026" from two Y-m-d dates. */
function eta_label(string $from, string $to): string
{
    $a = strtotime($from);
    $b = strtotime($to);
    if ($a === false || $b === false) {
        return '';
    }
    if ($from === $to) {
        return date('M j, Y', $b);
    }
    return date('M j', $a) . ' - ' . date('M j, Y', $b);
}

function job_head(array $r): string
{
    $k = (string) ($r['kind'] ?? 'doc');
    if ($k === 'doc') {
        return (int) $r['pages'] . ' pg x ' . (int) $r['copies'];
    }
    return (string) ($r['item_label'] ?? (CATALOG[$k]['label'] ?? $k)) . ' x ' . (int) ($r['qty'] ?? 1);
}

function job_sub(array $r): string
{
    $k = (string) ($r['kind'] ?? 'doc');
    if ($k === 'doc') {
        $s = (string) (TYPES[$r['type']] ?? '');
        return !empty($r['page_spec']) ? $s . ' - ' . $r['page_spec'] : $s;
    }
    if ($k === 'tarp') {
        $w = (float) ($r['width'] ?? 0);
        $h = (float) ($r['height'] ?? 0);
        return num($w) . ' x ' . num($h) . ' ft (' . num($w * $h) . ' sq ft each)';
    }
    return '';
}

function job_summary(array $r): string
{
    $sub = job_sub($r);
    return job_head($r) . ($sub !== '' ? ', ' . $sub : '');
}
