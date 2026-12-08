<?php
declare(strict_types=1);
define('ROOT', dirname(__DIR__));
// Standalone tests, no bootstrap, network, real credentials or production DB.
function env(string $k,?string $default=null):?string {return $k==='DB_DRIVER'?'sqlite':($k==='SQLITE_PATH'?':memory:':$default);}
require dirname(__DIR__).'/src/db.php';
require dirname(__DIR__).'/src/voice_orchestrator.php';
function check(bool $ok,string $label):void{if(!$ok)throw new RuntimeException('FAIL: '.$label);echo "OK: $label\n";}
function rejects(callable $fn,string $label):void{try{$fn();}catch(Throwable $e){check(true,$label);return;}throw new RuntimeException('FAIL: '.$label);}
voice_wallet_schema();
voice_supervisor_schema();
voice_wallet_credit(1,'test:payment1',3600);
voice_wallet_credit(1,'test:payment1',3600);
check(voice_wallet_balance(1)===3600,'idempotent credit');
rejects(fn()=>voice_wallet_credit(2,'test:payment1',3600),'conflicting payment reference');
rejects(fn()=>voice_wallet_credit(1,'test:invalid',999),'invalid package');
rejects(fn()=>voice_session_reserve(1,'emma','A1',60),'release gate closed');
rejects(fn()=>voice_realtime_request('create'),'network gate closed');
rejects(fn()=>voice_academy_instructions('unknown','A1'),'invalid teacher');
rejects(fn()=>voice_academy_instructions('emma','Z9'),'invalid level');
check(str_contains(voice_academy_instructions('daniel','B1'),'mining'),'teacher specialization');
// Seed a synthetic reservation to exercise settlement independently of release gate.
q('UPDATE voice_wallet SET seconds=seconds-120 WHERE user_id=1');
q("INSERT INTO voice_session(id,user_id,teacher,level,reserved_seconds,state,created_at,deadline) VALUES('test-session',1,'emma','A1',120,'reserved',?,?)",[time()-120,time()-1]);
voice_supervisor_register('test-session','test-call');
rejects(fn()=>voice_supervisor_settle('test-session',30),'settlement before confirmed termination');
$seen=[];
$result=voice_supervisor_tick(function($id)use(&$seen){$seen[]=$id;return true;});
check($result['confirmed']===1 && $seen===['test-call'],'expired session termination dispatch');
voice_supervisor_settle('test-session',30);
voice_supervisor_settle('test-session',30);
check(voice_wallet_balance(1)===3570,'unused credits returned exactly once');
check(voice_supervisor_pending()===[],'settled session cleared');
echo "Smoke tests completed. No external calls.\n";
