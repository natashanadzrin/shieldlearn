<?php
// Copy this file to config.php and put your own settings there.
// config.php holds the database password, so it must never be shared or committed.
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'shieldlearn',
        'user' => 'root',
        'pass' => '',
    ],
    // URL folder of the site. http://localhost/shieldlearn -> '/shieldlearn'
    // If you change it, also change the ErrorDocument lines in .htaccess.
    'base_path' => '/shieldlearn',
    'timezone'  => 'Asia/Kuala_Lumpur',
];
