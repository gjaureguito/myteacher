<?php
declare(strict_types=1);
// CLI only. This worker is not deployed or scheduled automatically.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/src/bootstrap.php';
require_once ROOT.'/src/voice_supervisor.php';
$once=in_array('--once',$argv,true);
$live=in_array('--live',$argv,true);
// Live termination deliberately unavailable until provider hangup contract verified.
if($live){fwrite(STDERR,"Live watchdog not released.\n");exit(78);}
do {
    try {
        // Diagnostic mode is read-only: no provider requests or balance mutations.
        $pending=voice_supervisor_pending();
        fwrite(STDOUT,json_encode(['utc'=>gmdate('c'),'mode'=>'diagnostic','expired_unsettled'=>count($pending),'provider_missing'=>count(array_filter($pending,static fn($row)=>empty($row['provider_id']??null)))],JSON_THROW_ON_ERROR)."\n");
    }catch(Throwable $e){
        fwrite(STDERR,"Voice watchdog database check failed.\n");
        exit(1);
    }
    if(!$once)sleep(5);
}while(!$once);
