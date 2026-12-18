<?php
declare(strict_types=1);
require_once __DIR__.'/dialogue_voice_ledger.php';

/** Internal staging integration; these functions are not public endpoints. */
function dialogue_provider_bind(int $uid,string $reservation,string $providerId):void {
    if(!preg_match('/^[a-f0-9]{48}$/D',$reservation)||!preg_match('/^[A-Za-z0-9_-]{1,200}$/D',$providerId))throw new InvalidArgumentException('Invalid provider mapping.');
    dialogue_billing_schema();
    $pdo=db();$pdo->beginTransaction();
    try {
        q('UPDATE users SET id=id WHERE id=?',[$uid]);
        $s=q_one('SELECT state FROM dialogue_voice_reservations WHERE id=? AND user_id=?',[$reservation,$uid]);
        if(!$s||$s['state']!=='reserved')throw new RuntimeException('Reservation unavailable.');
        $old=q_one('SELECT provider_id FROM dialogue_provider_sessions WHERE reservation_id=?',[$reservation]);
        if($old){if($old['provider_id']!==$providerId)throw new RuntimeException('Provider mapping conflict.');}
        else q('INSERT INTO dialogue_provider_sessions(reservation_id,provider_id) VALUES(?,?)',[$reservation,$providerId]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function dialogue_provider_request_stop(int $uid,string $reservation):void {
    dialogue_billing_schema();
    if(!q_one('SELECT id FROM dialogue_voice_reservations WHERE id=? AND user_id=?',[$reservation,$uid]))throw new RuntimeException('Session not found.');
    q('UPDATE dialogue_provider_sessions SET stop_requested_at=COALESCE(stop_requested_at,?) WHERE reservation_id=?',[time(),$reservation]);
}
function dialogue_provider_due():array {
    dialogue_billing_schema();
    return q_all("SELECT r.id,r.user_id,r.deadline,p.provider_id FROM dialogue_voice_reservations r JOIN dialogue_provider_sessions p ON p.reservation_id=r.id WHERE r.state IN ('reserved','unverified','missing') AND p.closed_at IS NULL AND (r.deadline<=? OR p.stop_requested_at IS NOT NULL)",[time()]);
}
/** Only a trusted provider event consumer may invoke this function. A hangup
 * HTTP acknowledgment or browser timestamp is not sufficient evidence.
 * Persist the evidence first; a crash before settlement can be retried. */
function dialogue_provider_verified_close(string $providerId,int $seconds):array {
    if($seconds<0)throw new InvalidArgumentException('Invalid duration.');
    dialogue_billing_schema();
    $row=q_one('SELECT r.id,r.user_id FROM dialogue_provider_sessions p JOIN dialogue_voice_reservations r ON r.id=p.reservation_id WHERE p.provider_id=?',[$providerId]);
    if(!$row)throw new RuntimeException('Provider session not found.');
    q('UPDATE dialogue_provider_sessions SET closed_at=?,verified_seconds=? WHERE provider_id=? AND closed_at IS NULL',[time(),$seconds,$providerId]);
    $saved=q_one('SELECT verified_seconds FROM dialogue_provider_sessions WHERE provider_id=?',[$providerId]);
    if((int)$saved['verified_seconds']!==$seconds)throw new RuntimeException('Conflicting provider evidence.');
    // Once a hold was released without charge, later proof resolves the
    // quarantine but never retroactively debits returned credit.
    $pdo=db();$pdo->beginTransaction();
    try{
        q('UPDATE users SET id=id WHERE id=?',[(int)$row['user_id']]);
        $r=q_one('SELECT state,used_seconds FROM dialogue_voice_reservations WHERE id=?',[$row['id']]);
        if(in_array($r['state'],['unverified','missing'],true)){
            q("UPDATE dialogue_voice_reservations SET state='settled' WHERE id=?",[$row['id']]);
            $balance=dialogue_balance((int)$row['user_id']);$pdo->commit();
            return ['used_seconds'=>(int)$r['used_seconds'],'balance_seconds'=>$balance];
        }
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    return dialogue_voice_settle((int)$row['user_id'],$row['id'],$seconds);
}
