<?php
// Contact form handler: emails the inquiry to Megdana and answers with JSON.
declare(strict_types=1);

const TO_EMAIL   = 'yotova.stephanie@gmail.com';
const FROM_EMAIL = 'noreply@rstoyanov.com';
const MIN_SECONDS_ON_PAGE = 3;   // bots usually submit instantly
const RATE_LIMIT_SECONDS  = 60;  // one message per IP per minute

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function reply(int $code, bool $ok, string $message): void {
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    reply(405, false, 'Method not allowed');
}

// UTF-8 safe truncation; the server has no mbstring extension
function cut(string $value, int $max): string {
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $max, 'UTF-8');
    }
    return preg_match('/^.{0,' . $max . '}/us', $value, $m) ? $m[0] : substr($value, 0, $max);
}

// Plain single-line field, trimmed and length-limited (also blocks header injection)
function field(string $name, int $max): string {
    $value = trim((string)($_POST[$name] ?? ''));
    $value = str_replace(["\r", "\n"], ' ', $value);
    return cut($value, $max);
}

// Honeypot: real people never see or fill this field
if (!empty($_POST['website'])) {
    reply(200, true, 'OK');
}

$startedAt = (int)($_POST['ts'] ?? 0);
if ($startedAt > 0 && (time() - intdiv($startedAt, 1000)) < MIN_SECONDS_ON_PAGE) {
    reply(429, false, 'Too fast');
}

$name     = field('name', 100);
$business = field('business', 150);
$contact  = field('contact', 150);
$service  = field('service', 100);
$message  = cut(trim((string)($_POST['message'] ?? '')), 4000);

if ($name === '' || $contact === '') {
    reply(422, false, 'Missing required fields');
}

// Simple per-IP rate limit stored in the system temp folder
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$stamp = sys_get_temp_dir() . '/megdana_form_' . md5($ip);
if (is_file($stamp) && (time() - (int)filemtime($stamp)) < RATE_LIMIT_SECONDS) {
    reply(429, false, 'Rate limited');
}
@touch($stamp);

$subject = 'Запитване от сайта – ' . $name;
$body = "Име: {$name}\n"
      . "Бизнес: {$business}\n"
      . "Телефон/имейл: {$contact}\n"
      . "Интересува се от: {$service}\n\n"
      . "Съобщение:\n{$message}\n\n"
      . "---\nИзпратено от формата на megdana.rstoyanov.com\n";

$headers = [
    'From: Мегдана сайт <' . FROM_EMAIL . '>',
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
];
// Let Stef answer with one click when the visitor left an email address
if (filter_var($contact, FILTER_VALIDATE_EMAIL)) {
    $headers[] = 'Reply-To: ' . $contact;
}

$sent = mail(
    TO_EMAIL,
    '=?UTF-8?B?' . base64_encode($subject) . '?=',
    $body,
    implode("\r\n", $headers),
    '-f' . FROM_EMAIL
);

$sent ? reply(200, true, 'Sent') : reply(500, false, 'Mail failed');
