<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/src/bootstrap.php';
require_once ROOT.'/src/dialogue_billing.php';
header('Cache-Control: private, no-store');
if (!is_post()) json_out(['error'=>'Método no permitido.'],405);
$u=current_user();
if (!$u) json_out(['error'=>'Ingresá a tu cuenta.'],401);
csrf_check();
// Diagnostic mode is intentionally isolated from commercial credit and only for explicitly enabled free accounts.
if (env('DIALOGUE_METER_TEST','0') !== '1' || !tutor_free_access($u)) json_out(['error'=>'Medición de prueba deshabilitada.'],403);
$in=json_decode((string)file_get_contents('php://input',false,null,0,2049),true);
if (!is_array($in)) json_out(['error'=>'Solicitud inválida.'],400);
$classId=(int)($in['class_id']??0);
$key=$in['session_key']??null;
$seq=$in['sequence']??null;
$phase=$in['phase']??null;
if (!is_string($key)||!preg_match('/^[a-f0-9]{32,64}$/D',$key)||!is_int($seq)||$seq<1||!is_string($phase)||!in_array($phase,['speaking','listening','paused','closed'],true)) json_out(['error'=>'Evento inválido.'],422);
tutor_classes_schema();
$row=q_one('SELECT id,status FROM tutor_classes WHERE user_id=? AND id=?',[(int)$u['id'],$classId]);
if (!$row||!in_array($row['status'],['active','ended','completed'],true)) json_out(['error'=>'Clase no disponible.'],404);
// Shadow meter uses PHP session state, never writes to dialogue_usage or debits real balances.
$state=$_SESSION['dialogue_meter_shadow']??null;
$now=time();
if (is_array($state)&&$state['key']!==$key&&in_array($state['phase'],['speaking','listening'],true)&&$now-$state['seen']<=8) json_out(['error'=>'Otra pestaña está midiendo una clase.'],409);
if (!is_array($state)||$state['key']!==$key||$state['class_id']!==$classId) $state=['key'=>$key,'class_id'=>$classId,'phase'=>'paused','seen'=>$now,'seq'=>0,'elapsed'=>0];
if ($seq>$state['seq']) {
    $gap=max(0,$now-$state['seen']);
    if (in_array($state['phase'],['speaking','listening'],true)&&$gap<=8) $state['elapsed']+=$gap;
    $state['phase']=$phase;
    $state['seen']=$now;
    $state['seq']=$seq;
    $_SESSION['dialogue_meter_shadow']=$state;
}
json_out(['test'=>true,'activity_seconds'=>$state['elapsed'],'balance_seconds'=>dialogue_balance((int)$u['id'])]);
