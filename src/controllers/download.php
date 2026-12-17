<?php
declare(strict_types=1);
/* Download of an uploaded file (shop staff, or the customer who owns it). */
defined('ROOT') or exit;
switch ($p) {
    case 'file':
        $u = require_login();
        $id = (string) ($_GET['id'] ?? '');
        $req = null;
        foreach (load_json(REQS_F, []) as $r) {
            if ($r['id'] === $id) {
                $req = $r;
            }
        }
        $path = $req ? UPLOADS . '/' . basename($req['stored']) : '';
        if (!$req || !is_file($path) || ($u['role'] !== 'admin' && $req['student'] !== $u['username'])) {
            http_response_code(404);
            layout('Not found', '<h1>File not found</h1>', $u);
            break;
        }
        $safe = preg_replace('/[^\w. \-]/', '_', $req['filename']);
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $safe . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
}
