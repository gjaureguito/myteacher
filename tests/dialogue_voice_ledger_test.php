<?php
declare(strict_types=1);
require __DIR__.'/dialogue_billing_test.php';
require ROOT.'/src/dialogue_voice_ledger.php';
$ref2='dialogue:'.str_repeat('c',48);
q('INSERT INTO dialogue_orders VALUES (?,?,?,?,?)',[$ref2,2,1500000,3600,now_utc()]);
dialogue_sync_verified_payment(array_replace($p,['id'=>'2002','external_reference'=>$ref2]));
$s=dialogue_voice_reserve(2,900);
check(dialogue_balance(2)===2700,'reservation holds 900 seconds');
try{dialogue_voice_reserve(2,300);throw new LogicException('duplicate accepted');}catch(RuntimeException $e){check(true,'one reservation per account');}
try{dialogue_voice_settle(1,$s['id'],100);throw new LogicException('cross account accepted');}catch(RuntimeException $e){check(true,'cross account settlement denied');}
check(dialogue_voice_settle(2,$s['id'],100)['balance_seconds']===3500,'unused reservation returned');
check(dialogue_voice_settle(2,$s['id'],100)['balance_seconds']===3500,'duplicate settlement idempotent');
try{dialogue_voice_settle(2,$s['id'],200);throw new LogicException('conflict accepted');}catch(RuntimeException $e){check(true,'conflicting settlement denied');}
q('INSERT INTO users VALUES (?)',[5]);
$ref5='dialogue:'.str_repeat('f',48);
q('INSERT INTO dialogue_orders VALUES (?,?,?,?,?)',[$ref5,5,1500000,3600,now_utc()]);
dialogue_sync_verified_payment(array_replace($p,['id'=>'5005','external_reference'=>$ref5]));
$short=dialogue_voice_reserve(5,37);
check(dialogue_balance(5)===3563,'short class reserves only available seconds');
check(dialogue_voice_settle(5,$short['id'],12)['balance_seconds']===3588,'short class returns unused seconds');
try{dialogue_voice_reserve(2,0);throw new LogicException('zero duration accepted');}catch(InvalidArgumentException $e){check(true,'zero duration rejected');}
try{dialogue_voice_reserve(2,901);throw new LogicException('excess duration accepted');}catch(InvalidArgumentException $e){check(true,'duration cap enforced');}
check(!dialogue_sales_enabled(),'commercial release still blocked');
