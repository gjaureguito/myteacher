<?php
declare(strict_types=1);

$file = dirname(__DIR__) . '/storage/twilio-test-' . bin2hex(random_bytes(6)) . '.sqlite';
putenv('DB_DRIVER=sqlite');
putenv('SQLITE_PATH=' . $file);
putenv('APP_URL=https://myteacher.com.ar');
register_shutdown_function(static function () use ($file) {
    foreach ([$file, $file . '-wal', $file . '-shm'] as $path) if (is_file($path)) @unlink($path);
});
require dirname(__DIR__) . '/src/bootstrap.php';
require ROOT . '/vendor/autoload.php';
require ROOT . '/src/whatsapp_sales.php';
require ROOT . '/src/twilio_sales.php';
function check(bool $condition, string $label): void {
    if (!$condition) throw new RuntimeException($label);
}
$validator = new Twilio\Security\RequestValidator('test-secret');
$url = 'https://myteacher.com.ar/webhook/twilio.php';
$params = ['Body'=>'hola', 'From'=>'whatsapp:+5491112345678', 'ExtraNewParameter'=>'value'];
ksort($params);
$signed = $url;
foreach ($params as $key=>$value) $signed .= $key . $value;
$signature = base64_encode(hash_hmac('sha1', $signed, 'test-secret', true));
check($validator->validate($signature, $url, $params), 'Valid signed request rejected');
check(!$validator->validate($signature, $url . '/changed', $params), 'URL tampering accepted');
$params['Body'] = 'changed';
check(!$validator->validate($signature, $url, $params), 'Message tampering accepted');
putenv('WHATSAPP_SALES_AI_ENABLED=0');
putenv('WHATSAPP_SALES_AI_ENABLED=0');
check(str_contains(twilio_sales_reply('1'), 'register.php'), 'Registration menu');
check(str_contains(twilio_sales_reply('2'), 'recarga'), 'Dialogue offer');
check(str_contains(twilio_sales_reply('3'), 'nivel'), 'Levels menu');
check(str_contains(twilio_sales_reply('4'), 'Martín'), 'Teacher menu');
check(str_contains(twilio_sales_reply('5'), 'Martín'), 'Lesson details');
check(str_contains(twilio_sales_reply('en que consiste el servicio'), 'profesor virtual'), 'Service intent');
check(str_contains(twilio_sales_reply('hola'), 'Asistente de Ventas'), 'Assistant name');
check(str_contains(twilio_sales_reply('STOP'), 'no inicia promociones'), 'Stop response');
foreach (['1','2','3','4','5','hola','demo','biblioteca','library.php','qué incluye','no tengo tiempo'] as $question) {
    $answer = twilio_sales_reply($question);
    check(!preg_match('/library\.php|biblioteca|autoestudio|estudio autónomo/iu', $answer), 'Unrelated product in reply');
}
check(!preg_match('/library\.php|biblioteca|autoestudio/iu', myteacher_sales_catalog(true)), 'No unrelated product in AI catalog');
check(str_contains(myteacher_sales_catalog(true), '$15.000 ARS'), 'Enabled price');
check(str_contains(myteacher_sales_catalog(true), '/dialogue-checkout.php'), 'Enabled checkout');
$matched = null;
twilio_sales_reply('precio', $matched);
check($matched === true, 'Verified reply must bypass AI');
twilio_sales_reply('xyz abc', $matched);
check($matched === false, 'Unknown question may use AI');
$from = 'whatsapp:+5491112345678';
$sid = 'SM' . str_repeat('1', 32);
$reply = twilio_sales_process($from, $sid, 'hola');
check(str_contains($reply, '/privacy.php'), 'First response privacy notice');
check(twilio_sales_process($from, $sid, 'hola') === $reply, 'Retry response changed');
check((int) q_val('SELECT COUNT(*) FROM whatsapp_messages') === 2, 'Retry duplicated history');
$reply2 = twilio_sales_process($from, 'SM' . str_repeat('2', 32), '4');
check(!str_contains($reply2, '/privacy.php'), 'Privacy notice repeated');
$xml = new Twilio\TwiML\MessagingResponse();
$xml->message('Demo < & >');
check(str_contains((string) $xml, '&lt;'), 'TwiML escaping');
db()->exec("CREATE TRIGGER fail_outgoing BEFORE INSERT ON whatsapp_messages WHEN NEW.direction='out' BEGIN SELECT RAISE(ABORT, 'test failure'); END");
$before = (int) q_val('SELECT COUNT(*) FROM whatsapp_messages');
try {
    twilio_sales_process($from, 'SM' . str_repeat('3', 32), '2');
    throw new RuntimeException('Expected write failure');
} catch (PDOException $e) { /* expected */ }
check(!db()->inTransaction(), 'Transaction left open');
check((int) q_val('SELECT COUNT(*) FROM whatsapp_messages') === $before, 'Partial message persisted');
db()->exec('DROP TRIGGER fail_outgoing');
check(str_contains(twilio_sales_process($from, 'SM' . str_repeat('3', 32), '2'), 'recarga'), 'Retry after rollback');
echo "OK: signature, tampering, menu, dialogue offer, teacher, privacy, retry, XML and rollback\n";
