<?php
declare(strict_types=1);
/* Customer actions: new request form, submit, history. */
defined('ROOT') or exit;
switch ($p) {
    case 'dashboard':
        view_dashboard(require_login('student'));
        break;

    case 'submit':
        $u = require_login('student');
        if (!$isPost) {
            go('?p=dashboard');
        }
        if (user_status($u) !== 'approved') {
            flash("Your account needs the shop's approval before you can send print requests.", true);
            go('?p=dashboard');
        }
        $kind = (string) ($_POST['kind'] ?? 'doc');
        $cat = catalog();
        if ($kind === 'doc') {
            $spec = 'All pages';
            if ((string) ($_POST['scope'] ?? 'all') === 'range') {
                $pr = parse_page_range((string) ($_POST['range'] ?? ''));
                $pages = $pr ? $pr[0] : false;
                $spec = $pr ? 'Pages ' . $pr[1] : '';
            } else {
                $pages = filter_var($_POST['total'] ?? '', FILTER_VALIDATE_INT);
            }
            $copies = filter_var($_POST['copies'] ?? '', FILTER_VALIDATE_INT);
            $type = (string) ($_POST['type'] ?? '');
            if ($pages === false || $copies === false || $pages < 1 || $pages > 1000 || $copies < 1 || $copies > 100 || !isset(TYPES[$type])) {
                flash('Check the pages (for example 1-5, 8), copies (1-100) and printing type.', true);
                go('?p=dashboard');
            }
            $job = ['kind' => 'doc', 'pages' => $pages, 'copies' => $copies, 'type' => $type, 'page_spec' => $spec];
        } elseif (isset($cat[$kind])) {
            $qty = filter_var($_POST['qty'] ?? '', FILTER_VALIDATE_INT);
            $w = 0.0;
            $h = 0.0;
            $maxQty = $kind === 'tarp' ? 50 : 500;
            if ($kind === 'tarp') {
                $w = (float) filter_var($_POST['width'] ?? '', FILTER_VALIDATE_FLOAT);
                $h = (float) filter_var($_POST['height'] ?? '', FILTER_VALIDATE_FLOAT);
                if ($w < 0.5 || $h < 0.5 || $w > 50 || $h > 50 || $w * $h > 500) {
                    flash('Enter a tarpaulin size from 0.5 to 50 ft per side (up to 500 sq ft each).', true);
                    go('?p=dashboard');
                }
            }
            if ($qty === false || $qty < 1 || $qty > $maxQty) {
                flash("Enter a quantity from 1 to $maxQty.", true);
                go('?p=dashboard');
            }
            $job = ['kind' => $kind, 'item_label' => $cat[$kind]['label'], 'width' => $w, 'height' => $h, 'qty' => $qty,
                'pages' => 1, 'copies' => $qty, 'type' => '', 'page_spec' => ''];
        } else {
            flash('Choose what you want to print.', true);
            go('?p=dashboard');
        }
        $ful = (string) ($_POST['fulfillment'] ?? 'pickup') === 'delivery' ? 'delivery' : 'pickup';
        $shipTo = '';
        $shipMobile = '';
        if ($ful === 'delivery') {
            $shipTo = trim((string) ($_POST['ship_to'] ?? ''));
            $shipMobile = (string) normalize_mobile((string) ($_POST['ship_mobile'] ?? ''));
            if (mb_strlen($shipTo) < 8 || $shipMobile === '') {
                flash('For delivery, enter your full delivery address and a valid mobile number (for example 09123456789).', true);
                go('?p=dashboard');
            }
            $shipTo = mb_substr($shipTo, 0, 200);
        }
        $f = $_FILES['file'] ?? null;
        $ext = $f ? strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION)) : '';
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || !in_array($ext, ALLOWED_EXT, true) || $f['size'] > MAX_UPLOAD) {
            flash('Upload a PDF, Word, PowerPoint, text, image or design file (PSD, AI, CDR) under 20 MB.', true);
            go('?p=dashboard');
        }
        $rid = locked(function () use ($u, $f, $ext, $job, $ful, $shipTo, $shipMobile) {
            $prices = load_json(SET_F, [])['prices'];
            $open = 0;
            foreach (load_json(REQS_F, []) as $x) {
                if ($x['student'] === $u['username'] && $x['status'] !== 'Completed') {
                    $open++;
                }
            }
            if ($open >= MAX_OPEN) {
                return 'LIMIT';
            }
            $rid = 'PP-' . strtoupper(bin2hex(random_bytes(4)));
            $stored = $rid . '.' . $ext;
            if (!move_uploaded_file($f['tmp_name'], UPLOADS . '/' . $stored)) {
                return null;
            }
            $now = date('Y-m-d H:i');
            $cat = catalog();
            if ($job['kind'] === 'doc') {
                $sub = calc_cost((int) $job['pages'], (int) $job['copies'], (string) $job['type'], $prices);
            } else {
                $sub = calc_item_cost($job['kind'], (float) $job['width'], (float) $job['height'], (int) $job['qty'], $cat);
            }
            $ship = $ful === 'delivery' ? shipping_fee() : 0.0;
            $rec = array_merge(['id' => $rid, 'student' => $u['username'], 'student_name' => $u['name'],
                'filename' => basename((string) $f['name']), 'stored' => $stored], $job, [
                'notes' => mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 200),
                'fulfillment' => $ful, 'ship_to' => $shipTo, 'ship_mobile' => $shipMobile,
                'subtotal' => $sub, 'shipping' => $ship, 'cost' => round($sub + $ship, 2),
                'status' => 'Pending', 'created' => $now, 'updated' => $now]);
            if ($job['kind'] !== 'doc') {
                $it = $cat[$job['kind']];
                $rec['eta_from'] = date('Y-m-d', strtotime('+' . $it['eta_min'] . ' days'));
                $rec['eta_to'] = date('Y-m-d', strtotime('+' . $it['eta_max'] . ' days'));
            }
            $reqs = load_json(REQS_F, []);
            $reqs[] = $rec;
            save_json(REQS_F, $reqs);
            return $rid;
        });
        if ($rid === 'LIMIT') {
            flash('You already have ' . MAX_OPEN . ' open requests. Wait until some are completed, then submit again.', true);
        } elseif ($rid === null) {
            flash('The file could not be saved. Check that the uploads folder is writable.', true);
        } else {
            $msg = "Request $rid submitted. Track its status below.";
            if ($kind !== 'doc') {
                $msg .= ' Estimated ready: ' . eta_label(date('Y-m-d', strtotime('+' . $cat[$kind]['eta_min'] . ' days')), date('Y-m-d', strtotime('+' . $cat[$kind]['eta_max'] . ' days'))) . '.';
            }
            flash($msg);
        }
        go('?p=dashboard');

    case 'history':
        view_history(require_login('student'));
        break;
}
