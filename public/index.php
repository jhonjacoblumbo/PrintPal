<?php
declare(strict_types=1);
/*
 * PrintPal - printing management system (PHP 7.4+, no database).
 * Front controller: every page goes through here (?p=page).
 * Code lives in ../src (config, libraries, views, controllers).
 * Data lives in ../data (JSON + CSV), uploads in ../uploads.
 */
require __DIR__ . '/../src/bootstrap.php';

init_storage();
$p = (string) ($_GET['p'] ?? 'home');
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($isPost) {
    // An upload bigger than post_max_size arrives with empty $_POST and $_FILES.
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('That file is larger than this server allows. Use a smaller file, or raise upload_max_filesize and post_max_size (see README).', true);
        go('?p=dashboard');
    }
    if (!hash_equals((string) ($_SESSION['csrf'] ?? ''), (string) ($_POST['csrf'] ?? ''))) {
        flash('Your session expired. Please try again.', true);
        go('?p=home');
    }
}

$route = ROUTES[$p] ?? null;
if ($route === null) {
    http_response_code(404);
    layout('Not found', '<h1>Page not found</h1>', current_user());
    exit;
}
require SRC . '/controllers/' . $route . '.php';
