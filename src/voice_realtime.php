<?php
declare(strict_types=1);
require_once __DIR__.'/voice_wallet.php';

/**
 * Internal transport adapter. No public endpoint yet.
 * Release requires durable provider ID persistence, watchdog and reconciliation
 * of ambiguous requests. Never retry creation automatically.
 */
function voice_realtime_create(string $reservationId,string $sdp): array {
    if (!voice_academy_enabled()) throw new RuntimeException('Voice service disabled.');
    if (strlen($sdp)>65536 || !str_starts_with($sdp,'v=0')) throw new InvalidArgumentException('Invalid SDP.');
    // Deliberately fail closed until the orchestration layer can ensure durable
    // tracking and termination independently of the browser.
    throw new LogicException('Realtime orchestration not released.');
}
function voice_realtime_config(string $teacher,string $level): array {
    return [
        'type'=>'realtime',
        'model'=>(string)env('VOICE_REALTIME_MODEL','gpt-realtime-2.1'),
        'instructions'=>voice_academy_instructions($teacher,$level),
        'output_modalities'=>['audio'],
        'audio'=>['output'=>['voice'=>'marin']],
    ];
}
/** Internal HTTP primitive, called only by a trusted server orchestrator. */
function voice_realtime_request(string $operation,?string $sdp=null,?array $session=null,?string $callId=null): array {
    if (!voice_academy_enabled()) throw new RuntimeException('Voice service disabled.');
    $key=env('OPENAI_API_KEY');
    if (!$key) throw new RuntimeException('Provider not configured.');
    $url='https://api.openai.com/v1/realtime/calls';
    $tmp=[];
    if ($operation==='create') {
        if ($sdp===null || $session===null || strlen($sdp)>65536 || !str_starts_with($sdp,'v=0')) throw new InvalidArgumentException('Invalid offer.');
        $body=['sdp'=>new CURLStringFile($sdp,'offer.sdp','application/sdp'),
            'session'=>new CURLStringFile(json_encode($session,JSON_THROW_ON_ERROR),'session.json','application/json')];
    } elseif ($operation==='hangup') {
        if (!$callId || !preg_match('/^[A-Za-z0-9_-]{1,200}$/D',$callId)) throw new InvalidArgumentException('Invalid call ID.');
        $url.='/'.rawurlencode($callId).'/hangup';
        $body='';
    } else throw new InvalidArgumentException('Invalid operation.');
    $headers=[];
    $ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,
        CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_HEADERFUNCTION=>static function($ch,string $line)use(&$headers):int{
            if(str_contains($line,':')){[$k,$v]=explode(':',$line,2);$headers[strtolower(trim($k))]=trim($v);}
            return strlen($line);
        }]);
    try {
        $raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
        if($raw===false)throw new RuntimeException('Provider outcome uncertain; do not retry creation.');
        return ['status'=>$status,'body'=>$raw,'location'=>$headers['location']??null];
    } finally {curl_close($ch);}
}
