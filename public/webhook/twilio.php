<?php
declare(strict_types=1);

function twilio_exit(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    echo $message;
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    twilio_exit(405, 'method not allowed');
}
// Explicit activation; do not use host/proxy headers to reconstruct the signed URL.
$token = trim((string) getenv('TWILIO_AUTH_TOKEN'));
$account = trim((string) getenv('TWILIO_ACCOUNT_SID'));
$sender = trim((string) getenv('TWILIO_WHATSAPP_FROM'));
$url = trim((string) getenv('TWILIO_WEBHOOK_URL'));
if (getenv('TWILIO_BOT_ENABLED') !== '1' || $token === '' || $account === '' || $sender === '' || !str_starts_with($url, 'https://')) {
    twilio_exit(503, 'Twilio bot is not configured');
}
if (strlen((string) ($_SERVER['QUERY_STRING'] ?? '')) > 0) twilio_exit(400, 'query not supported');
if (!str_starts_with(strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? '')), 'application/x-www-form-urlencoded')) {
    twilio_exit(415, 'form data required');
}
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 32768) twilio_exit(413, 'request too large');
foreach ($_POST as $value) {
    if (!is_string($value)) twilio_exit(400, 'invalid parameters');
}
require dirname(__DIR__, 2) . '/vendor/autoload.php';
$validator = new Twilio\Security\RequestValidator($token);
if (!$validator->validate((string) ($_SERVER['HTTP_X_TWILIO_SIGNATURE'] ?? ''), $url, $_POST)) {
    twilio_exit(401, 'invalid signature');
}
if (!hash_equals($account, (string) ($_POST['AccountSid'] ?? '')) || !hash_equals($sender, (string) ($_POST['To'] ?? ''))) {
    twilio_exit(403, 'unexpected account or sender');
}
$from = (string) ($_POST['From'] ?? '');
$sid = (string) ($_POST['MessageSid'] ?? '');
if (!preg_match('/^whatsapp:\+[1-9][0-9]{7,14}$/D', $from) || !preg_match('/^(SM|MM)[a-fA-F0-9]{32}$/D', $sid)) {
    twilio_exit(400, 'invalid WhatsApp message');
}
require dirname(__DIR__, 2) . '/src/bootstrap.php';
require ROOT . '/src/whatsapp_sales.php';
require ROOT . '/src/twilio_sales.php';
try {
    $reply = twilio_sales_process($from, $sid, mb_substr(trim((string) ($_POST['Body'] ?? '')), 0, 2000, 'UTF-8'));
    $response = new Twilio\TwiML\MessagingResponse();
    if ($reply !== '') $response->message($reply); // Mensaje vacío = no responder a un hilo bloqueado.
    header('Content-Type: text/xml; charset=utf-8');
    echo $response;
} catch (Throwable $e) {
    error_log('MyTeacher Twilio bot: processing failed');
    twilio_exit(503, 'please retry');
}
