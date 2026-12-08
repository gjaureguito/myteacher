<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/src/bootstrap.php';
require_once ROOT.'/src/voice_orchestrator.php';
header('Cache-Control: private, no-store');
if(!is_post()){header('Allow: POST');json_out(['error'=>'Método no permitido.'],405);}
$u=current_user();
if(!$u)json_out(['error'=>'Iniciá sesión.'],401);
$token=$_SERVER['HTTP_X_CSRF_TOKEN']??'';
if(!is_string($token)||!hash_equals(csrf_token(),$token))json_out(['error'=>'Sesión inválida.'],403);
if(!voice_academy_enabled())json_out(['error'=>'Servicio de voz todavía deshabilitado.'],503);
if(!is_https())json_out(['error'=>'Se requiere HTTPS.'],403);
if(strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json')
    json_out(['error'=>'Formato no admitido.'],415);
$raw=file_get_contents('php://input',false,null,0,131073);
if(!is_string($raw)||strlen($raw)>131072)json_out(['error'=>'Solicitud demasiado grande.'],413);
try{$body=json_decode($raw,true,16,JSON_THROW_ON_ERROR);}
catch(JsonException $e){json_out(['error'=>'JSON inválido.'],400);}
if(!is_array($body))json_out(['error'=>'Solicitud inválida.'],400);
$uid=(int)$u['id'];
$action=$body['action']??null;
session_write_close();
try{
    if($action==='start'){
        $teacher=$body['teacher']??null;$level=$body['level']??null;
        $seconds=$body['seconds']??null;$sdp=$body['sdp']??null;
        if(!is_string($teacher)||!is_string($level)||!is_int($seconds)||$seconds<1||$seconds>600||!is_string($sdp)||strlen($sdp)>65536||!str_starts_with($sdp,'v=0'))
            json_out(['error'=>'Datos de clase inválidos.'],400);
        // No client credentials or user ID; reserve on server before creating call.
        $result=voice_orchestrator_start($uid,$teacher,$level,$seconds,$sdp,
            static fn(string $offer,array $config):array=>voice_realtime_request('create',$offer,$config),
            static fn(string $id):array=>voice_realtime_request('hangup',null,null,$id));
        json_out($result,201);
    }
    if($action==='stop'){
        $id=$body['session_id']??null;
        if(!is_string($id)||!preg_match('/^[a-f0-9]{48}$/D',$id))json_out(['error'=>'Sesión inválida.'],400);
        $s=q_one('SELECT state FROM voice_session WHERE id=? AND user_id=?',[$id,$uid]);
        if(!$s)json_out(['error'=>'Sesión no encontrada.'],404);
        if($s['state']==='settled')json_out(['state'=>'settled']);
        voice_supervisor_request_stop($id,$uid);
        // Accepted is not confirmation; independent worker must terminate and settle.
        json_out(['state'=>'stop_requested'],202);
    }
    json_out(['error'=>'Acción inválida.'],400);
}catch(InvalidArgumentException $e){json_out(['error'=>'Datos de clase inválidos.'],400);}
catch(Throwable $e){error_log('Voice API request failed: '.get_class($e));json_out(['error'=>'No se pudo procesar la sesión. No reintentes automáticamente.'],409);}
