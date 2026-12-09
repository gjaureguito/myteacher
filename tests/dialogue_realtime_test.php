<?php
declare(strict_types=1);
require __DIR__.'/dialogue_provider_sessions_test.php';
require ROOT.'/src/dialogue_realtime.php';
$created=0;$terminated=0;
$create=function($offer,$config)use(&$created){$created++;check($config['audio']['output']['voice']==='verse','Emma uses Verse');return ['status'=>201,'answer'=>'v=0 fake answer','location'=>'/v1/realtime/calls/call_open'];};
$stop=function($id)use(&$terminated){$terminated++;};
$s=dialogue_realtime_open(2,300,'A1','v=0 fake offer',$create,$stop);
check($created===1&&$terminated===0,'one creation only');
check(dialogue_balance(2)===3140,'provider call reserves balance before opening');
check(dialogue_provider_verified_close('call_open',45)['balance_seconds']===3395,'provider duration settles same wallet');
try{dialogue_realtime_open(1,300,'A1','v=0 offer',$create,$stop);throw new LogicException('no balance accepted');}catch(RuntimeException $e){check($created===1,'no provider call without balance');}
try{dialogue_realtime_open(2,300,'A1','v=0 offer',static fn()=>['status'=>500],$stop);throw new LogicException('uncertain accepted');}catch(RuntimeException $e){check(dialogue_balance(2)===3095,'uncertain creation retains reservation');}
check(!DIALOGUE_STUDENT_VOICE_READY,'real provider remains gated');
