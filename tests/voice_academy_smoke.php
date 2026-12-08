<?php
declare(strict_types=1);
define('ROOT', dirname(__DIR__));
// Standalone tests, no bootstrap, network, real credentials or production DB.
$testEnv=[];
function env(string $k,?string $default=null):?string {global $testEnv;return $k==='DB_DRIVER'?'sqlite':($k==='SQLITE_PATH'?':memory:':($testEnv[$k]??$default));}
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
// Synthetic accounts only: no actual account credentials.
require ROOT.'/src/auth.php';
db()->exec('CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY,email TEXT,role TEXT,google_sub TEXT)');
q("INSERT INTO users(id,email,role,google_sub) VALUES(101,'owner@example.invalid','admin','fixture-google'),(102,'other@example.invalid','admin','other-google'),(103,'student@example.invalid','student',NULL)");
check(!voice_testing_authorized(101),'testing disabled by default');
$testEnv=['VOICE_TEST_ENABLED'=>'1','VOICE_TEST_ADMIN_USER_ID'=>'101','VOICE_TEST_ADMIN_EMAIL'=>'owner@example.invalid','VOICE_TEST_DAILY_SECONDS'=>'600'];
check(voice_testing_authorized(101),'designated linked admin authorized');
check(!voice_testing_authorized(102),'other admin denied free testing');
check(!voice_testing_authorized(103),'student denied free testing');
check(voice_testing_daily_limit()===600,'testing quota configured');
$testEnv['VOICE_TEST_DAILY_SECONDS']='99999';
check(voice_testing_daily_limit()===3600,'testing quota bounded');
$testEnv['VOICE_TEST_ADMIN_EMAIL']='wrong@example.invalid';
check(!voice_testing_authorized(101),'email mismatch denied');
q("INSERT INTO voice_session(id,user_id,teacher,level,reserved_seconds,state,created_at,deadline) VALUES('test-free',101,'emma','A1',60,'reserved',?,?)",[time()-60,time()-1]);
q("INSERT INTO voice_test_session(session_id,user_id,reserved_seconds,created_at) VALUES('test-free',101,60,?)",[time()-60]);
voice_supervisor_register('test-free','test-free-call');
voice_supervisor_tick(fn($id)=>true);
voice_supervisor_settle('test-free',20);
check(voice_wallet_balance(101)===0,'test settlement does not create paid credit');
require_once ROOT.'/src/voice_usage.php';
voice_usage_schema();
$event=['kind'=>'response.done','responseId'=>'resp-fixture','inputTokens'=>100,'outputTokens'=>50,'inputAudioTokens'=>60,'outputAudioTokens'=>30,'cachedInputTokens'=>20];
check(voice_usage_record('test-call',$event),'commercial usage recorded');
check(!voice_usage_record('test-call',$event),'duplicate usage ignored');
check(voice_usage_record('test-free-call',$event),'testing usage recorded separately');
rejects(fn()=>voice_usage_record('test-call',array_replace($event,['inputTokens'=>101])),'conflicting usage replay rejected');
rejects(fn()=>voice_usage_record('unknown-call',$event),'unmapped usage rejected');
rejects(fn()=>voice_usage_record('test-call',array_replace($event,['inputAudioTokens'=>101])),'inconsistent usage rejected');
check((int)voice_usage_totals('commercial')['input_tokens']===100,'commercial tokens not duplicated');
check((int)voice_usage_totals('testing')['input_tokens']===100,'testing tokens isolated');
check(voice_wallet_balance(1)===3570,'usage does not alter wallet');
check(voice_wallet_balance(101)===0,'testing usage does not create credits');
echo "Smoke tests completed. No external calls.\n";
