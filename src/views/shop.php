<?php
declare(strict_types=1);
/* Shop pages: queue, transactions, customers, activity log and settings. */
defined('ROOT') or exit;

function view_admin(array $user): void
{
    $cur = load_json(SET_F, [])['currency'];
    $all = load_json(REQS_F, []);
    $q = array_values(array_filter($all, function ($r) {
        return $r['status'] !== 'Completed';
    }));
    usort($q, function ($a, $b) {
        return [$a['status'] !== 'Processing', $a['created']] <=> [$b['status'] !== 'Processing', $b['created']];
    });
    $count = array_fill_keys(STATUSES, 0);
    foreach ($all as $r) {
        $count[$r['status']]++;
    }
    ob_start(); ?>
<h1>Print queue</h1><p class="sub">Print each file on the shop printer, then update its status. At pickup, ask for a valid ID matching the name on the account, or the request number, before taking cash.</p>
<div class="stats">
<?php foreach (STATUSES as $s): ?><div class="stat s-<?= esc($s) ?>"><span><?= esc($s) ?></span><b><?= $count[$s] ?></b></div><?php endforeach; ?>
</div>
<div class="card"><?= req_rows($q, $cur, true) ?></div>
<?php
    layout('Queue', (string) ob_get_clean(), $user);
}

function view_admin_history(array $user): void
{
    $cur = load_json(SET_F, [])['currency'];
    $tx = array_reverse(read_tx());
    $total = array_sum(array_map('floatval', array_column($tx, 'amount')));
    ob_start(); ?>
<h1>Transactions</h1><p class="sub">Every cash payment recorded when a request was completed.</p>
<div class="stats"><div class="stat"><span>Payments</span><b><?= count($tx) ?></b></div>
<div class="stat"><span>Cash collected</span><b><?= esc(money($total, $cur)) ?></b></div></div>
<p class="toolbar"><a class="btn ghost" href="?p=export">Download CSV</a></p>
<div class="card">
<?php if (!$tx): ?><p class="empty">No payments recorded yet.</p>
<?php else: ?><div class="tbl"><table><thead><tr><th>Date</th><th>Transaction</th><th>Customer</th><th>File</th><th>Job</th><th>Handled by</th><th class="num">Cash</th></tr></thead><tbody>
<?php foreach ($tx as $t): ?>
<tr><td><?= esc($t['date']) ?></td><td><?= esc($t['transaction_id']) ?></td>
<td><?= esc($t['student_name']) ?><br><small><?= esc($t['student']) ?></small></td><td><?= esc($t['file']) ?></td>
<td><?php if (($t['item'] ?? '') !== ''): ?><?= esc($t['item']) ?><?php else: ?><?= esc($t['pages']) ?> pg &times; <?= esc($t['copies']) ?>, <?= esc(TYPES[$t['type']] ?? '') ?><?php endif; ?></td>
<td><?= esc($t['handled_by'] ?? '') ?></td>
<td class="num"><?= esc(money($t['amount'], $cur)) ?><?php if ((float) ($t['shipping'] ?? 0) > 0): ?><br><small>incl. shipping <?= esc(money($t['shipping'], $cur)) ?></small><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>
<?php
    layout('Transactions', (string) ob_get_clean(), $user);
}

function view_customers(array $user): void
{
    $cur = load_json(SET_F, [])['currency'];
    $all = customer_rows();
    $status = (string) ($_GET['status'] ?? 'all');
    if (!in_array($status, ['all', 'pending', 'approved', 'blocked'], true)) {
        $status = 'all';
    }
    $q = trim((string) ($_GET['q'] ?? ''));
    $count = ['pending' => 0, 'approved' => 0, 'blocked' => 0];
    foreach ($all as $c) {
        $count[$c['_status']] = ($count[$c['_status']] ?? 0) + 1;
    }
    $list = array_values(array_filter($all, function ($c) use ($status, $q) {
        if ($status !== 'all' && $c['_status'] !== $status) {
            return false;
        }
        if ($q === '') {
            return true;
        }
        $hay = mb_strtolower(implode(' ', [$c['name'], $c['username'], $c['mobile'] ?? '', $c['email'] ?? '', $c['facebook'] ?? '']));
        return strpos($hay, mb_strtolower($q)) !== false;
    }));
    $order = ['pending' => 0, 'approved' => 1, 'blocked' => 2];
    usort($list, function ($a, $b) use ($order) {
        return [$order[$a['_status']] ?? 3, (string) ($b['registered'] ?? '')] <=> [$order[$b['_status']] ?? 3, (string) ($a['registered'] ?? '')];
    });
    ob_start(); ?>
<h1>Customers</h1><p class="sub">Everyone who has registered. Check each new account before approving it: call or message the mobile number or Facebook account to confirm the person is real. Blocked accounts cannot log in or register again with the same mobile, email or Facebook.</p>
<div class="stats">
<div class="stat"><span>Registered</span><b><?= count($all) ?></b></div>
<div class="stat s-Pending"><span>Pending approval</span><b><?= $count['pending'] ?></b></div>
<div class="stat s-Completed"><span>Approved</span><b><?= $count['approved'] ?></b></div>
<div class="stat"><span>Blocked</span><b><?= $count['blocked'] ?></b></div>
</div>
<div class="card">
<form method="get" class="filters"><input type="hidden" name="p" value="customers">
<div class="field"><label for="q">Search</label><input id="q" name="q" value="<?= esc($q) ?>" placeholder="Name, username, mobile, email or Facebook"></div>
<div class="field"><label for="st">Status</label><select id="st" name="status">
<?php foreach (['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'blocked' => 'Blocked'] as $k => $label): ?><option value="<?= $k ?>"<?= $status === $k ? ' selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
</select></div>
<div class="field"><button class="alt">Filter</button> <a class="btn ghost" href="?p=customers_export">Download CSV</a></div>
</form>
<?php if (!$list): ?><p class="empty"><?= $all ? 'No customers match your search.' : 'No customers have registered yet.' ?></p><?php else: ?>
<div class="tbl"><table><thead><tr><th>Customer</th><th>Contact</th><th>Address</th><th>Registered</th><th>Activity</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach ($list as $c): $st = $c['_status']; ?>
<tr><td><?= esc($c['name']) ?><br><small><?= esc($c['username']) ?></small></td>
<td><?= esc($c['mobile'] ?? '-') ?><br><small><?= esc($c['email'] ?? '') ?></small><?php if (!empty($c['facebook'])): ?><br><small><?= fb_html((string) $c['facebook']) ?></small><?php endif; ?></td>
<td><?= esc($c['address'] ?? '-') ?></td><td><?= esc($c['registered'] ?? '-') ?></td>
<td><?= (int) $c['_requests'] ?> request<?= $c['_requests'] === 1 ? '' : 's' ?><br><small>Paid <?= esc(money($c['_paid'], $cur)) ?></small></td>
<td><?= badge(ucfirst($st)) ?></td>
<td><form class="inline" method="post" action="?p=customer_status"><?= csrf_field() ?><input type="hidden" name="username" value="<?= esc($c['username']) ?>">
<?php if ($st !== 'approved'): ?><button class="alt" name="action" value="approve"><?= $st === 'blocked' ? 'Unblock' : 'Approve' ?></button><?php endif; ?>
<?php if ($st !== 'blocked'): ?><button name="action" value="block">Block</button><?php endif; ?></form></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
<p class="sub" style="margin:14px 0 0">Showing <?= count($list) ?> of <?= count($all) ?>.</p>
</div>
<?php
    layout('Customers', (string) ob_get_clean(), $user);
}

function view_audit(array $user): void
{
    $rows = array_slice(array_reverse(read_csv_assoc(AUDIT_F)), 0, 200);
    ob_start(); ?>
<h1>Activity log</h1><p class="sub">Every status change, price adjustment and staff registration, with who did it. Compare it with the cash in the till.</p>
<div class="card">
<?php if (!$rows): ?><p class="empty">No activity yet.</p><?php else: ?>
<div class="tbl"><table><thead><tr><th>Time</th><th>User</th><th>Action</th><th>Request</th><th>Detail</th></tr></thead><tbody>
<?php foreach ($rows as $a): ?><tr><td><?= esc($a['time']) ?></td><td><?= esc($a['user']) ?></td><td><?= esc($a['action']) ?></td><td><?= esc($a['request_id']) ?></td><td><?= esc($a['detail']) ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>
<?php
    layout('Activity log', (string) ob_get_clean(), $user);
}

function view_settings(array $user): void
{
    $st = load_json(SET_F, []);
    $p = $st['prices'];
    $cat = catalog();
    ob_start(); ?>
<h1>Shop settings</h1><p class="sub">Prices and estimated days, applied to requests submitted from now on, and the code new shop staff need to register.</p>
<div class="card"><form method="post" action="?p=settings"><?= csrf_field() ?>
<h2>Documents</h2><div class="grid">
<div class="field"><label for="bw">Black &amp; white (<?= esc($st['currency']) ?> per page)</label><input id="bw" name="bw" type="number" step="0.25" min="0" value="<?= esc($p['bw']) ?>" required></div>
<div class="field"><label for="color">Colored (<?= esc($st['currency']) ?> per page)</label><input id="color" name="color" type="number" step="0.25" min="0" value="<?= esc($p['color']) ?>" required></div>
</div>
<h2>Tarpaulin, photos, cards and stickers</h2>
<p class="sub" style="margin-bottom:14px">Price is per sq ft for tarpaulin, otherwise per pack, piece or sheet as shown. Estimated days are shown to customers as a ready-by date range (counted from the day they submit).</p>
<div class="tbl"><table><thead><tr><th>Item</th><th>Price (<?= esc($st['currency']) ?>)</th><th>Per</th><th>Earliest (days)</th><th>Latest (days)</th></tr></thead><tbody>
<?php foreach ($cat as $k => $it): ?>
<tr><td><label for="ip-<?= esc($k) ?>" style="margin:0"><?= esc($it['label']) ?></label></td>
<td><input id="ip-<?= esc($k) ?>" name="item_price[<?= esc($k) ?>]" type="number" step="0.25" min="0" value="<?= esc(num($it['price'])) ?>" required></td>
<td><?= esc($it['unit']) ?></td>
<td><input name="item_min[<?= esc($k) ?>]" aria-label="Earliest days for <?= esc($it['label']) ?>" type="number" min="1" max="90" value="<?= (int) $it['eta_min'] ?>" required></td>
<td><input name="item_max[<?= esc($k) ?>]" aria-label="Latest days for <?= esc($it['label']) ?>" type="number" min="1" max="90" value="<?= (int) $it['eta_max'] ?>" required></td></tr>
<?php endforeach; ?></tbody></table></div>
<h2 style="margin-top:22px">Delivery</h2>
<div class="grid"><div class="field"><label for="ship">Shipping fee (<?= esc($st['currency']) ?>, added to delivery orders)</label><input id="ship" name="shipping_fee" type="number" step="0.5" min="0" value="<?= esc(num(shipping_fee())) ?>" required><small>The same fee applies to every delivery order.</small></div></div>
<h2>Staff</h2>
<div class="field"><label for="code">Shop access code</label><input id="code" name="code" minlength="4" value="<?= esc($st['shop_code'] ?? 'shop2026') ?>" required></div>
<button>Save settings</button></form></div>
<?php
    layout('Settings', (string) ob_get_clean(), $user);
}
