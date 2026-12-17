<?php
declare(strict_types=1);
/* Shop actions: queue, status, adjust job, customers, activity, transactions, settings. */
defined('ROOT') or exit;
switch ($p) {
    case 'admin':
        view_admin(require_login('admin'));
        break;

    case 'admin_status':
        $adm = require_login('admin');
        if (!$isPost) {
            go('?p=admin');
        }
        $rid = (string) ($_POST['id'] ?? '');
        $new = (string) ($_POST['status'] ?? '');
        $result = locked(function () use ($rid, $new, $adm) {
            $reqs = load_json(REQS_F, []);
            foreach ($reqs as &$r) {
                if ($r['id'] !== $rid) {
                    continue;
                }
                $cur = array_search($r['status'], STATUSES, true);
                $to = array_search($new, STATUSES, true);
                if ($cur === false || $to === false || $to !== $cur + 1) {
                    return false;
                }
                $now = date('Y-m-d H:i');
                audit($adm['username'], 'status', $r['id'], STATUSES[$cur] . ' to ' . $new);
                $r['status'] = $new;
                $r['updated'] = $now;
                if ($new === 'Completed') {
                    $r['paid'] = true;
                    $r['paid_at'] = $now;
                    $h = fopen(TX_F, 'a');
                    fputcsv($h, ['TX-' . strtoupper(bin2hex(random_bytes(4))), $now, $r['id'], $r['student'],
                        $r['student_name'], $r['filename'], $r['pages'], $r['copies'], $r['type'],
                        number_format((float) $r['cost'], 2, '.', ''), 'Cash', $adm['username'],
                        job_summary($r), number_format((float) ($r['shipping'] ?? 0), 2, '.', '')], ',', '"', '');
                    fclose($h);
                }
                unset($r);
                save_json(REQS_F, $reqs);
                return true;
            }
            return false;
        });
        $result ? flash("$rid is now $new.") : flash("That request can't move to that status.", true);
        go('?p=admin');

    case 'admin_adjust':
        $adm = require_login('admin');
        if (!$isPost) {
            go('?p=admin');
        }
        $rid = (string) ($_POST['id'] ?? '');
        $isItem = isset($_POST['qty']);
        $pages = $copies = $qty = null;
        $type = '';
        $wIn = $hIn = null;
        $bad = false;
        if ($isItem) {
            $qty = filter_var($_POST['qty'] ?? '', FILTER_VALIDATE_INT);
            $bad = $qty === false || $qty < 1 || $qty > 500;
            if (isset($_POST['width'])) {
                $wIn = filter_var($_POST['width'], FILTER_VALIDATE_FLOAT);
                $bad = $bad || $wIn === false || $wIn < 0.5 || $wIn > 50;
            }
            if (isset($_POST['height'])) {
                $hIn = filter_var($_POST['height'], FILTER_VALIDATE_FLOAT);
                $bad = $bad || $hIn === false || $hIn < 0.5 || $hIn > 50;
            }
        } else {
            $pages = filter_var($_POST['pages'] ?? '', FILTER_VALIDATE_INT);
            $copies = filter_var($_POST['copies'] ?? '', FILTER_VALIDATE_INT);
            $type = (string) ($_POST['type'] ?? '');
            $bad = $pages === false || $copies === false || $pages < 1 || $pages > 1000 || $copies < 1 || $copies > 100 || !isset(TYPES[$type]);
        }
        if ($bad) {
            flash('Check the quantity or pages (1-1000), copies (1-100), size (0.5-50 ft) and printing type.', true);
            go('?p=admin');
        }
        $newCost = locked(function () use ($rid, $isItem, $pages, $copies, $type, $qty, $wIn, $hIn, $adm) {
            $prices = load_json(SET_F, [])['prices'];
            $cat = catalog();
            $reqs = load_json(REQS_F, []);
            foreach ($reqs as &$r) {
                if ($r['id'] !== $rid) {
                    continue;
                }
                if ($r['status'] === 'Completed') {
                    return null;
                }
                $kind = (string) ($r['kind'] ?? 'doc');
                if (($kind === 'doc') === $isItem || ($kind !== 'doc' && !isset($cat[$kind]))) {
                    return null;
                }
                if (empty($r['original'])) {
                    $r['original'] = ['pages' => $r['pages'], 'copies' => $r['copies'],
                        'type' => $r['type'], 'cost' => $r['cost']];
                }
                $before = job_summary($r) . ' = ' . number_format((float) $r['cost'], 2);
                if ($kind === 'doc') {
                    $r['pages'] = $pages;
                    $r['copies'] = $copies;
                    $r['type'] = $type;
                    $sub = calc_cost((int) $pages, (int) $copies, $type, $prices);
                } else {
                    $r['qty'] = $qty;
                    $r['copies'] = $qty;
                    if ($kind === 'tarp') {
                        $r['width'] = $wIn !== null ? (float) $wIn : (float) ($r['width'] ?? 1);
                        $r['height'] = $hIn !== null ? (float) $hIn : (float) ($r['height'] ?? 1);
                    }
                    $sub = calc_item_cost($kind, (float) ($r['width'] ?? 0), (float) ($r['height'] ?? 0), (int) $qty, $cat);
                }
                $ship = (float) ($r['shipping'] ?? 0);
                $r['subtotal'] = $sub;
                $r['shipping'] = $ship;
                $r['cost'] = round($sub + $ship, 2);
                audit($adm['username'], 'adjust', $r['id'], $before . ' -> ' . job_summary($r) . ' = ' . number_format((float) $r['cost'], 2));
                $r['updated'] = date('Y-m-d H:i');
                $cost = $r['cost'];
                unset($r);
                save_json(REQS_F, $reqs);
                return $cost;
            }
            return null;
        });
        if ($newCost === null) {
            flash("That request can't be adjusted (it may already be completed).", true);
        } else {
            flash("$rid updated. New cost: " . money($newCost, load_json(SET_F, [])['currency']) . '.');
        }
        go('?p=admin');

    case 'customers':
        view_customers(require_login('admin'));
        break;

    case 'customers_export':
        require_login('admin');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="customers.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['name', 'username', 'mobile', 'email', 'facebook', 'address', 'status', 'registered', 'requests', 'total_paid'], ',', '"', '');
        foreach (customer_rows() as $c) {
            fputcsv($out, [csv_safe($c['name']), csv_safe($c['username']), csv_safe($c['mobile'] ?? ''), csv_safe($c['email'] ?? ''),
                csv_safe($c['facebook'] ?? ''), csv_safe($c['address'] ?? ''), $c['_status'], $c['registered'] ?? '',
                $c['_requests'], number_format($c['_paid'], 2, '.', '')], ',', '"', '');
        }
        fclose($out);
        exit;

    case 'customer_status':
        $adm = require_login('admin');
        if (!$isPost) {
            go('?p=customers');
        }
        $target = (string) ($_POST['username'] ?? '');
        $action = (string) ($_POST['action'] ?? '');
        $done = locked(function () use ($target, $action, $adm) {
            $users = load_json(USERS_F, []);
            foreach ($users as &$x) {
                if ($x['username'] === $target && ($x['role'] ?? '') !== 'admin' && in_array($action, ['approve', 'block'], true)) {
                    $x['status'] = $action === 'approve' ? 'approved' : 'blocked';
                    unset($x);
                    save_json(USERS_F, $users);
                    audit($adm['username'], 'customer_' . $action, '', $target);
                    return true;
                }
            }
            return false;
        });
        $done ? flash($target . ($action === 'approve' ? ' is approved.' : ' is blocked.')) : flash('That account could not be updated.', true);
        go('?p=customers');

    case 'audit':
        view_audit(require_login('admin'));
        break;

    case 'admin_history':
        view_admin_history(require_login('admin'));
        break;

    case 'export':
        require_login('admin');
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="transactions.csv"');
        readfile(TX_F);
        exit;

    case 'settings':
        $u = require_login('admin');
        if ($isPost) {
            $bw = filter_var($_POST['bw'] ?? '', FILTER_VALIDATE_FLOAT);
            $color = filter_var($_POST['color'] ?? '', FILTER_VALIDATE_FLOAT);
            $code = trim((string) ($_POST['code'] ?? ''));
            $shipFee = filter_var($_POST['shipping_fee'] ?? '', FILTER_VALIDATE_FLOAT);
            $ip = is_array($_POST['item_price'] ?? null) ? $_POST['item_price'] : [];
            $imn = is_array($_POST['item_min'] ?? null) ? $_POST['item_min'] : [];
            $imx = is_array($_POST['item_max'] ?? null) ? $_POST['item_max'] : [];
            $items = [];
            $itemsOk = true;
            foreach (CATALOG as $k => $d) {
                $pv = filter_var($ip[$k] ?? '', FILTER_VALIDATE_FLOAT);
                $mn = filter_var($imn[$k] ?? '', FILTER_VALIDATE_INT);
                $mx = filter_var($imx[$k] ?? '', FILTER_VALIDATE_INT);
                if ($pv === false || $mn === false || $mx === false || $pv < 0 || $mn < 1 || $mx < $mn || $mx > 90) {
                    $itemsOk = false;
                    break;
                }
                $items[$k] = ['price' => (float) $pv, 'eta_min' => $mn, 'eta_max' => $mx];
            }
            if ($bw === false || $color === false || $bw < 0 || $color < 0 || strlen($code) < 4 || $shipFee === false || $shipFee < 0) {
                flash('Enter prices and a shipping fee of 0 or more, and an access code with 4+ characters.', true);
                go('?p=settings');
            }
            if (!$itemsOk) {
                flash('Check the item prices (0 or more) and estimated days (1-90, latest not earlier than earliest).', true);
                go('?p=settings');
            }
            locked(function () use ($bw, $color, $code, $items, $shipFee) {
                $st = load_json(SET_F, []);
                $st['prices'] = ['bw' => (float) $bw, 'color' => (float) $color];
                $st['items'] = $items;
                $st['shipping_fee'] = (float) $shipFee;
                $st['shop_code'] = $code;
                unset($st['valid_ids']);
                save_json(SET_F, $st);
            });
            flash('Settings saved.');
            go('?p=settings');
        }
        view_settings($u);
        break;
}
