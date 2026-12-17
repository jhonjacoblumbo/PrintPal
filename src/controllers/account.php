<?php
declare(strict_types=1);
/* Account page and password change. */
defined('ROOT') or exit;
switch ($p) {
    case 'account':
        $u = require_login();
        if ($isPost) {
            $name = trim((string) ($_POST['name'] ?? ''));
            $new = (string) ($_POST['new'] ?? '');
            $current = (string) ($_POST['current'] ?? '');
            if ($name === '') {
                flash("Name can't be empty.", true);
                go('?p=account');
            }
            $fbVal = null;
            if ($u['role'] !== 'admin') {
                $name = (string) $u['name'];
            }
            if ($new !== '' && (!password_verify($current, $u['hash']) || strlen($new) < 6)) {
                flash('To change your password, enter your current password and a new one with 6+ characters.', true);
                go('?p=account');
            }
            locked(function () use ($u, $name, $new, $fbVal) {
                $users = load_json(USERS_F, []);
                foreach ($users as &$x) {
                    if ($x['username'] === $u['username']) {
                        $x['name'] = mb_substr($name, 0, 60);
                        if ($fbVal !== null) {
                            $x['facebook'] = $fbVal;
                        }
                        if ($new !== '') {
                            $x['hash'] = password_hash($new, PASSWORD_DEFAULT);
                        }
                    }
                }
                unset($x);
                save_json(USERS_F, $users);
            });
            flash('Account updated.');
            go('?p=account');
        }
        view_account($u);
        break;
}
