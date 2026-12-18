<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/src/bootstrap.php';
require_once ROOT.'/src/dialogue_supervisor.php';
require_once ROOT.'/src/dialogue_study_report.php';
header('Cache-Control: private, no-store');
if(!is_post())json_out(['error'=>'Método no permitido.'],405);
$u=current_user();if(!$u)json_out(['error'=>'Ingresá a tu cuenta.'],401);
$token=$_SERVER['HTTP_X_CSRF_TOKEN']??'';
if(!is_string($token)||!hash_equals(csrf_token(),$token)||!is_https())json_out(['error'=>'Sesión inválida.'],403);
if(strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json')json_out(['error'=>'Formato inválido.'],415);
$raw=file_get_contents('php://input',false,null,0,1025);
if(!is_string($raw)||strlen($raw)>1024)json_out(['error'=>'Solicitud inválida.'],400);
$in=json_decode($raw,true);$id=$in['id']??null;$action=$in['action']??null;
if(!is_string($id)||!preg_match('/^[a-f0-9]{48}$/D',$id)||!in_array($action,['read','generate'],true))json_out(['error'=>'Solicitud inválida.'],400);
$uid=(int)$u['id'];
try{
    dialogue_billing_schema();dialogue_study_schema();
    $session=q_one('SELECT state FROM dialogue_voice_reservations WHERE id=? AND user_id=?',[$id,$uid]);
    if(!$session)json_out(['error'=>'Clase inexistente.'],404);
    $job=q_one('SELECT * FROM dialogue_study_reports WHERE reservation_id=? AND user_id=?',[$id,$uid]);
    if($job&&$job['state']==='ready')json_out(['state'=>'ready','report'=>json_decode($job['report_json'],true)]);
    if($action==='read')json_out(['state'=>$job['state']??'not_generated']);
    if($session['state']!=='settled')json_out(['state'=>'pending','message'=>'El cierre de la clase todavía está pendiente.'],202);
    $e=dialogue_study_evidence($id);
    if($e['student']<1||$e['teacher']<1)json_out(['error'=>'Todavía no hay diálogo suficiente para preparar el apunte.'],422);
    $pdo=db();$pdo->beginTransaction();
    try{
        q('UPDATE users SET id=id WHERE id=?',[$uid]);
        $job=q_one('SELECT * FROM dialogue_study_reports WHERE reservation_id=?',[$id]);
        if($job&&$job['state']==='ready'){$pdo->commit();json_out(['state'=>'ready','report'=>json_decode($job['report_json'],true)]);}
        if($job&&$job['state']==='pending'&&(int)$job['updated_at']>time()-120){$pdo->commit();json_out(['state'=>'pending','message'=>'El apunte se está preparando.'],202);}
        if($job&&(int)$job['attempts']>=2){$pdo->commit();json_out(['error'=>'Se alcanzó el límite de intentos para este apunte.'],429);}
        if($job)q("UPDATE dialogue_study_reports SET state='pending',attempts=attempts+1,updated_at=? WHERE reservation_id=?",[time(),$id]);
        else q("INSERT INTO dialogue_study_reports(reservation_id,user_id,state,attempts,updated_at) VALUES(?,?,'pending',1,?)",[$id,$uid,time()]);
        $pdo->commit();
    }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
    try{
        $rawReport=dialogue_study_generate(dialogue_study_payload($e));
        $report=dialogue_study_validate($rawReport,$e);
        q("UPDATE dialogue_study_reports SET state='ready',report_json=?,updated_at=? WHERE reservation_id=? AND user_id=?",[json_encode($report,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE),time(),$id,$uid]);
        json_out(['state'=>'ready','report'=>$report]);
    }catch(Throwable $ex){
        q("UPDATE dialogue_study_reports SET state='failed',updated_at=? WHERE reservation_id=? AND user_id=?",[time(),$id,$uid]);
        error_log('Study report generation failed: '.get_class($ex));
        json_out(['error'=>'No se pudo preparar el apunte. Podés reintentar más tarde.'],503);
    }
}catch(Throwable $ex){error_log('Study report operation failed: '.get_class($ex));json_out(['error'=>'No se pudo consultar el apunte.'],503);}
