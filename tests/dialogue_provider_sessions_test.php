<?php
declare(strict_types=1);
require __DIR__.'/dialogue_voice_ledger_test.php';
require ROOT.'/src/dialogue_provider_sessions.php';
$s=dialogue_voice_reserve(2,300);
try{dialogue_provider_bind(1,$s['id'],'call_test');throw new LogicException('wrong owner');}catch(RuntimeException $e){check(true,'foreign provider mapping denied');}
dialogue_provider_bind(2,$s['id'],'call_test');
dialogue_provider_bind(2,$s['id'],'call_test');
try{dialogue_provider_request_stop(1,$s['id']);throw new LogicException('wrong owner');}catch(RuntimeException $e){check(true,'foreign stop denied');}
dialogue_provider_request_stop(2,$s['id']);
check(count(dialogue_provider_due())===1,'stop queued');
check(dialogue_balance(2)===3200,'stop request does not release balance');
check(dialogue_provider_verified_close('call_test',60)['balance_seconds']===3440,'verified closure settles');
check(dialogue_provider_verified_close('call_test',60)['balance_seconds']===3440,'closure replay safe');
check(count(dialogue_provider_due())===0,'closed call no longer due');
