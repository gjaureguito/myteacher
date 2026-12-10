<?php
declare(strict_types=1);
require_once __DIR__.'/dialogue_billing.php';

/** Internal ledger only. No browser-callable settlement endpoint. */
function dialogue_voice_reserve(int $uid,int $seconds): array {
    if($uid<1||!in_array($seconds,[300,900],true))throw new InvalidArgumentException('Invalid voice reservation.');
    dialogue_billing_schema();
    $pdo=db();$pdo->beginTransaction();
    try{
        q('UPDATE users SET id=id WHERE id=?',[$uid]);
        if(!q_one('SELECT id FROM users WHERE id=?',[$uid]))throw new RuntimeException('Unknown account.');
        if(q_val("SELECT COUNT(*) FROM dialogue_voice_reservations WHERE user_id=? AND state IN ('reserved','unverified')",[$uid]))throw new RuntimeException('An existing voice session requires settlement.');
        if(dialogue_balance($uid)<$seconds)throw new RuntimeException('Insufficient conversation balance.');
        $id=bin2hex(random_bytes(24));$now=time();
        q("INSERT INTO dialogue_voice_reservations(id,user_id,reserved_seconds,state,created_at,deadline) VALUES(?,?,?,'reserved',?,?)",[$id,$uid,$seconds,$now,$now+$seconds]);
        $pdo->commit();
        return ['id'=>$id,'user_id'=>$uid,'reserved_seconds'=>$seconds,'deadline'=>$now+$seconds];
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
/** Internal only: invoke after trusted provider duration and closure verification.
 * Do not infer duration from browser timers or hangup acceptance.
 */
function dialogue_voice_settle(int $uid,string $id,int $verifiedSeconds): array {
    if($uid<1||!preg_match('/^[a-f0-9]{48}$/D',$id)||$verifiedSeconds<0)throw new InvalidArgumentException('Invalid settlement.');
    dialogue_billing_schema();
    $pdo=db();$pdo->beginTransaction();
    try{
        q('UPDATE users SET id=id WHERE id=?',[$uid]);
        $s=q_one('SELECT * FROM dialogue_voice_reservations WHERE id=? AND user_id=?',[$id,$uid]);
        if(!$s)throw new RuntimeException('Session not found.');
        $used=min($verifiedSeconds,(int)$s['reserved_seconds']);
        if($s['state']==='settled'){
            if((int)$s['used_seconds']!==$used)throw new RuntimeException('Conflicting settlement.');
        }elseif($s['state']==='reserved'){
            if($used>0)q('INSERT INTO dialogue_usage(request_key,user_id,seconds,created_at) VALUES(?,?,?,?)',[hash('sha256','voice:'.$id),$uid,$used,now_utc()]);
            q("UPDATE dialogue_voice_reservations SET state='settled',used_seconds=? WHERE id=? AND user_id=? AND state='reserved'",[$used,$id,$uid]);
        }else throw new RuntimeException('Invalid reservation state.');
        $balance=dialogue_balance($uid);
        $pdo->commit();return ['used_seconds'=>$used,'balance_seconds'=>$balance];
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

/** Release funds, but prohibit further provider calls until reconciliation.
 * No unverified consumption is charged and no provider closure is fabricated. */
function dialogue_voice_release_unverified(int $uid,string $id):bool {
    dialogue_billing_schema();$pdo=db();$pdo->beginTransaction();
    try{
        q('UPDATE users SET id=id WHERE id=?',[$uid]);
        $r=q_one("SELECT id FROM dialogue_voice_reservations WHERE id=? AND user_id=? AND state='reserved' AND deadline<=?",[$id,$uid,time()-120]);
        if(!$r){$pdo->commit();return false;}
        if(q_one('SELECT reservation_id FROM dialogue_provider_sessions WHERE reservation_id=? AND closed_at IS NOT NULL',[$id])){$pdo->commit();return false;}
        q("UPDATE dialogue_voice_reservations SET state='unverified',used_seconds=0 WHERE id=? AND user_id=?",[$id,$uid]);
        $pdo->commit();return true;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

/** A terminated call with no reliable duration is closed without a debit.
 * Record transport outcome separately from provider-verified usage. */
function dialogue_voice_close_without_charge(int $uid,string $id):bool {
    dialogue_billing_schema();$pdo=db();$pdo->beginTransaction();
    try{
        q('UPDATE users SET id=id WHERE id=?',[$uid]);
        $r=q_one("SELECT state FROM dialogue_voice_reservations WHERE id=? AND user_id=?",[$id,$uid]);
        if(!$r||!in_array($r['state'],['reserved','unverified'],true)){$pdo->commit();return false;}
        if(q_one('SELECT reservation_id FROM dialogue_provider_sessions WHERE reservation_id=? AND closed_at IS NOT NULL',[$id])){$pdo->commit();return false;}
        q("UPDATE dialogue_voice_reservations SET state='settled',used_seconds=0 WHERE id=? AND user_id=?",[$id,$uid]);
        $pdo->commit();return true;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
