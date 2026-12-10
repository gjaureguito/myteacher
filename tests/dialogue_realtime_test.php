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

q('INSERT INTO users VALUES (?)',[4]);
$ref4='dialogue:'.str_repeat('e',48);
q('INSERT INTO dialogue_orders VALUES (?,?,?,?,?)',[$ref4,4,1500000,3600,now_utc()]);
dialogue_sync_verified_payment(array_replace($p,['id'=>'4004','external_reference'=>$ref4]));
try{dialogue_realtime_open(4,300,'A1','v=0 offer',static fn()=>['status'=>403,'location'=>'/v1/realtime/calls/call_rejected','answer'=>'{"error":{"code":"model_not_found"}}'],$stop);throw new LogicException('rejected model accepted');}catch(DomainException $e){check(dialogue_balance(4)===3600,'explicit provider rejection returns all reserved minutes');}
check((int)q_val("SELECT COUNT(*) FROM dialogue_voice_reservations WHERE user_id=4 AND state IN ('reserved','unverified')")===0,'explicit rejection does not quarantine account');
