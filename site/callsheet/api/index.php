<?php
// Front controller.
// Works in two layouts:
//  - api/src next to this file (File Manager upload, no SSH): public_html/.../api/{index.php,src/}
//  - api/public linked into the site with src one level up (SSH symlink setup)
$boot = is_file(__DIR__ . '/src/bootstrap.php') ? __DIR__ . '/src/bootstrap.php' : __DIR__ . '/../src/bootstrap.php';
require $boot;
App\run();
