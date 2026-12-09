<?php
declare(strict_types=1);
function env(string $key, ?string $default=null): ?string { return $key==='DB_DRIVER' ? 'sqlite' : ($key==='SQLITE_PATH' ? ':memory:' : $default); }
define('ROOT',dirname(__DIR__));
require ROOT.'/src/db.php';
require ROOT.'/src/dialogue_billing.php';
function check(bool $ok,string $label):void { if(!$ok) throw new RuntimeException('FAIL: '.$label); echo "PASS: $label\n"; }
db()->exec('CREATE TABLE users (id INTEGER PRIMARY KEY)');
db()->exec("INSERT INTO users VALUES (1),(2)");
db()->exec('CREATE TABLE tutor_classes (id INTEGER PRIMARY KEY,user_id INTEGER,status TEXT)');
db()->exec("INSERT INTO tutor_classes VALUES (10,1,'active'),(20,2,'active')");
dialogue_billing_schema();
$ref='dialogue:'.str_repeat('a',48);
q('INSERT INTO dialogue_orders VALUES (?,?,?,?,?)',[$ref,1,1500000,3600,now_utc()]);
$p=['id'=>'1001','external_reference'=>$ref,'currency_id'=>'ARS','transaction_amount'=>15000,'live_mode'=>true,'status'=>'approved'];
check(DIALOGUE_PACK_ARS===15000 && DIALOGUE_PACK_SECONDS===3600,'pack price and time');
check(!dialogue_sales_enabled(),'sales remain disabled');
check(dialogue_sync_verified_payment(array_replace($p,['status'=>'pending']))['credited']===false,'pending does not credit');
check(dialogue_sync_verified_payment(array_replace($p,['status'=>'rejected']))['credited']===false,'rejected does not credit');
check(dialogue_sync_verified_payment(array_replace($p,['transaction_amount'=>1]))===null,'wrong amount rejected');
check(dialogue_sync_verified_payment(array_replace($p,['currency_id'=>'USD']))===null,'wrong currency rejected');
check(dialogue_sync_verified_payment(array_replace($p,['live_mode'=>false]))===null,'test payment cannot credit production');
check(dialogue_balance(1)===0,'no premature credit');
check(dialogue_sync_verified_payment($p)['credited']===true,'approved credits');
check(dialogue_balance(1)===3600,'exactly 3600 seconds');
dialogue_sync_verified_payment($p);
check(dialogue_balance(1)===3600,'duplicate webhook does not credit twice');
check(dialogue_balance(2)===0,'account isolation');
$key=str_repeat('b',32);
dialogue_meter_tick(1,10,$key,1,'speaking');
q('UPDATE dialogue_meter_sessions SET last_seen=? WHERE user_id=1',[time()-4]);
$t=dialogue_meter_tick(1,10,$key,2,'paused');
check($t['charged_seconds']>=4&&$t['charged_seconds']<=5,'bounded active interval');
$balance=dialogue_balance(1);
dialogue_meter_tick(1,10,$key,2,'paused');
check(dialogue_balance(1)===$balance,'duplicate sequence ignored');
q('UPDATE dialogue_meter_sessions SET last_seen=? WHERE user_id=1',[time()-5]);
dialogue_meter_tick(1,10,$key,3,'listening');
check(dialogue_balance(1)===$balance,'paused interval not billed');
q('UPDATE dialogue_meter_sessions SET last_seen=? WHERE user_id=1',[time()-20]);
dialogue_meter_tick(1,10,$key,4,'paused');
check(dialogue_balance(1)===$balance,'connection gap not billed');
try { dialogue_meter_tick(1,20,$key,5,'speaking'); throw new LogicException('cross-account accepted'); } catch(RuntimeException $e) { check(true,'cross-account class denied'); }
q('INSERT INTO dialogue_usage VALUES (?,?,?,?)',['test-exhaustion',1,$balance,now_utc()]);
check(dialogue_balance(1)===0,'exhausted balance');
check(dialogue_meter_tick(1,10,$key,5,'speaking')['exhausted']===true,'meter signals exhaustion');
dialogue_sync_verified_payment(array_replace($p,['status'=>'refunded']));
check(dialogue_balance(1)===0,'refund revokes credit');
echo "All isolated billing tests passed. No real payment or speech validation performed.\n";
