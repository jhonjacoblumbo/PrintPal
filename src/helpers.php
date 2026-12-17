<?php
declare(strict_types=1);
/* Small helpers: escaping, redirects, flash messages, CSRF, phone/Facebook cleanup, money format. */
defined('ROOT') or exit;

function esc($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function go(string $to)
{
    header('Location: ' . $to);
    exit;
}

function flash(string $msg, bool $err = false): void
{
    $_SESSION['flash'] = [$msg, $err];
}

function csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . esc(csrf()) . '">';
}

/** Accepts a facebook.com / fb.com profile link or a plain profile name. Returns null if invalid. */
function normalize_facebook(string $v): ?string
{
    $v = trim($v);
    if ($v === '') {
        return null;
    }
    if (preg_match('~^(?:https?://)?(?:www\.|m\.|web\.)?(?:facebook\.com|fb\.com)/([A-Za-z0-9._\-/?=&%+]{2,90})$~i', $v, $m)) {
        return 'https://www.facebook.com/' . $m[1];
    }
    if (preg_match('/^[\p{L}\p{N}.\s\'_-]{3,60}$/u', $v)) {
        return $v;
    }
    return null;
}

/** Philippine mobile numbers: 09XXXXXXXXX, 639XXXXXXXXX or +639XXXXXXXXX -> 09XXXXXXXXX. */
function normalize_mobile(string $v): ?string
{
    $v = preg_replace('/[\s\-()]/', '', trim($v));
    if (preg_match('/^\+?639(\d{9})$/', $v, $m)) {
        return '09' . $m[1];
    }
    return preg_match('/^09\d{9}$/', $v) ? $v : null;
}

function fb_html(string $v): string
{
    if ($v === '') {
        return '';
    }
    if (strpos($v, 'https://www.facebook.com/') === 0) {
        return '<a href="' . esc($v) . '" target="_blank" rel="noopener noreferrer">Facebook profile</a>';
    }
    return esc($v);
}

function money($v, string $cur): string
{
    return $cur . ' ' . number_format((float) $v, 2);
}

function badge(string $s): string
{
    return '<span class="badge b-' . esc($s) . '">' . esc($s) . '</span>';
}

function csv_safe($v): string
{
    $v = (string) $v;
    return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;
}
