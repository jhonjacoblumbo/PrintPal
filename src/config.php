<?php
declare(strict_types=1);
/* Settings and constants: paths, limits, statuses, tarpaulin/photo catalog, route table. */

define('ROOT', dirname(__DIR__));
define('SRC', __DIR__);
define('DATA', ROOT . '/data');
define('UPLOADS', ROOT . '/uploads');
define('USERS_F', DATA . '/users.json');
define('REQS_F', DATA . '/requests.json');
define('SET_F', DATA . '/settings.json');
define('TX_F', DATA . '/transactions.csv');
define('AUDIT_F', DATA . '/audit.csv');
define('ATTEMPTS_F', DATA . '/attempts.json');
define('MAX_OPEN', 5);
define('TX_COLS', ['transaction_id', 'date', 'request_id', 'student', 'student_name',
    'file', 'pages', 'copies', 'type', 'amount', 'method', 'handled_by', 'item', 'shipping']);
define('ALLOWED_EXT', ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'jpg', 'jpeg', 'png', 'psd', 'ai', 'cdr']);
define('MAX_UPLOAD', 20 * 1024 * 1024);
define('TYPES', ['bw' => 'Black & white', 'color' => 'Colored']);
define('STATUSES', ['Pending', 'Processing', 'Completed']);
/*
 * Other print products. Prices and estimated days here are only the defaults:
 * the shop edits them under Settings (saved in data/settings.json).
 * unit: how the price is counted (sq ft for tarpaulin, otherwise per pack / piece / sheet).
 */
define('CATALOG_GROUPS', ['Tarpaulin', 'Photos & ID pictures', 'Cards & stickers']);
define('CATALOG', [
    'tarp' => ['label' => 'Tarpaulin', 'group' => 'Tarpaulin', 'unit' => 'sq ft', 'price' => 15.0, 'eta_min' => 3, 'eta_max' => 5,
        'hint' => 'Send your finished layout as PDF, JPG or PNG (PSD, AI and CDR also accepted). Big prints need a high-resolution file.'],
    'photo_1x1' => ['label' => '1x1 ID photo (pack of 12)', 'group' => 'Photos & ID pictures', 'unit' => 'pack', 'price' => 40.0, 'eta_min' => 1, 'eta_max' => 2,
        'hint' => 'Plain background, face clearly visible. Send the original photo, not a screenshot.'],
    'photo_2x2' => ['label' => '2x2 ID photo (pack of 8)', 'group' => 'Photos & ID pictures', 'unit' => 'pack', 'price' => 40.0, 'eta_min' => 1, 'eta_max' => 2,
        'hint' => 'Plain background, face clearly visible. Send the original photo, not a screenshot.'],
    'photo_passport' => ['label' => 'Passport size 35x45 mm (pack of 6)', 'group' => 'Photos & ID pictures', 'unit' => 'pack', 'price' => 60.0, 'eta_min' => 1, 'eta_max' => 2,
        'hint' => 'Plain white background, face clearly visible. Send the original photo.'],
    'photo_4r' => ['label' => '4R photo (4 x 6 in)', 'group' => 'Photos & ID pictures', 'unit' => 'pc', 'price' => 15.0, 'eta_min' => 1, 'eta_max' => 2,
        'hint' => 'Send the original, highest-quality photo. One file = one picture; add other pictures in the notes or send separate requests.'],
    'photo_5r' => ['label' => '5R photo (5 x 7 in)', 'group' => 'Photos & ID pictures', 'unit' => 'pc', 'price' => 25.0, 'eta_min' => 1, 'eta_max' => 2,
        'hint' => 'Send the original, highest-quality photo.'],
    'photo_8r' => ['label' => '8R photo (8 x 10 in)', 'group' => 'Photos & ID pictures', 'unit' => 'pc', 'price' => 45.0, 'eta_min' => 1, 'eta_max' => 2,
        'hint' => 'Send the original, highest-quality photo.'],
    'photo_a4' => ['label' => 'A4 photo (8.3 x 11.7 in)', 'group' => 'Photos & ID pictures', 'unit' => 'pc', 'price' => 60.0, 'eta_min' => 1, 'eta_max' => 2,
        'hint' => 'Send the original, highest-quality photo.'],
    'photocard' => ['label' => 'Photocard (2.5 x 3.5 in)', 'group' => 'Cards & stickers', 'unit' => 'pc', 'price' => 15.0, 'eta_min' => 2, 'eta_max' => 3,
        'hint' => 'Send your finished design (front, and back if two-sided, in one PDF).'],
    'sticker' => ['label' => 'Sticker sheet (A4, vinyl)', 'group' => 'Cards & stickers', 'unit' => 'sheet', 'price' => 50.0, 'eta_min' => 2, 'eta_max' => 3,
        'hint' => 'Send your finished sticker layout. Tell the shop in the notes if it needs cutting.'],
    'bizcard' => ['label' => 'Business card (pack of 100)', 'group' => 'Cards & stickers', 'unit' => 'pack', 'price' => 350.0, 'eta_min' => 2, 'eta_max' => 3,
        'hint' => 'Send your finished design (front, and back if two-sided, in one PDF).'],
]);
define('DEFAULT_SHIPPING', 60.0);
define('NEXT_STEP', [
    'Pending'    => ['Processing', 'Start processing'],
    'Processing' => ['Completed', 'Complete - cash received'],
]);

/* page => controller file in src/controllers */
define('ROUTES', [
    // Home, login, register and logout.
    'home' => 'auth',
    'login' => 'auth',
    'register' => 'auth',
    'logout' => 'auth',
    // Customer actions: new request form, submit, history.
    'dashboard' => 'customer',
    'submit' => 'customer',
    'history' => 'customer',
    // Shop actions: queue, status, adjust job, customers, activity, transactions, settings.
    'admin' => 'shop',
    'admin_status' => 'shop',
    'admin_adjust' => 'shop',
    'customers' => 'shop',
    'customers_export' => 'shop',
    'customer_status' => 'shop',
    'audit' => 'shop',
    'admin_history' => 'shop',
    'export' => 'shop',
    'settings' => 'shop',
    // Account page and password change.
    'account' => 'account',
    // Download of an uploaded file (shop staff, or the customer who owns it).
    'file' => 'download',
]);
