<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){exit(78);}
define('ROOT',dirname(__DIR__));
function env(string $key,?string $default=null):?string {
    $value=getenv($key);return $value===false||$value===''?$default:$value;
}
require ROOT.'/src/db.php';
require ROOT.'/src/voice_private_realtime.php';
if(env('VOICE_STAGING')!=='1'&&!private_voice_account_pilot()){exit(78);}
try{
    private_voice_db_guard();
    private_voice_schema();
    fwrite(STDOUT,"Private voice watchdog initialized.\n");
    while(true){
        private_voice_watchdog_tick();
        sleep(1);
    }
}catch(Throwable $e){
    fwrite(STDERR,"Private voice watchdog stopped; new calls must remain blocked.\n");
    exit(1);
}
