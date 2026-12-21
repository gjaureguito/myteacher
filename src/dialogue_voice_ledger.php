<?php
declare(strict_types=1);
require_once __DIR__.'/dialogue_billing.php';

/** Release expired holds using the existing observed-time accounting path.
 * Provider cleanup can continue independently for unverified calls. */
function dialogue_voice_reconcile_expired(int $uid):void {
    dialogue_billing_schema();
    foreach(q_all("SELECT id FROM dialogue_voice_reservations WHERE user_id=? AND state='reserved' AND deadline<=?",[$uid,time()-120]) as $row){
        dialogue_voice_release_unverified($uid,$row['id']);
    }
}

/** Internal ledger only. No browser-callable settlement endpoint. */
function dialogue_voice_reserve(int $uid,int $seconds): array {
    if($uid<1||$seconds<1||$seconds>900)throw new InvalidArgumentException('Invalid voice reservation.');
    dialogue_billing_schema();
    dialogue_voice_reconcile_expired($uid);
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
            if($used>0 && !dialogue_unlimited_credit($uid))q('INSERT INTO dialogue_usage(request_key,user_id,seconds,created_at) VALUES(?,?,?,?)',[hash('sha256','voice:'.$id),$uid,$used,now_utc()]);
            q("UPDATE dialogue_voice_reservations SET state='settled',used_seconds=? WHERE id=? AND user_id=? AND state='reserved'",[$used,$id,$uid]);
        }else throw new RuntimeException('Invalid reservation state.');
        $balance=dialogue_balance($uid);
        $pdo->commit();return ['used_seconds'=>$used,'balance_seconds'=>$balance];
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

/** Persist observed connected time exactly once under the existing per-user lock.
 * This is measured class time, not provider-verified speech duration. */
function dialogue_voice_record_observed_locked(int $uid,string $id):int {
    $r=q_one("SELECT reserved_seconds,state FROM dialogue_voice_reservations WHERE id=? AND user_id=?",[$id,$uid]);
    if(!$r||$r['state']!=='reserved')return 0;
    $observed=(int)q_val('SELECT COALESCE(MAX(active_seconds),0) FROM dialogue_live_observation WHERE reservation_id=?',[$id]);
    $used=max(0,min((int)$r['reserved_seconds'],$observed));
    if($used>0 && !dialogue_unlimited_credit($uid))q('INSERT INTO dialogue_usage(request_key,user_id,seconds,created_at) VALUES(?,?,?,?)',[hash('sha256','voice:'.$id),$uid,$used,now_utc()]);
    return $used;
}

/** Release unused funds, but prohibit further provider calls until reconciliation.
 * Only recorded connected time is charged; no provider closure is fabricated. */
function dialogue_voice_release_unverified(int $uid,string $id):bool {
    dialogue_billing_schema();$pdo=db();$pdo->beginTransaction();
    try{
        q('UPDATE users SET id=id WHERE id=?',[$uid]);
        $r=q_one("SELECT id FROM dialogue_voice_reservations WHERE id=? AND user_id=? AND state='reserved' AND deadline<=?",[$id,$uid,time()-120]);
        if(!$r){$pdo->commit();return false;}
        if(q_one('SELECT reservation_id FROM dialogue_provider_sessions WHERE reservation_id=? AND closed_at IS NOT NULL',[$id])){$pdo->commit();return false;}
        $used=dialogue_voice_record_observed_locked($uid,$id);
        q("UPDATE dialogue_voice_reservations SET state='unverified',used_seconds=? WHERE id=? AND user_id=?",[$used,$id,$uid]);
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

/** Close a terminated call using only time already recorded by the meter. */
function dialogue_voice_close_observed(int $uid,string $id):bool {
    dialogue_billing_schema();$pdo=db();$pdo->beginTransaction();
    try{
        q('UPDATE users SET id=id WHERE id=?',[$uid]);
        $r=q_one("SELECT state,used_seconds FROM dialogue_voice_reservations WHERE id=? AND user_id=?",[$id,$uid]);
        if(!$r||!in_array($r['state'],['reserved','unverified','missing'],true)){$pdo->commit();return false;}
        if(q_one('SELECT reservation_id FROM dialogue_provider_sessions WHERE reservation_id=? AND closed_at IS NOT NULL',[$id])){$pdo->commit();return false;}
        $used=$r['state']==='reserved'?dialogue_voice_record_observed_locked($uid,$id):(int)$r['used_seconds'];
        q("UPDATE dialogue_voice_reservations SET state='settled',used_seconds=? WHERE id=? AND user_id=?",[$used,$id,$uid]);
        $pdo->commit();return true;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

/** Release the local hold after the authenticated hangup endpoint returns 404.
 * The provider mapping remains open for supervisor reconciliation. */
function dialogue_voice_release_missing_call(int $uid,string $id):bool {
    dialogue_billing_schema();$pdo=db();$pdo->beginTransaction();
    try{
        q('UPDATE users SET id=id WHERE id=?',[$uid]);
        $r=q_one("SELECT r.state,p.stop_requested_at,p.closed_at FROM dialogue_voice_reservations r JOIN dialogue_provider_sessions p ON HEX(p.reservation_id)=HEX(r.id) WHERE r.id=? AND r.user_id=?",[$id,$uid]);
        if(!$r||!in_array($r['state'],['reserved','unverified'],true)||$r['stop_requested_at']===null||$r['closed_at']!==null){$pdo->commit();return false;}
        $used=$r['state']==='reserved'?dialogue_voice_record_observed_locked($uid,$id):(int)q_val('SELECT used_seconds FROM dialogue_voice_reservations WHERE id=? AND user_id=?',[$id,$uid]);
        q("UPDATE dialogue_voice_reservations SET state='missing',used_seconds=? WHERE id=? AND user_id=?",[$used,$id,$uid]);
        $pdo->commit();return true;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
