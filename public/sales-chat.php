<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
require_once ROOT . '/src/whatsapp_sales.php';
require_once ROOT . '/src/sales_funnel.php';
header('Cache-Control: no-store');
if (!is_post()) json_out(['error'=>'Método no permitido'], 405);
csrf_check();
$now = time();
$hits = array_values(array_filter($_SESSION['sales_chat_hits'] ?? [], static fn($t) => $now - $t < 60));
if (count($hits) >= 60) json_out(['error'=>'Esperá un momento antes de continuar.'], 429);
$hits[] = $now;
$_SESSION['sales_chat_hits'] = $hits;
$message = post_str('message', 500);
if ($message === '') json_out(['error'=>'Escribí una consulta.'], 422);
$reply = mt_funnel_reply($_SESSION['sales_chat_state'] ?? [], $message, myteacher_sales_dialogue_available());
if (($reply['matched'] ?? true) === false) {
    $matched = false;
    $answer = whatsapp_sales_reply($message, $matched);
    if ($matched) {
        $reply['text'] = $answer;
        $reply['options'] = ['Empezar', 'Ver precio', 'Menú'];
        $reply['action'] = null;
    }
}
$_SESSION['sales_chat_state'] = $reply['state'];
if (in_array($reply['action'], ['checkout','start'], true)) $reply['url'] = '/sales-start.php';
elseif ($reply['action'] === 'info') $reply['url'] = '/clases-ia.php';
json_out($reply);
