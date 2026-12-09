<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/src/bootstrap.php';
require_once ROOT.'/src/dialogue_supervisor.php';
if(env('DIALOGUE_WORKERS_ENABLED','0')!=='1'){fwrite(STDERR,"Student voice release is disabled.\n");exit(1);}
while(true){
    try{if(DIALOGUE_STUDENT_VOICE_READY&&env('DIALOGUE_VOICE_ENABLED','0')==='1')dialogue_supervisor_tick(static fn(string $id):array=>dialogue_realtime_http('hangup',null,null,$id));}
    catch(Throwable $e){error_log('Dialogue supervisor tick failed: '.get_class($e));}
    sleep(2);
}
