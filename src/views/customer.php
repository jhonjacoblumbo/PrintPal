<?php
declare(strict_types=1);
/* Customer pages: new request form and history. */
defined('ROOT') or exit;

function view_dashboard(array $user): void
{
    $st = load_json(SET_F, []);
    $cur = $st['currency'];
    $pr = $st['prices'];
    $cat = catalog();
    $ship = shipping_fee();
    $mine = array_values(array_filter(load_json(REQS_F, []), function ($r) use ($user) {
        return $r['student'] === $user['username'] && $r['status'] !== 'Completed';
    }));
    usort($mine, function ($a, $b) {
        return strcmp($b['created'], $a['created']);
    });
    if (user_status($user) !== 'approved') {
        $wait = '<h1>Waiting for approval</h1><div class="card marks"><p>Thanks for registering, ' . esc($user['name']) . '. To keep printing safe for everyone, the shop checks every new account before it can send print requests.</p>'
            . '<p>The shop may contact you on <b>' . esc($user['mobile'] ?? '') . '</b> or by Facebook to confirm your details. Please check back later; once approved, this page becomes your request form.</p></div>';
        layout('Waiting for approval', $wait, $user);
        return;
    }
    $js = [];
    foreach ($cat as $k => $it) {
        $js[$k] = ['p' => $it['price'], 'u' => $it['unit'], 'min' => $it['eta_min'], 'max' => $it['eta_max'], 'hint' => $it['hint']];
    }
    ob_start(); ?>
<h1>New printing request</h1>
<p class="sub">Upload your file, choose what you want printed, and pick it up at the shop or have it delivered. Pay in cash.</p>
<div class="split"><div class="card marks"><form method="post" action="?p=submit" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="field"><label for="kind">What do you want to print?</label><select id="kind" name="kind">
<optgroup label="Documents"><option value="doc">Documents - black &amp; white or colored, per page</option></optgroup>
<?php foreach (CATALOG_GROUPS as $g): ?><optgroup label="<?= esc($g) ?>">
<?php foreach ($cat as $k => $it): if ($it['group'] !== $g) { continue; } ?><option value="<?= esc($k) ?>"><?= esc($it['label']) ?> - <?= esc(money($it['price'], $cur)) ?><?= $k === 'tarp' ? ' per sq ft' : ' per ' . esc($it['unit']) ?></option>
<?php endforeach; ?></optgroup>
<?php endforeach; ?>
</select></div>
<div class="field"><label for="file">Your file (PDF, Word, PowerPoint, text, image or design file - up to 20 MB)</label>
<input id="file" name="file" type="file" required accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.jpg,.jpeg,.png,.psd,.ai,.cdr"><small id="filehint"></small></div>

<div id="docbox"><div class="grid">
<div class="field"><label for="scope">Which pages?</label><select id="scope" name="scope"><option value="all">All pages of the document</option><option value="range">Only certain pages</option></select></div>
<div class="field" id="allbox"><label for="total">Total pages in the document</label><input id="total" name="total" type="number" min="1" max="1000" value="1"></div>
<div class="field" id="rangebox" hidden><label for="range">Pages to print</label><input id="range" name="range" maxlength="60" placeholder="e.g. 1-5, 8, 10-12"><small id="rangehint"></small></div>
<div class="field"><label for="copies">Copies</label><input id="copies" name="copies" type="number" min="1" max="100" value="1" required></div>
<div class="field"><label for="type">Printing type</label><select id="type" name="type">
<option value="bw">Black &amp; white - <?= esc(money($pr['bw'], $cur)) ?> per page</option>
<option value="color">Colored - <?= esc(money($pr['color'], $cur)) ?> per page</option></select></div>
</div></div>

<div id="tarpbox" hidden>
<div class="field"><label>Quick sizes (width x height, in feet)</label>
<div class="chips">
<?php foreach ([[2, 3], [3, 4], [3, 6], [4, 6], [4, 8], [5, 10]] as $sz): ?><button type="button" class="chip" data-w="<?= $sz[0] ?>" data-h="<?= $sz[1] ?>"><?= $sz[0] ?> x <?= $sz[1] ?> ft</button><?php endforeach; ?>
</div></div>
<div class="grid">
<div class="field"><label for="tw">Width (ft)</label><input id="tw" name="width" type="number" min="0.5" max="50" step="0.25" value="3" required></div>
<div class="field"><label for="th">Height (ft)</label><input id="th" name="height" type="number" min="0.5" max="50" step="0.25" value="2" required></div>
<div class="field"><label for="tq">Quantity (pieces)</label><input id="tq" name="qty" type="number" min="1" max="50" value="1" required><small id="area"></small></div>
</div></div>

<div id="itembox" hidden><div class="grid">
<div class="field"><label for="iq" id="iqlabel">Quantity</label><input id="iq" name="qty" type="number" min="1" max="500" value="1" required></div>
</div></div>

<div class="field"><label for="notes">Notes for the shop (optional)</label><input id="notes" name="notes" maxlength="200" placeholder="e.g. double-sided, with eyelets, crop to face"></div>

<div class="field"><label>How will you get it?</label>
<label class="choice"><input type="radio" name="fulfillment" value="pickup" id="shippick" checked><span><b>Pick up at the shop</b><small>No shipping fee.</small></span></label>
<label class="choice"><input type="radio" name="fulfillment" value="delivery" id="shipdel"><span><b>Delivery</b><small>Shipping fee <?= esc(money($ship, $cur)) ?>. Same fee for every address. Pay cash on delivery.</small></span></label></div>
<div id="shipbox" hidden>
<div class="field"><label for="sa">Delivery address</label><textarea id="sa" name="ship_to" rows="2" maxlength="200" minlength="8" required><?= esc($user['address'] ?? '') ?></textarea></div>
<div class="field"><label for="sm">Mobile number for the rider / shop</label><input id="sm" name="ship_mobile" inputmode="tel" maxlength="16" required value="<?= esc($user['mobile'] ?? '') ?>"></div>
</div>

<p style="margin:6px 0 2px">Estimated cost</p><div class="cost" id="cost"></div>
<p class="note-line" id="breakdown"></p>
<p class="eta-box" id="eta" hidden></p>
<p><button>Submit request</button></p></form></div>
<aside class="card side"><h2>Price list</h2>
<h3 class="grp">Documents</h3><dl>
<dt>Black &amp; white</dt><dd><?= esc(money($pr['bw'], $cur)) ?> / page</dd>
<dt>Colored</dt><dd><?= esc(money($pr['color'], $cur)) ?> / page</dd></dl>
<?php foreach (CATALOG_GROUPS as $g): ?><h3 class="grp"><?= esc($g) ?></h3><dl>
<?php foreach ($cat as $k => $it): if ($it['group'] !== $g) { continue; } ?><dt class="item"><?= esc($it['label']) ?><small>Ready in <?= esc(eta_days($it['eta_min'], $it['eta_max'])) ?></small></dt><dd><?= esc(money($it['price'], $cur)) ?> / <?= esc($it['unit']) ?></dd>
<?php endforeach; ?></dl><?php endforeach; ?>
<h3 class="grp">Delivery</h3><dl><dt class="item">Shipping fee</dt><dd><?= esc(money($ship, $cur)) ?></dd></dl>
<p class="note">Document cost = pages &times; copies &times; price per page. Tarpaulin cost = width &times; height &times; pieces &times; price per sq ft.</p>
<p class="note">Estimated ready dates are counted from the day you submit. Delivery adds travel time. The shop may adjust a request if the details differ, and you will see the final amount before paying.</p>
<p class="note">Payment is cash, at pickup or on delivery.</p></aside></div>
<script>
const P = <?= json_encode($pr, JSON_HEX_TAG | JSON_HEX_AMP) ?>, C = <?= json_encode($cur, JSON_HEX_TAG | JSON_HEX_AMP) ?>,
  I = <?= json_encode($js, JSON_HEX_TAG | JSON_HEX_AMP) ?>, SHIP = <?= json_encode($ship) ?>, TODAY = <?= json_encode(date('Y-m-d')) ?>;
const $ = function (id) { return document.getElementById(id); };
function countPages(s) {
  s = s.replace(/\s+/g, '');
  if (!/^\d{1,4}(-\d{1,4})?(,\d{1,4}(-\d{1,4})?)*$/.test(s)) return 0;
  const seen = {};
  const parts = s.split(',');
  for (let k = 0; k < parts.length; k++) {
    const b = parts[k].split('-').map(Number), a = b[0], z = b.length > 1 ? b[1] : b[0];
    if (a < 1 || z < a || z > 1000) return 0;
    for (let i = a; i <= z; i++) seen[i] = 1;
  }
  return Object.keys(seen).length;
}
function money(n) { return C + ' ' + n.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}); }
function setGroup(id, on) {
  const g = $(id);
  g.hidden = !on;
  g.querySelectorAll('input,select,textarea').forEach(function (e) { e.disabled = !on; });
}
function day(n, withYear) {
  const d = new Date(TODAY + 'T00:00:00');
  d.setDate(d.getDate() + n);
  const o = {month: 'short', day: 'numeric'};
  if (withYear) o.year = 'numeric';
  return d.toLocaleDateString('en-US', o);
}
function upd() {
  const k = $('kind').value, doc = k === 'doc', tarp = k === 'tarp', deliver = $('shipdel').checked;
  setGroup('docbox', doc); setGroup('tarpbox', tarp); setGroup('itembox', !doc && !tarp); setGroup('shipbox', deliver);
  let sub = 0, line = '';
  if (doc) {
    const byRange = $('scope').value === 'range';
    $('allbox').hidden = byRange; $('rangebox').hidden = !byRange;
    $('total').disabled = byRange; $('range').disabled = !byRange;
    const p = byRange ? countPages($('range').value) : (+$('total').value || 0);
    $('rangehint').textContent = byRange ? (p ? p + (p > 1 ? ' pages' : ' page') + ' will be printed' : 'Use numbers like 1-5, 8') : '';
    const c = +$('copies').value || 0, t = $('type').value;
    sub = p * c * P[t];
    $('filehint').textContent = '';
  } else {
    const it = I[k];
    $('filehint').textContent = it.hint;
    if (tarp) {
      const w = +$('tw').value || 0, h = +$('th').value || 0, q = +$('tq').value || 0;
      sub = w * h * q * it.p;
      $('area').textContent = w && h ? (w * h).toLocaleString(undefined, {maximumFractionDigits: 2}) + ' sq ft each' : '';
      line = w * h * q ? (w * h * q).toLocaleString(undefined, {maximumFractionDigits: 2}) + ' sq ft x ' + money(it.p) : '';
    } else {
      const q = +$('iq').value || 0;
      $('iqlabel').textContent = 'Quantity (' + it.u + 's)';
      sub = q * it.p;
      line = q + ' x ' + money(it.p);
    }
    const days = it.min === it.max ? it.min + (it.min === 1 ? ' day' : ' days') : it.min + '-' + it.max + ' days';
    const range = it.min === it.max ? day(it.min, true) : day(it.min, false) + ' - ' + day(it.max, true);
    $('eta').textContent = 'Estimated ready: ' + range + ' (' + days + ' after you submit).';
  }
  $('eta').hidden = doc;
  const ship = deliver ? SHIP : 0;
  $('cost').textContent = money(sub + ship);
  const parts = [];
  if (line) parts.push(line);
  if (deliver) parts.push('items ' + money(sub) + ' + shipping ' + money(ship));
  $('breakdown').textContent = parts.join(' | ');
}
['kind', 'scope', 'total', 'range', 'copies', 'type', 'tw', 'th', 'tq', 'iq', 'shippick', 'shipdel'].forEach(function (i) {
  $(i).addEventListener('input', upd); $(i).addEventListener('change', upd);
});
document.querySelectorAll('.chip').forEach(function (b) {
  b.addEventListener('click', function () { $('tw').value = b.dataset.w; $('th').value = b.dataset.h; upd(); });
});
upd();
</script>
<h2>Your active requests</h2><div class="card"><?= req_rows($mine, $cur) ?></div>
<?php
    layout('New request', (string) ob_get_clean(), $user);
}

function view_history(array $user): void
{
    $cur = load_json(SET_F, [])['currency'];
    $done = array_values(array_filter(load_json(REQS_F, []), function ($r) use ($user) {
        return $r['student'] === $user['username'] && $r['status'] === 'Completed';
    }));
    usort($done, function ($a, $b) {
        return strcmp($b['paid_at'] ?? '', $a['paid_at'] ?? '');
    });
    $total = array_sum(array_column($done, 'cost'));
    ob_start(); ?>
<h1>Printing history</h1><p class="sub">Completed requests and your cash payments.</p>
<div class="stats"><div class="stat"><span>Completed prints</span><b><?= count($done) ?></b></div>
<div class="stat"><span>Total paid</span><b><?= esc(money($total, $cur)) ?></b></div></div>
<div class="card">
<?php if (!$done): ?><p class="empty">No completed prints yet. Finished requests appear here.</p>
<?php else: ?><div class="tbl"><table><thead><tr><th>Paid on</th><th>File</th><th>Job</th><th class="num">Amount</th><th>Method</th></tr></thead><tbody>
<?php foreach ($done as $r): $deliv = ($r['fulfillment'] ?? 'pickup') === 'delivery'; ?>
<tr><td><?= esc($r['paid_at'] ?? '') ?></td><td><?= esc($r['filename']) ?><br><small><?= esc($r['id']) ?></small></td>
<td><?= esc(job_summary($r)) ?><?php if ($deliv): ?><br><small>Delivered</small><?php endif; ?></td>
<td class="num"><?= esc(money($r['cost'], $cur)) ?><?php if (!empty($r['shipping'])): ?><br><small>incl. shipping <?= esc(money($r['shipping'], $cur)) ?></small><?php endif; ?></td><td><?= $deliv ? 'Cash on delivery' : 'Cash' ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>
<?php
    layout('History', (string) ob_get_clean(), $user);
}
