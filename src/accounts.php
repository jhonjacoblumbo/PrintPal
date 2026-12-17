<?php
declare(strict_types=1);
/* Accounts: users, status (pending/approved/blocked), sessions and access control. */
defined('ROOT') or exit;

function make_user(string $username, string $name, string $pw, string $role): array
{
    return ['username' => $username, 'name' => $name, 'role' => $role,
        'hash' => password_hash($pw, PASSWORD_DEFAULT)];
}

function user_status(array $u): string
{
    return (string) ($u['status'] ?? 'approved');
}

function portal(): string
{
    return (($_GET['as'] ?? '') === 'shop') ? 'shop' : 'student';
}

function shop_code(): string
{
    return (string) (load_json(SET_F, [])['shop_code'] ?? 'shop2026');
}

function find_user(string $username): ?array
{
    foreach (load_json(USERS_F, []) as $u) {
        if (strcasecmp($u['username'], $username) === 0) {
            return $u;
        }
    }
    return null;
}

function current_user(): ?array
{
    return isset($_SESSION['u']) ? find_user((string) $_SESSION['u']) : null;
}

function home_for(array $u): string
{
    return $u['role'] === 'admin' ? '?p=admin' : '?p=dashboard';
}

function require_login(?string $role = null): array
{
    $u = current_user();
    if (!$u) {
        go($role === 'admin' ? '?p=login&as=shop' : '?p=login');
    }
    if (user_status($u) === 'blocked') {
        $_SESSION = [];
        flash('This account has been blocked. Please contact the shop.', true);
        go('?p=home');
    }
    if ($role !== null && $u['role'] !== $role) {
        http_response_code(403);
        layout('Not allowed', '<h1>Not allowed</h1><p>You don\'t have access to this page.</p>', $u);
        exit;
    }
    return $u;
}

/** All customer accounts with their request count and total paid. */
function customer_rows(): array
{
    $count = [];
    $paid = [];
    foreach (load_json(REQS_F, []) as $r) {
        $count[$r['student']] = ($count[$r['student']] ?? 0) + 1;
        if ($r['status'] === 'Completed') {
            $paid[$r['student']] = ($paid[$r['student']] ?? 0) + (float) $r['cost'];
        }
    }
    $out = [];
    foreach (load_json(USERS_F, []) as $x) {
        if (($x['role'] ?? '') === 'admin') {
            continue;
        }
        $x['_status'] = user_status($x);
        $x['_requests'] = $count[$x['username']] ?? 0;
        $x['_paid'] = $paid[$x['username']] ?? 0.0;
        $out[] = $x;
    }
    return $out;
}
