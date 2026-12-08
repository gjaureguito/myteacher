<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/src/bootstrap.php';
require_once ROOT.'/src/voice_private_realtime.php';
header('Cache-Control: no-store');
if(!is_post())json_out(['error'=>'Método no permitido'],405);
if(!private_voice_authenticated())json_out(['error'=>'Acceso privado requerido'],403);
$token=$_SERVER['HTTP_X_CSRF_TOKEN']??'';
if(!is_string($token)||!hash_equals(csrf_token(),$token))json_out(['error'=>'Sesión inválida'],403);
if(strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json')json_out(['error'=>'Formato inválido'],415);
$raw=file_get_contents('php://input',false,null,0,131073);
if(!is_string($raw)||strlen($raw)>131072)json_out(['error'=>'Solicitud demasiado grande'],413);
try{$body=json_decode($raw,true,16,JSON_THROW_ON_ERROR);}catch(Throwable $e){json_out(['error'=>'JSON inválido'],400);}
if(!is_array($body))json_out(['error'=>'Solicitud inválida'],400);
session_write_close();
try{
    private_voice_db_guard();
    if(($body['action']??null)==='stop'){
        $id=$body['id']??null;
        if(!is_string($id)||!preg_match('/^[a-f0-9]{48}$/D',$id))json_out(['error'=>'Identificador inválido'],400);
        q("UPDATE voice_private_call SET state='stop_requested' WHERE id=? AND state='active'",[$id]);
        json_out(['state'=>'stop_requested'],202);
    }
    if(($body['action']??null)!=='start')json_out(['error'=>'Acción inválida'],400);
    if(env('VOICE_TEST_REALTIME_ENABLED','0')!=='1')json_out(['error'=>'Motor de voz aún deshabilitado'],503);
    $offer=$body['sdp']??null;
    if(!is_string($offer))json_out(['error'=>'Oferta inválida'],400);
    $seconds=$body['seconds']??60;
    if(!is_int($seconds)||!in_array($seconds,private_voice_allowed_seconds(),true))json_out(['error'=>'Duración no autorizada'],400);
    json_out(private_voice_start($offer,$seconds),201);
 }catch(Throwable $e){
    $known=['Unresolved call'=>'Hay una conversación anterior pendiente de cierre. No inicies otra.','Daily quota exhausted'=>'La cuota privada de 60 minutos en 24 horas está agotada para esta duración.','Watchdog offline'=>'El supervisor no está disponible. No se inició la llamada.','Private provider disabled'=>'El motor privado no está disponible.'];
    $message=$e instanceof RuntimeException?($known[$e->getMessage()]??null):null;
    error_log('Private voice API: '.($message?$e->getMessage():get_class($e)));
    json_out(['error'=>$message??'No se pudo completar la operación. No reintentes automáticamente.'],409);
}
