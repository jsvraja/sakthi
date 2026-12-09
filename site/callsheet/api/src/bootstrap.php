<?php
declare(strict_types=1);

namespace App;

require __DIR__ . '/Http.php';
require __DIR__ . '/Db.php';
require __DIR__ . '/Auth.php';
require __DIR__ . '/Sync.php';

function config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $file = getenv('CALLSHEET_CONFIG') ?: __DIR__ . '/../config.php';
        if (!is_file($file)) {
            Http::json(['error' => 'config_missing'], 500);
        }
        $cfg = require $file;
    }
    return $cfg;
}

function now_ms(): int
{
    return (int) floor(microtime(true) * 1000);
}

function uuid(): string
{
    $b = random_bytes(16);
    $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
    $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
}

function normalize_phone(?string $phone): string
{
    $d = preg_replace('/\D+/', '', (string) $phone);
    // Indian numbers: keep the last 10 digits (drops +91 / 0 prefixes)
    return strlen($d) > 10 ? substr($d, -10) : $d;
}

/** Setup check that names the problem without showing passwords. */
function health(): array
{
    $out = ['ok' => false, 'php' => PHP_VERSION, 'time' => now_ms()];
    if (!extension_loaded('pdo_mysql') && !extension_loaded('pdo_sqlite')) {
        return $out + ['error' => 'pdo_mysql_missing'];
    }
    $c = config();
    if (str_contains((string) ($c['db_dsn'] ?? ''), 'YOURUSER') || ($c['db_pass'] ?? '') === 'CHANGE_ME') {
        return $out + ['error' => 'config_not_filled', 'hint' => 'Edit api/config.php: db_dsn, db_user, db_pass'];
    }
    try {
        Db::pdo();
    } catch (\Throwable $e) {
        $msg = $e->getMessage();
        $hint = match (true) {
            str_contains($msg, 'Access denied') => 'Wrong db_user or db_pass, or the user is not added to this database',
            str_contains($msg, 'Unknown database') => 'Wrong database name in db_dsn',
            default => 'Cannot reach MySQL: ' . preg_replace('/\s+/', ' ', substr($msg, 0, 160)),
        };
        return $out + ['error' => 'db_connect_failed', 'hint' => $hint];
    }
    $missing = [];
    foreach (['users', 'projects', 'members', 'locations', 'scenes', 'shoot_days', 'call_sheets', 'responses'] as $t) {
        try {
            Db::one("SELECT 1 FROM $t LIMIT 1");
        } catch (\Throwable) {
            $missing[] = $t;
        }
    }
    if ($missing) {
        return $out + ['error' => 'tables_missing', 'hint' => 'Import api/schema/mysql.sql in phpMyAdmin', 'missing' => $missing];
    }
    return ['ok' => true, 'php' => PHP_VERSION, 'time' => now_ms()];
}

function run(): void
{
    Http::cors(config()['cors_origins'] ?? []);
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $path = Http::path();

    try {
        if ($method === 'GET' && $path === '/health') {
            Http::json(health());
        }
        if ($method === 'POST' && $path === '/auth/login') {
            Http::json(Auth::login(Http::body()));
        }
        $user = Auth::requireUser();
        if ($method === 'GET' && $path === '/me') {
            Http::json(['user' => Auth::publicUser($user)]);
        }
        if ($method === 'POST' && $path === '/me') {
            Http::json(['user' => Auth::updateMe($user, Http::body())]);
        }
        if ($method === 'POST' && $path === '/sync') {
            Http::json(Sync::handle($user, Http::body()));
        }
        if ($method === 'POST' && preg_match('#^/members/([0-9a-f-]{36})/reset-pin$#', $path, $m)) {
            Http::json(Auth::resetMemberPin($user, $m[1]));
        }
        Http::json(['error' => 'not_found'], 404);
    } catch (HttpError $e) {
        Http::json(['error' => $e->getMessage()], $e->status);
    } catch (\Throwable $e) {
        error_log('[callsheet] ' . $e);
        Http::json(['error' => 'server_error'], 500);
    }
}
