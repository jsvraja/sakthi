<?php
// Contact form handler for sakthivelraja.com.
// The destination address stays on the server and is never shown on the page.
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$TO_EMAIL   = 'jsvking@gmail.com';
$FROM_EMAIL = 'noreply@sakthivelraja.com';
$MAX_PER_HOUR = 5;

function reply($ok, $msg, $code = 200) {
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'message' => $msg]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(false, 'Method not allowed', 405);

// Honeypot: real people never fill this hidden field.
if (!empty($_POST['website'])) reply(true, 'Thanks!');

// Bots submit instantly; people take a few seconds.
$started = isset($_POST['t']) ? (int)$_POST['t'] : 0;
if ($started <= 0 || (time() * 1000 - $started) < 2000) reply(false, 'Please wait a second and press Send again.', 400);

$name    = trim(str_replace(["\r", "\n"], ' ', $_POST['name'] ?? ''));
$email   = trim($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($name === '' || mb_strlen($name) > 100) reply(false, 'Please enter your name.', 400);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email)) reply(false, 'This email doesn\'t look right (example: name@gmail.com).', 400);
if ($message === '') reply(false, 'Please type your message.', 400);
if (mb_strlen($message) > 5000) reply(false, 'Message is too long (max 5000 characters).', 400);
if (preg_match_all('#https?://#i', $message) > 3) reply(false, 'Too many links in the message.', 400);

// Simple per-IP rate limit.
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rlFile = sys_get_temp_dir() . '/sr_contact_' . md5($ip);
$hits = [];
if (is_file($rlFile)) $hits = array_filter(explode(',', (string)@file_get_contents($rlFile)), function ($t) { return (int)$t > time() - 3600; });
if (count($hits) >= $MAX_PER_HOUR) reply(false, 'Too many messages. Please try later.', 429);
$hits[] = time();
@file_put_contents($rlFile, implode(',', $hits));

$subject = '=?UTF-8?B?' . base64_encode('Portfolio contact: ' . $name) . '?=';
$body = "Name: $name\nEmail: $email\nIP: $ip\n\n$message\n";
$headers = [
    'From: Sakthivel Raja Portfolio <' . $FROM_EMAIL . '>',
    'Reply-To: ' . $email,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
];

if (mail($TO_EMAIL, $subject, $body, implode("\r\n", $headers), '-f' . $FROM_EMAIL)) {
    reply(true, 'Thanks! Your message has been sent.');
}
reply(false, 'Could not send right now. Please try again later.', 500);
