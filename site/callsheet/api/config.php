<?php
// Copy this file to config.php and fill in your values. Never commit config.php.
return [
    // MySQL on Square Brothers (create the database + user in DirectAdmin > MySQL Management)
    'db_dsn'  => 'mysql:host=localhost;dbname=sakthivelraja_callsheet;charset=utf8mb4',
    'db_user' => 'sakthivelraja_callsheet',
    'db_pass' => 'EFsqha9sWC55YZTcG7qr',
    // Long random string. Generate with: php -r "echo bin2hex(random_bytes(32));"
    'secret'  => 'a2937e0423b7aa2b6615c23890323e158bcea2bd72b6e545d3f4e97e658dbe45',
    // Login stays valid for this many days
    'token_days' => 90,
    // Web app address, used for links (no trailing slash)
    'app_url' => 'https://callsheet.sakthivelraja.ai',
    // Allowed browser origins for the API (same domain needs nothing here)
    'cors_origins' => [],
];
