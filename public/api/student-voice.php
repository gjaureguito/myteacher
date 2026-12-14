<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/src/bootstrap.php';
require_once ROOT.'/src/dialogue_supervisor.php';
require_once ROOT.'/src/dialogue_learning.php';
require_once ROOT.'/src/dialogue_live_observation.php';
header('Cache-Control: private, no-store');
if(!is_post())json_out(['error'=>'Método no permitido.'],405);
$u=current_user();if(!$u)json_out(['error'=>'Ingresá a tu cuenta.'],401);
$token=$_SERVER['HTTP_X_CSRF_TOKEN']??'';
if(!is_string($token)||!hash_equals(csrf_token(),$token))json_out(['error'=>'Sesión inválida.'],403);
if(!is_https())json_out(['error'=>'Se requiere HTTPS.'],403);
if(strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json')json_out(['error'=>'Formato inválido.'],415);
$raw=file_get_contents('php://input',false,null,0,131073);
if(!is_string($raw)||strlen($raw)>131072)json_out(['error'=>'Solicitud demasiado grande.'],413);
try{$body=json_decode($raw,true,16,JSON_THROW_ON_ERROR);}catch(Throwable $e){json_out(['error'=>'JSON inválido.'],400);}
if(!is_array($body))json_out(['error'=>'Solicitud inválida.'],400);
$uid=(int)$u['id'];$action=$body['action']??null;
session_write_close();
try{
    dialogue_billing_schema();
    if($action==='status'){
        $s=q_one("SELECT id,state,deadline FROM dialogue_voice_reservations WHERE user_id=? AND state IN ('reserved','unverified') ORDER BY created_at DESC LIMIT 1",[$uid]);
        json_out(['enabled'=>DIALOGUE_STUDENT_VOICE_READY&&DIALOGUE_METER_READY&&env('DIALOGUE_VOICE_ENABLED','0')==='1'&&dialogue_supervisor_healthy(),'balance_seconds'=>dialogue_balance($uid),'session'=>$s?:null,'observed_seconds'=>$s?dialogue_observed_seconds($s['id']):0,'plan'=>dialogue_learning_plan($uid)]);
    }
    if($action==='heartbeat'){
        $id=$body['id']??null;
        if(!is_string($id)||!preg_match('/^[a-f0-9]{48}$/D',$id))json_out(['error'=>'Identificador inválido.'],400);
        $s=q_one("SELECT r.id,r.state,r.reserved_seconds,r.deadline,p.provider_id,p.stop_requested_at,p.closed_at FROM dialogue_voice_reservations r JOIN dialogue_provider_sessions p ON p.reservation_id=r.id WHERE r.id=? AND r.user_id=?",[$id,$uid]);
        if(!$s||$s['state']!=='reserved'||$s['stop_requested_at']!==null||$s['closed_at']!==null||time()>=(int)$s['deadline'])json_out(['error'=>'La conversación ya no está activa.'],409);
        // The browser reports connection presence, never a duration. The server
        // timestamps observations and caps gaps and the reserved class budget.
        dialogue_observe_connected($s['provider_id']);
        $used=min((int)$s['reserved_seconds'],dialogue_observed_seconds($id));
        json_out(['observed_seconds'=>$used,'balance_seconds'=>dialogue_balance($uid)+max(0,(int)$s['reserved_seconds']-$used)]);
    }
    if($action==='stop'){
        $id=$body['id']??null;
        if(!is_string($id)||!preg_match('/^[a-f0-9]{48}$/D',$id))json_out(['error'=>'Identificador inválido.'],400);
        if(!q_one('SELECT id FROM dialogue_voice_reservations WHERE id=? AND user_id=?',[$id,$uid]))json_out(['error'=>'Sesión inexistente.'],404);
        dialogue_provider_request_stop($uid,$id);
        // Attempt immediate provider closure; the independent supervisor remains
        // responsible for retries and reconciliation if the transport fails.
        $row=q_one("SELECT r.state,p.provider_id,p.closed_at FROM dialogue_voice_reservations r LEFT JOIN dialogue_provider_sessions p ON p.reservation_id=r.id WHERE r.id=? AND r.user_id=?",[$id,$uid]);
        if($row && $row['state']==='settled')json_out(['state'=>'settled','balance_seconds'=>dialogue_balance($uid)]);
        if($row && !empty($row['provider_id']) && $row['closed_at']===null){
            try{
                $response=dialogue_realtime_http('hangup',null,null,$row['provider_id']);
                $http=(int)($response['status']??0);
                if($http>=200&&$http<300){
                    // Reconcile persisted metering even if the browser has disconnected.
                    dialogue_voice_close_observed($uid,$id);
                    $state=q_val('SELECT state FROM dialogue_voice_reservations WHERE id=? AND user_id=?',[$id,$uid]);
                    if($state==='settled')json_out(['state'=>'settled','balance_seconds'=>dialogue_balance($uid)]);
                }
                error_log('Student voice stop provider HTTP '.$http);
            }catch(Throwable $e){error_log('Student voice stop deferred: '.get_class($e));}
        }
        json_out(['state'=>'stop_requested'],202);
    }
    if(!DIALOGUE_STUDENT_VOICE_READY||!DIALOGUE_METER_READY||env('DIALOGUE_VOICE_ENABLED','0')!=='1')json_out(['error'=>'El aula individual todavía no está habilitada.'],503);
    if($action!=='start')json_out(['error'=>'Acción inválida.'],400);
    if(!dialogue_supervisor_healthy())json_out(['error'=>'El supervisor de voz no está disponible.'],503);
    $offer=$body['sdp']??null;$seconds=$body['seconds']??null;
    if(!is_string($offer)||!is_int($seconds)||!in_array($seconds,[300,900],true))json_out(['error'=>'Datos inválidos.'],400);
    $plan=dialogue_learning_plan($uid);
    if($seconds!==$plan['seconds'])json_out(['error'=>'La duración corresponde a tu ruta de aprendizaje.'],409);
    $level=$plan['level'];
    json_out(dialogue_realtime_open($uid,$seconds,$level,$offer,
       static fn(string $sdp,array $config):array=>dialogue_realtime_http('create',$sdp,$config),
       static fn(string $id):array=>dialogue_realtime_http('hangup',null,null,$id),$plan['mode']==='placement'),201);
}catch(DomainException $e){error_log('Student voice provider rejected configuration');json_out(['error'=>'El servicio de voz no está disponible. No se descontaron minutos.'],503);
}catch(Throwable $e){error_log('Student voice API: '.get_class($e));json_out(['error'=>'No se pudo completar la operación. No reintentes automáticamente.'],409);}
