<?php
declare(strict_types=1);
/* Storage: JSON/CSV files, locking, audit log, login lockout. */
defined('ROOT') or exit;

function load_json(string $path, $default)
{
    if (!is_file($path)) {
        return $default;
    }
    $data = json_decode((string) file_get_contents($path), true);
    return $data === null ? $default : $data;
}

function save_json(string $path, $obj): void
{
    $tmp = $path . '.tmp';
    file_put_contents($tmp, json_encode($obj, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    rename($tmp, $path);
}

/** Run $fn while holding an exclusive lock so concurrent requests can't corrupt the files. */
function locked(callable $fn)
{
    $h = fopen(DATA . '/.lock', 'c');
    flock($h, LOCK_EX);
    try {
        return $fn();
    } finally {
        flock($h, LOCK_UN);
        fclose($h);
    }
}

function init_storage(): void
{
    foreach ([DATA, UPLOADS] as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        if (!is_file($dir . '/.htaccess')) {
            file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
        }
    }
    if (!is_file(USERS_F)) {
        save_json(USERS_F, [make_user('admin', 'Shop Admin', 'admin123', 'admin')]);
    }
    if (!is_file(REQS_F)) {
        save_json(REQS_F, []);
    }
    if (!is_file(SET_F)) {
        save_json(SET_F, ['prices' => ['bw' => 2.0, 'color' => 5.0], 'currency' => 'PHP', 'shop_code' => 'shop2026']);
    }
    if (!is_file(TX_F)) {
        $h = fopen(TX_F, 'w');
        fputcsv($h, TX_COLS, ',', '"', '');
        fclose($h);
    } else {
        $h = fopen(TX_F, 'r');
        $head = fgetcsv($h, 0, ',', '"', '');
        fclose($h);
        if ($head !== TX_COLS) {
            migrate_tx();
        }
    }
}

function read_csv_assoc(string $path): array
{
    if (!is_file($path)) {
        return [];
    }
    $rows = [];
    $h = fopen($path, 'r');
    $head = fgetcsv($h, 0, ',', '"', '');
    if (!$head) {
        fclose($h);
        return [];
    }
    while (($r = fgetcsv($h, 0, ',', '"', '')) !== false) {
        if ($r === [null]) {
            continue;
        }
        $r = array_slice(array_pad($r, count($head), ''), 0, count($head));
        $rows[] = array_combine($head, $r);
    }
    fclose($h);
    return $rows;
}

function read_tx(): array
{
    return read_csv_assoc(TX_F);
}

function migrate_tx(): void
{
    $rows = read_csv_assoc(TX_F);
    $h = fopen(TX_F, 'w');
    fputcsv($h, TX_COLS, ',', '"', '');
    foreach ($rows as $r) {
        $line = [];
        foreach (TX_COLS as $c) {
            $line[] = $r[$c] ?? '';
        }
        fputcsv($h, $line, ',', '"', '');
    }
    fclose($h);
}

function audit(string $who, string $action, string $rid, string $detail): void
{
    $isNew = !is_file(AUDIT_F);
    $h = fopen(AUDIT_F, 'a');
    if ($isNew) {
        fputcsv($h, ['time', 'user', 'action', 'request_id', 'detail'], ',', '"', '');
    }
    fputcsv($h, [date('Y-m-d H:i:s'), $who, $action, $rid, $detail], ',', '"', '');
    fclose($h);
}

function attempt_key(string $user): string
{
    return strtolower($user) . '|' . ($_SERVER['REMOTE_ADDR'] ?? '');
}

function lock_remaining(string $key): int
{
    $a = load_json(ATTEMPTS_F, []);
    return max(0, (int) ($a[$key]['until'] ?? 0) - time());
}

function record_fail(string $key): void
{
    locked(function () use ($key) {
        $a = load_json(ATTEMPTS_F, []);
        $now = time();
        $e = $a[$key] ?? ['n' => 0, 't' => $now, 'until' => 0];
        if ($now - (int) $e['t'] > 600) {
            $e = ['n' => 0, 't' => $now, 'until' => 0];
        }
        $e['n']++;
        if ($e['n'] >= 5) {
            $e = ['n' => 0, 't' => $now, 'until' => $now + 600];
        }
        $a[$key] = $e;
        save_json(ATTEMPTS_F, $a);
    });
}

function clear_fails(string $key): void
{
    locked(function () use ($key) {
        $a = load_json(ATTEMPTS_F, []);
        unset($a[$key]);
        save_json(ATTEMPTS_F, $a);
    });
}
