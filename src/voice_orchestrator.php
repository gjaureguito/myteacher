<?php
declare(strict_types=1);
require_once __DIR__.'/voice_supervisor.php';

// Internal only; provider must be supplied by a trusted server component.
// The public release flag remains off. Never retry an ambiguous creation.
function voice_orchestrator_start(int $uid,string $teacher,string $level,int $seconds,string $sdp,callable $create,callable $terminate): array {
    if(!voice_academy_enabled())throw new RuntimeException('Voice service disabled.');
    if(strlen($sdp)>65536 || !str_starts_with($sdp,'v=0'))throw new InvalidArgumentException('Invalid offer.');
    $config=voice_realtime_config($teacher,$level);
    $reservation=voice_session_reserve($uid,$teacher,$level,$seconds);
    $id=$reservation['id'];
    $providerId=null;
    try {
        $response=$create($sdp,$config);
        $location=$response['location']??'';
        // Accept only a provider call identifier, never follow a returned URL.
        if(!is_string($location) || !preg_match('~^(?:https://api[.]openai[.]com)?/v1/realtime/calls/([A-Za-z0-9_-]{1,200})$~D',$location,$m))throw new RuntimeException('Provider ID unavailable.');
        $providerId=$m[1];
        voice_supervisor_register($id,$providerId);
        if(($response['status']??0)!==201 || !is_string($response['body']??null) || !str_starts_with($response['body'],'v=0') || time()>=$reservation['deadline']){
            throw new RuntimeException('Provider answer unavailable or reservation expired.');
        }
        return ['session_id'=>$id,'deadline'=>$reservation['deadline'],'sdp'=>$response['body']];
    }catch(Throwable $error){
        // If a provider ID is known, attempt termination immediately.
        // If it is unknown or termination is uncertain, retain the reservation.
        // Reconciliation must not assume a failed HTTP response means no call.
        if($providerId!==null){
            try{voice_supervisor_request_stop($id,$uid);}catch(Throwable $ignored){}
            try{$terminate($providerId);}catch(Throwable $ignored){}
        }
        error_log('Voice start requires reconciliation: '.$id);
        throw new RuntimeException('No se pudo iniciar la clase. La reserva requiere revisión.',0,$error);
    }
}
