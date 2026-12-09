<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/src/bootstrap.php';
require_once ROOT.'/src/dialogue_oral_assessment.php';
require_once ROOT.'/src/dialogue_live_observation.php';
if(env('DIALOGUE_WORKERS_ENABLED','0')!=='1')exit(1);
dialogue_billing_schema();
$action=$argv[1]??'';
if($action==='list'){
    if(!DIALOGUE_STUDENT_VOICE_READY||env('DIALOGUE_VOICE_ENABLED','0')!=='1'){echo '[]';exit;}
    echo json_encode(q_all("SELECT p.provider_id,r.deadline FROM dialogue_provider_sessions p JOIN dialogue_voice_reservations r ON r.id=p.reservation_id WHERE r.state='reserved' AND p.closed_at IS NULL ORDER BY r.created_at LIMIT 3"),JSON_THROW_ON_ERROR);
    exit;
}
if($action==='observe'){
    if(!DIALOGUE_STUDENT_VOICE_READY||env('DIALOGUE_VOICE_ENABLED','0')!=='1')exit(1);
    $provider=$argv[2]??'';
    if(!preg_match('/^[A-Za-z0-9_-]{1,200}$/D',$provider))exit(2);
    dialogue_observe_connected($provider);exit;
}
if($action==='event'){
    if(!DIALOGUE_STUDENT_VOICE_READY||env('DIALOGUE_VOICE_ENABLED','0')!=='1')exit(1);
    $provider=$argv[2]??'';
    if(!preg_match('/^[A-Za-z0-9_-]{1,200}$/D',$provider))exit(2);
    $raw=stream_get_contents(STDIN,65537);
    if(strlen($raw)>65536)exit(2);
    $event=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
    if(!is_array($event))exit(2);
    dialogue_evidence_ingest($provider,$event);
    exit;
}
if($action==='review'){
    if(!DIALOGUE_STUDENT_VOICE_READY||!DIALOGUE_METER_READY)exit;
    dialogue_evidence_schema();dialogue_learning_schema();
    foreach(q_all("SELECT r.id,r.user_id FROM dialogue_voice_reservations r JOIN dialogue_provider_sessions p ON p.reservation_id=r.id WHERE r.state='settled' AND p.closed_at IS NOT NULL AND NOT EXISTS(SELECT 1 FROM dialogue_assessment_jobs j WHERE j.reservation_id=r.id) AND NOT EXISTS(SELECT 1 FROM dialogue_learning_assessments a WHERE a.reservation_id=r.id) AND EXISTS(SELECT 1 FROM dialogue_oral_evidence e WHERE e.reservation_id=r.id) LIMIT 3") as $r){
        try{dialogue_assessment_run((int)$r['user_id'],$r['id'],'dialogue_assessment_http');}
        catch(Throwable $e){error_log('Oral assessment not ready: '.get_class($e));}
    }
    exit;
}
exit(2);
