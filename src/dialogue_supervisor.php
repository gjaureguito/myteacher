<?php
declare(strict_types=1);
require_once __DIR__.'/dialogue_realtime.php';

/** Internal supervisor. A hangup acknowledgement is NOT settlement evidence. */
function dialogue_supervisor_healthy():bool {
    dialogue_billing_schema();
    return (int)q_val('SELECT heartbeat FROM dialogue_voice_supervisor WHERE id=1')>=time()-15;
}
function dialogue_supervisor_tick(callable $terminate):array {
    dialogue_billing_schema();
    q('UPDATE dialogue_voice_supervisor SET heartbeat=? WHERE id=1',[time()]);
    $result=['accepted'=>0,'unconfirmed'=>0,'skipped'=>0,'released_unverified'=>0];
    foreach(dialogue_provider_due() as $row){
        $id=$row['id'];$now=time();
        $pdo=db();$pdo->beginTransaction();
        try {
            q('UPDATE users SET id=id WHERE id=?',[(int)$row['user_id']]);
            $old=q_one('SELECT last_attempt FROM dialogue_voice_stop_attempts WHERE reservation_id=?',[$id]);
            if($old&&(int)$old['last_attempt']>$now-15){
                $pdo->commit();$result['skipped']++;continue;
            }
            if($old)q("UPDATE dialogue_voice_stop_attempts SET last_attempt=?,outcome='attempting' WHERE reservation_id=?",[$now,$id]);
            else q("INSERT INTO dialogue_voice_stop_attempts VALUES(?,?,'attempting')",[$id,$now]);
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        try {
            $response=$terminate($row['provider_id']);
            $status=(int)($response['status']??0);
            $outcome=$status>=200&&$status<300?'accepted':'unconfirmed';
        }catch(Throwable $e){$outcome='unconfirmed';}
        q('UPDATE dialogue_voice_stop_attempts SET outcome=? WHERE reservation_id=? AND last_attempt=?',[$outcome,$id,$now]);
        $result[$outcome]++;
        // Never release reserved credit merely because a termination request was accepted.
        q('UPDATE dialogue_voice_supervisor SET heartbeat=? WHERE id=1',[time()]);
    }
    // Resume settlement after crashes only from previously persisted trusted evidence.
    foreach(q_all("SELECT p.provider_id,p.verified_seconds FROM dialogue_provider_sessions p JOIN dialogue_voice_reservations r ON r.id=p.reservation_id WHERE p.closed_at IS NOT NULL AND p.verified_seconds IS NOT NULL AND r.state='reserved'") as $row){
        dialogue_provider_verified_close($row['provider_id'],(int)$row['verified_seconds']);
    }
    // Customer-protective reconciliation: after the deadline and a grace period,
    // release the wallet hold without charging unverified time. Quarantine the
    // call separately; it must not be treated as a confirmed provider closure.
    foreach(q_all("SELECT id,user_id FROM dialogue_voice_reservations WHERE state='reserved' AND deadline<=?",[time()-120]) as $row){
        if(dialogue_voice_release_unverified((int)$row['user_id'],$row['id']))$result['released_unverified']++;
    }
    q('UPDATE dialogue_voice_supervisor SET heartbeat=? WHERE id=1',[time()]);
    return $result;
}
