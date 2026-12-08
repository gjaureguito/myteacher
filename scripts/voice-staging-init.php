<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
if(!in_array('--init-staging',$argv,true)||getenv('VOICE_STAGING')!=='1'){
    fwrite(STDERR,"Explicit staging authorization required.\n");exit(78);
}
// Check inherited environment before loading application bootstrap.
if(getenv('VOICE_ACADEMY_ENABLED')==='1'||getenv('VOICE_PAYMENTS_ENABLED')==='1'){
    fwrite(STDERR,"Voice and payment release flags must be off.\n");exit(78);
}
$expected=getenv('VOICE_STAGING_DB_NAME');
if(!is_string($expected)||!preg_match('/^myteacher_voice_stage_[a-z0-9_]+$/D',$expected)){
    fwrite(STDERR,"Dedicated staging database name required.\n");exit(78);
}
define('ROOT',dirname(__DIR__));
function env(string $k,?string $default=null):?string{
    $v=getenv($k);return $v===false||$v===''?$default:$v;
}
if(env('DB_DRIVER','mysql')!=='mysql'){
    fwrite(STDERR,"Installer requires dedicated MySQL staging database.\n");exit(78);
}
require ROOT.'/src/db.php';
require ROOT.'/src/voice_supervisor.php';
require ROOT.'/src/voice_usage.php';
require ROOT.'/src/voice_payments.php';
try{
    if(q_val('SELECT DATABASE()')!==$expected)throw new RuntimeException('Database mismatch.');
    // Dedicated database and isolated credentials are prerequisites.
    // No application bootstrap or legacy data seeding here.
    voice_wallet_schema();
    voice_supervisor_schema();
    voice_usage_schema();
    voice_payments_schema();
    fwrite(STDOUT,"Voice staging tables initialized. No provider calls.\n");
}catch(Throwable $e){
    fwrite(STDERR,"Staging initialization failed; verify isolated DB configuration.\n");exit(1);
}
