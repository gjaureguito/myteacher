<?php
declare(strict_types=1);
require __DIR__.'/dialogue_supervisor_test.php';
$x=dialogue_voice_reserve(3,300);
dialogue_provider_bind(3,$x['id'],'call_unverified');
$held=dialogue_balance(3);
q('UPDATE dialogue_voice_reservations SET deadline=? WHERE id=?',[time()-121,$x['id']]);
check(dialogue_supervisor_tick(static fn()=>['status'=>503])['released_unverified']>=1,'expired uncertain hold released');
check(dialogue_balance(3)===$held+300,'unverified minutes returned without charge');
check(q_val('SELECT state FROM dialogue_voice_reservations WHERE id=?',[$x['id']])==='unverified','uncertain call quarantined');
try{dialogue_voice_reserve(3,300);throw new LogicException('quarantine bypassed');}catch(RuntimeException $e){check(true,'new call blocked until reconciliation');}
check(dialogue_provider_verified_close('call_unverified',0)['used_seconds']===0,'confirmed closure clears quarantine without debit');

$z=dialogue_voice_reserve(3,300);dialogue_provider_bind(3,$z['id'],'call_no_meter');dialogue_provider_request_stop(3,$z['id']);
$held=dialogue_balance(3);
check(dialogue_supervisor_tick(static fn()=>['status'=>200])['closed_without_charge']===1,'successful hangup clears session without invented duration');
check(dialogue_balance(3)===$held+300,'all unverifiable minutes returned');
check(q_val('SELECT state FROM dialogue_voice_reservations WHERE id=?',[$z['id']])==='settled','successful hangup no longer blocks another class');

$old=dialogue_voice_reserve(3,300);$held=dialogue_balance(3);
q('UPDATE dialogue_voice_reservations SET created_at=?,deadline=? WHERE id=?',[time()-3721,time()-3421,$old['id']]);
check(dialogue_supervisor_tick(static fn()=>['status'=>503])['expired_without_charge']===1,'provider maximum expiration clears orphan reservation');
check(dialogue_balance(3)===$held+300,'expired orphan returns full hold');
check(q_val('SELECT state FROM dialogue_voice_reservations WHERE id=?',[$old['id']])==='settled','expired orphan no longer blocks account');

$missing=dialogue_voice_reserve(3,300);dialogue_provider_bind(3,$missing['id'],'call_missing');dialogue_provider_request_stop(3,$missing['id']);
$held=dialogue_balance(3);
check(dialogue_supervisor_tick(static fn()=>['status'=>404])['not_found']>=1,'missing call recorded separately');
check(dialogue_balance(3)===$held+300,'missing call releases local hold immediately');
check(q_val('SELECT state FROM dialogue_voice_reservations WHERE id=?',[$missing['id']])==='missing','missing call remains under provider review');
q('UPDATE dialogue_voice_reservations SET deadline=? WHERE id=?',[time()-121,$missing['id']]);
q('UPDATE dialogue_voice_stop_attempts SET last_attempt=? WHERE reservation_id=?',[time()-16,$missing['id']]);
check(dialogue_supervisor_tick(static fn()=>['status'=>404])['closed_without_charge']>=1,'expired unavailable call no longer blocks account');
check(dialogue_balance(3)===$held+300,'reconciliation does not release minutes twice');
