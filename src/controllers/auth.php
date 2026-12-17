<?php
declare(strict_types=1);
/* Home, login, register and logout. */
defined('ROOT') or exit;
switch ($p) {
    case 'home':
        $u = current_user();
        if ($u) {
            go(home_for($u));
        }
        view_landing();
        break;

    case 'login':
        $as = portal();
        if ($isPost) {
            $loginName = trim((string) ($_POST['username'] ?? ''));
            $key = attempt_key($loginName);
            $wait = lock_remaining($key);
            if ($wait > 0) {
                flash('Too many failed attempts. Try again in ' . (int) ceil($wait / 60) . ' minute(s).', true);
                go('?p=login&as=' . $as);
            }
            $u = find_user($loginName);
            if ($u && password_verify((string) ($_POST['password'] ?? ''), $u['hash'])) {
                if ($u['role'] !== ($as === 'shop' ? 'admin' : 'student')) {
                    flash($as === 'shop' ? 'That is a customer account. Use the customer login.' : 'That is a shop account. Use the shop login.', true);
                    go('?p=login&as=' . $as);
                }
                if (user_status($u) === 'blocked') {
                    flash('This account has been blocked. Please contact the shop.', true);
                    go('?p=login&as=' . $as);
                }
                clear_fails($key);
                session_regenerate_id(true);
                $_SESSION['u'] = $u['username'];
                go(home_for($u));
            }
            record_fail($key);
            flash('Wrong username or password. Check both and try again.', true);
            go('?p=login&as=' . $as);
        }
        view_login($as);
        break;

    case 'register':
        $as = portal();
        if ($isPost) {
            $back = '?p=register&as=' . $as;
            $uname = trim((string) ($_POST['username'] ?? ''));
            $name = trim((string) ($_POST['name'] ?? ''));
            $pw = (string) ($_POST['password'] ?? '');
            if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $uname)) {
                flash('Use a 3-20 character username (letters, numbers, underscore).', true);
                go($back);
            }
            if (mb_strlen($name) < 3 || strlen($pw) < 6) {
                flash('Enter your full name and a password of 6+ characters.', true);
                go($back);
            }
            $extra = [];
            if ($as === 'shop') {
                if (!hash_equals(shop_code(), trim((string) ($_POST['code'] ?? '')))) {
                    flash('That shop access code is not correct. Ask the shop admin for it.', true);
                    go($back);
                }
            } else {
                $mobile = normalize_mobile((string) ($_POST['mobile'] ?? ''));
                $email = strtolower(trim((string) ($_POST['email'] ?? '')));
                $fb = normalize_facebook((string) ($_POST['facebook'] ?? ''));
                $addr = trim((string) ($_POST['address'] ?? ''));
                if ($mobile === null) {
                    flash('Enter a valid Philippine mobile number, for example 09123456789.', true);
                    go($back);
                }
                if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
                    flash('Enter a valid email address.', true);
                    go($back);
                }
                if ($fb === null) {
                    flash('Enter your Facebook profile link (facebook.com/yourname) or your profile name.', true);
                    go($back);
                }
                if (mb_strlen($addr) < 8) {
                    flash('Enter your home address (barangay, town / city).', true);
                    go($back);
                }
                if (empty($_POST['agree'])) {
                    flash('Please confirm that your details are true.', true);
                    go($back);
                }
                $extra = ['mobile' => $mobile, 'email' => $email, 'facebook' => $fb,
                    'address' => mb_substr($addr, 0, 150), 'status' => 'pending', 'registered' => date('Y-m-d H:i')];
            }
            $role = $as === 'shop' ? 'admin' : 'student';
            $dup = locked(function () use ($uname, $name, $pw, $role, $extra) {
                $users = load_json(USERS_F, []);
                foreach ($users as $x) {
                    if (strcasecmp($x['username'], $uname) === 0) {
                        return 'username';
                    }
                    if ($extra) {
                        if (($x['mobile'] ?? null) === $extra['mobile']) {
                            return 'mobile';
                        }
                        if (isset($x['email']) && strcasecmp((string) $x['email'], $extra['email']) === 0) {
                            return 'email';
                        }
                        if (isset($x['facebook']) && strcasecmp((string) $x['facebook'], $extra['facebook']) === 0) {
                            return 'facebook';
                        }
                    }
                }
                $users[] = array_merge(make_user($uname, mb_substr($name, 0, 60), $pw, $role), $extra);
                save_json(USERS_F, $users);
                return '';
            });
            if ($dup !== '') {
                $msgs = ['username' => 'That username is taken. Try another.',
                    'mobile' => 'That mobile number is already registered. Log in instead, or contact the shop.',
                    'email' => 'That email address is already registered. Log in instead, or contact the shop.',
                    'facebook' => 'That Facebook account is already registered. Log in instead, or contact the shop.'];
                flash($msgs[$dup], true);
                go($back);
            }
            if ($as === 'shop') {
                audit($uname, 'staff_registered', '', 'new shop account');
                flash('Account created. Log in to continue.');
            } else {
                audit($uname, 'registered', '', 'customer awaiting approval');
                flash('Account created. Log in now; the shop will review your account before you can send print requests.');
            }
            go('?p=login&as=' . $as);
        }
        view_register($as);
        break;

    case 'logout':
        $_SESSION = [];
        session_destroy();
        go('?p=home');
}
