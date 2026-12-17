<?php
declare(strict_types=1);
/* Account page. */
defined('ROOT') or exit;

function view_account(array $user): void
{
    ob_start(); ?>
<h1>Account</h1><p class="sub">Signed in as <b><?= esc($user['username']) ?></b> (<?= esc($user['role'] === 'admin' ? 'shop staff' : 'customer') ?>).</p>
<div class="card"><form method="post" action="?p=account"><?= csrf_field() ?><div class="grid">
<div class="field"><label for="n">Full name</label><input id="n" name="name" value="<?= esc($user['name']) ?>" required<?= $user['role'] === 'admin' ? '' : ' readonly' ?>></div>
<?php if ($user['role'] !== 'admin'): ?>
<div class="field"><label for="am">Mobile number</label><input id="am" value="<?= esc($user['mobile'] ?? '') ?>" readonly></div>
<div class="field"><label for="ae">Email address</label><input id="ae" value="<?= esc($user['email'] ?? '') ?>" readonly></div>
<div class="field"><label for="af">Facebook account</label><input id="af" value="<?= esc($user['facebook'] ?? '') ?>" readonly></div>
<?php else: ?><div></div><?php endif; ?>
<div class="field"><label for="cp">Current password (only to change it)</label><input id="cp" name="current" type="password"></div>
<div class="field"><label for="np">New password (6+ characters)</label><input id="np" name="new" type="password" minlength="6"></div>
</div><button>Save changes</button></form></div>
<?php
    layout('Account', (string) ob_get_clean(), $user);
}
