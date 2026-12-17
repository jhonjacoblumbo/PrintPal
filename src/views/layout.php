<?php
declare(strict_types=1);
/* Page layout (header, navigation, footer). */
defined('ROOT') or exit;

function layout(string $title, string $body, ?array $user = null): void
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    $nav = '';
    if ($user) {
        $pend = 0;
        if ($user['role'] === 'admin') {
            foreach (load_json(USERS_F, []) as $x) {
                if (($x['role'] ?? '') !== 'admin' && user_status($x) === 'pending') {
                    $pend++;
                }
            }
        }
        $links = $user['role'] === 'admin'
            ? [['?p=admin', 'Queue'], ['?p=customers', 'Customers' . ($pend ? ' (' . $pend . ')' : '')], ['?p=admin_history', 'Transactions'], ['?p=audit', 'Activity'], ['?p=settings', 'Settings']]
            : [['?p=dashboard', 'New request'], ['?p=history', 'History']];
        $links[] = ['?p=account', 'Account'];
        $here = '?p=' . (string) ($_GET['p'] ?? '');
        foreach ($links as $l) {
            $act = $l[0] === $here ? ' class="active" aria-current="page"' : '';
            $nav .= '<a href="' . $l[0] . '"' . $act . '>' . $l[1] . '</a>';
        }
        $nav .= '<a href="?p=logout">Log out (' . esc($user['username']) . ')</a>';
        $nav = '<nav>' . $nav . '</nav>';
    }
    ?><!doctype html>
<html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= esc($title) ?> - PrintPal</title><link rel="stylesheet" href="style.css"></head><body>
<header><div class="bar"><a class="brand" href="?p=home"><svg class="logo" viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="7" fill="#2f78c4"/><g fill="none" stroke="#fff" stroke-width="2" stroke-linejoin="round"><path d="M10 12V6h12v6"/><rect x="6" y="12" width="20" height="9" rx="2"/><path d="M10 19h12v7H10z" fill="#fff"/></g></svg><span>PrintPal</span></a><?= $nav ?></div></header>
<main>
<?php if ($flash): ?><div class="flash<?= $flash[1] ? ' err' : '' ?>" role="status"><?= esc($flash[0]) ?></div><?php endif; ?>
<?= $body ?>
</main>
<footer>PrintPal &middot; Printing request management</footer>
</body></html>
<?php
}
