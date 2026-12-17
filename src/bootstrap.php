<?php
declare(strict_types=1);
/* Loads everything PrintPal needs. Included by public/index.php. */

session_start();
date_default_timezone_set('Asia/Manila');

require __DIR__ . '/config.php';
foreach (['storage', 'pricing', 'helpers', 'accounts'] as $lib) {
    require SRC . '/' . $lib . '.php';
}
foreach (['layout', 'requests', 'public', 'customer', 'shop', 'account'] as $view) {
    require SRC . '/views/' . $view . '.php';
}
