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
$email    = field('email', 150);
$phone    = field('phone', 30);
$service  = field('service', 100);
$message  = cut(trim((string)($_POST['message'] ?? '')), 4000);

// Same rules as the browser check, with field-specific errors in Bulgarian
function fail(string $field, string $text): void {
    http_response_code(422);
    echo json_encode(['ok' => false, 'field' => $field, 'message' => $text], JSON_UNESCAPED_UNICODE);
    exit;
}
if (strlen($name) < 2) fail('name', 'Моля, напиши името си.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('email', 'Този имейл не изглежда правилен. Пример: ime@gmail.com');
if ($phone !== '' && !preg_match('/^\+?[\d\s()-]{7,20}$/', $phone)) fail('phone', 'Телефонът може да съдържа само цифри, интервали и +.');
if (preg_match_all('/[\p{L}\p{N}]+/u', $message) < 15) fail('message', 'Напиши поне 15 думи.');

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
      . "Имейл: {$email}\n"
      . "Телефон: " . ($phone !== '' ? $phone : '-') . "\n"
      . "Интересува се от: {$service}\n\n"
      . "Съобщение:\n{$message}\n\n"
      . "---\nИзпратено от формата на megdana.rstoyanov.com\n";

// From must stay our own address: sending "from" the visitor's mailbox would fail
// SPF/DMARC checks and land in spam. The visitor's name is shown as the sender name
// and Reply-To points to their email, so "Reply" in Gmail goes straight to them.
$fromName = '=?UTF-8?B?' . base64_encode($name . ' (сайт Мегдана)') . '?=';
$headers = [
    'From: ' . $fromName . ' <' . FROM_EMAIL . '>',
    'Reply-To: ' . $email,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
];

$sent = mail(
    TO_EMAIL,
    '=?UTF-8?B?' . base64_encode($subject) . '?=',
    $body,
    implode("\r\n", $headers),
    '-f' . FROM_EMAIL
);

if (!$sent) {
    reply(500, false, 'Mail failed');
}

sendConfirmation($name, $business, $email, $phone, $service, $message);
reply(200, true, 'Sent');

// Confirmation to the visitor: a copy of what they sent plus a friendly note.
// Links in their message are masked so the form can't be used to mail spam links to others.
function sendConfirmation(string $name, string $business, string $email, string $phone, string $service, string $message): void {
    $safeMessage = preg_replace('~(https?://|www\.)\S+~iu', '[линк]', $message);
    $rows = [
        'Име'          => $name,
        'Бизнес'       => $business !== '' ? $business : '-',
        'Имейл'        => $email,
        'Телефон'      => $phone !== '' ? $phone : '-',
        'Интересува те' => $service,
    ];
    $links = [
        'YouTube'   => 'https://www.youtube.com/@sem.stoyanovi21',
        'Facebook'  => 'https://www.facebook.com/sem.stoyanovi21',
        'Instagram' => 'https://www.instagram.com/sem.stoyanovi21',
        'TikTok'    => 'https://www.tiktok.com/@sem.stoyanovi21',
    ];

    $text = "Здравей, {$name}!\n\n"
          . "Щом четеш това писмо, значи и ние сме получили твоето. Хаберът ти стигна до мегдана и вече го четем.\n"
          . "Скоро ще ти пишем лично.\n\n"
          . "Ето какво ни написа:\n";
    foreach ($rows as $label => $value) {
        $text .= "{$label}: {$value}\n";
    }
    $text .= "Съобщение:\n{$safeMessage}\n\n"
           . "А ако междувременно ти доскучае, пусни си някое наше видео в YouTube или в другите ни мрежи. Обещаваме, че е по-забавно от чакането на имейл:\n";
    foreach ($links as $label => $url) {
        $text .= "{$label}: {$url}\n";
    }
    $text .= "\nПоздрави от мегдана,\nСтеф и Роб\nМегдана · гр. Червен бряг\nСтеф: +359 87 648 7807 · Роб: +359 87 625 0111\n";

    $e = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
    $rowsHtml = '';
    foreach ($rows as $label => $value) {
        $rowsHtml .= '<tr><td style="padding:6px 12px 6px 0;color:#c76b4a;font-weight:bold;white-space:nowrap;vertical-align:top">'
                   . $e($label) . '</td><td style="padding:6px 0">' . $e($value) . '</td></tr>';
    }
    $linksHtml = [];
    foreach ($links as $label => $url) {
        $linksHtml[] = '<a href="' . $e($url) . '" style="color:#540a42;font-weight:bold">' . $e($label) . '</a>';
    }
    $html = '<!DOCTYPE html><html lang="bg"><body style="margin:0;background:#f3e8d5;font-family:Arial,sans-serif;color:#540a42">'
          . '<div style="max-width:560px;margin:0 auto;padding:24px">'
          . '<div style="background:#540a42;color:#fff2f5;border-radius:16px 16px 0 0;padding:20px 24px;font-size:20px;font-weight:bold">МЕГДАНА</div>'
          . '<div style="background:#fff2f5;border-radius:0 0 16px 16px;padding:24px;line-height:1.6">'
          . '<p style="margin:0 0 12px;font-size:18px"><b>Здравей, ' . $e($name) . '!</b></p>'
          . '<p style="margin:0 0 12px">Щом четеш това писмо, значи и ние сме получили твоето. Хаберът ти стигна до мегдана и вече го четем.</p>'
          . '<p style="margin:0 0 20px">Скоро ще ти пишем лично.</p>'
          . '<p style="margin:0 0 8px;font-weight:bold">Ето какво ни написа:</p>'
          . '<table style="border-collapse:collapse;margin-bottom:8px">' . $rowsHtml . '</table>'
          . '<div style="background:#f3e8d5;border-radius:12px;padding:12px 16px;margin-bottom:20px;white-space:pre-line">' . $e($safeMessage) . '</div>'
          . '<p style="margin:0 0 8px">А ако междувременно ти доскучае, пусни си някое наше видео в YouTube или в другите ни мрежи. Обещаваме, че е по-забавно от чакането на имейл:</p>'
          . '<p style="margin:0 0 20px">' . implode(' &nbsp;·&nbsp; ', $linksHtml) . '</p>'
          . '<p style="margin:0">Поздрави от мегдана,<br><b>Стеф и Роб</b><br>'
          . '<span style="color:#c76b4a">Мегдана · гр. Червен бряг<br>Стеф: +359 87 648 7807 · Роб: +359 87 625 0111</span></p>'
          . '</div></div></body></html>';

    $boundary = 'megdana_' . bin2hex(random_bytes(8));
    $body = "--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
          . chunk_split(base64_encode($text))
          . "--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
          . chunk_split(base64_encode($html))
          . "--{$boundary}--\r\n";

    $headers = [
        'From: =?UTF-8?B?' . base64_encode('Мегдана') . '?= <' . FROM_EMAIL . '>',
        'Reply-To: ' . TO_EMAIL,   // replies to the confirmation reach Stef
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        'Auto-Submitted: auto-replied',
    ];
    // A failed confirmation must not turn a delivered inquiry into an error
    @mail(
        $email,
        '=?UTF-8?B?' . base64_encode('Получихме хабер от теб, ' . $name . '!') . '?=',
        $body,
        implode("\r\n", $headers),
        '-f' . FROM_EMAIL
    );
}
