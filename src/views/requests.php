<?php
declare(strict_types=1);
/* Request table shared by the customer page and the shop queue. */
defined('ROOT') or exit;

function req_rows(array $reqs, string $cur, bool $admin = false): string
{
    if (!$reqs) {
        return '<p class="empty">Nothing here yet.</p>';
    }
    $fbOf = [];
    $mobOf = [];
    if ($admin) {
        foreach (load_json(USERS_F, []) as $usr) {
            $fbOf[$usr['username']] = (string) ($usr['facebook'] ?? '');
            $mobOf[$usr['username']] = (string) ($usr['mobile'] ?? '');
        }
    }
    ob_start(); ?>
<div class="tbl"><table><thead><tr>
<?php if ($admin): ?><th>Customer</th><?php endif; ?>
<th>File</th><th>Job</th><th class="num">Cost</th><th>Status</th>
<?php if ($admin): ?><th>Action</th><?php endif; ?>
</tr></thead><tbody>
<?php foreach ($reqs as $r): $kind = (string) ($r['kind'] ?? 'doc'); $deliv = ($r['fulfillment'] ?? 'pickup') === 'delivery'; ?>
<tr>
<?php if ($admin): ?><td><?= esc($r['student_name']) ?><br><small><?= esc($r['student']) ?> &middot; <?= esc($mobOf[$r['student']] ?? '') ?></small>
<?php if (!empty($fbOf[$r['student']])): ?><br><small>Facebook: <?= fb_html($fbOf[$r['student']]) ?></small><?php endif; ?></td><?php endif; ?>
<td><?= esc($r['filename']) ?><br><small><?= esc($r['id']) ?> &middot; <?= esc($r['created']) ?></small>
<?php if ($admin && !empty($r['notes'])): ?><br><small>Note: <?= esc($r['notes']) ?></small><?php endif; ?></td>
<td><?= esc(job_head($r)) ?><?php if (job_sub($r) !== ''): ?><br><small><?= esc(job_sub($r)) ?></small><?php endif; ?>
<?php if (!empty($r['eta_from'])): ?><br><small class="eta">Est. ready: <?= esc(eta_label((string) $r['eta_from'], (string) ($r['eta_to'] ?? $r['eta_from']))) ?></small><?php endif; ?>
<br><small><?php if ($deliv): ?><b>Delivery</b> to <?= esc($r['ship_to'] ?? '') ?> (<?= esc($r['ship_mobile'] ?? '') ?>)<?php else: ?>Pick up at the shop<?php endif; ?></small></td>
<td class="num"><?= esc(money($r['cost'], $cur)) ?>
<?php if (!empty($r['shipping'])): ?><br><small>incl. shipping <?= esc(money($r['shipping'], $cur)) ?></small><?php endif; ?>
<?php if (!empty($r['original'])): ?><br><small>Adjusted by shop (was <?= esc(money($r['original']['cost'], $cur)) ?>)</small><?php endif; ?></td>
<td><?= badge($r['status']) ?></td>
<?php if ($admin): $next = NEXT_STEP[$r['status']] ?? null; ?>
<td><a href="?p=file&amp;id=<?= esc($r['id']) ?>">Download</a>
<?php if ($next): $nextLabel = ($deliv && $next[0] === 'Completed') ? 'Complete - delivered, cash received' : $next[1]; ?>
<form class="inline" method="post" action="?p=admin_status"><?= csrf_field() ?>
<input type="hidden" name="id" value="<?= esc($r['id']) ?>"><input type="hidden" name="status" value="<?= esc($next[0]) ?>">
<br><button class="alt"><?= esc($nextLabel) ?></button></form>
<?php endif; ?>
<details class="adjust"><summary>Adjust job</summary>
<form method="post" action="?p=admin_adjust"><?= csrf_field() ?>
<input type="hidden" name="id" value="<?= esc($r['id']) ?>">
<?php if ($kind === 'doc'): ?>
<div><label for="pg-<?= esc($r['id']) ?>">Pages</label><input id="pg-<?= esc($r['id']) ?>" name="pages" type="number" min="1" max="1000" value="<?= (int) $r['pages'] ?>" required></div>
<div><label for="cp-<?= esc($r['id']) ?>">Copies</label><input id="cp-<?= esc($r['id']) ?>" name="copies" type="number" min="1" max="100" value="<?= (int) $r['copies'] ?>" required></div>
<div><label for="ty-<?= esc($r['id']) ?>">Type</label><select id="ty-<?= esc($r['id']) ?>" name="type">
<?php foreach (TYPES as $k => $label): ?><option value="<?= esc($k) ?>"<?= $r['type'] === $k ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?>
</select></div>
<?php else: ?>
<?php if ($kind === 'tarp'): ?>
<div><label for="w-<?= esc($r['id']) ?>">Width (ft)</label><input id="w-<?= esc($r['id']) ?>" name="width" type="number" step="0.25" min="0.5" max="50" value="<?= esc(num($r['width'] ?? 1)) ?>" required></div>
<div><label for="h-<?= esc($r['id']) ?>">Height (ft)</label><input id="h-<?= esc($r['id']) ?>" name="height" type="number" step="0.25" min="0.5" max="50" value="<?= esc(num($r['height'] ?? 1)) ?>" required></div>
<?php endif; ?>
<div><label for="q-<?= esc($r['id']) ?>">Quantity</label><input id="q-<?= esc($r['id']) ?>" name="qty" type="number" min="1" max="500" value="<?= (int) ($r['qty'] ?? 1) ?>" required></div>
<?php endif; ?>
<?php if ($deliv): ?>
<?php endif; ?>
<button class="alt">Save and recalculate</button></form></details></td>
<?php endif; ?>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php
    return (string) ob_get_clean();
}
