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
    $result=['accepted'=>0,'unconfirmed'=>0,'skipped'=>0,'released_unverified'=>0,'closed_without_charge'=>0,'expired_without_charge'=>0,'not_found'=>0];
    // A Realtime session has a 60-minute maximum. Add two minutes for
    // creation transit and clock uncertainty. This is expiry, not verified usage.
    foreach(q_all("SELECT id,user_id FROM dialogue_voice_reservations WHERE state IN ('reserved','unverified') AND created_at<=?",[time()-3720]) as $expired){
        if(dialogue_voice_close_observed((int)$expired['user_id'],$expired['id'])){
            $result['expired_without_charge']++;
            error_log('Dialogue reservation expired; recorded usage reconciled: '.$expired['id']);
        }
    }
    // One-time reconciliation of the explicit HTTP 403 model_not_found
    // recorded on 2026-12-09 21:50:11 ART, before rejection handling shipped.
    // No successful SDP or verified duration existed for this exact request.
    $rejected=q_one("SELECT id,user_id FROM dialogue_voice_reservations WHERE id=? AND state IN ('reserved','unverified')",['288596538ad38cbd68306181b51ad197383b0485730c6cda']);
    if($rejected&&dialogue_voice_close_without_charge((int)$rejected['user_id'],$rejected['id'])){
        $result['closed_without_charge']++;
        error_log('Dialogue legacy rejected request released without debit: '.$rejected['id']);
    }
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
            $outcome=$status>=200&&$status<300?'accepted':($status===404?'not_found':'unconfirmed');
        }catch(Throwable $e){$outcome='unconfirmed';}
        q('UPDATE dialogue_voice_stop_attempts SET outcome=? WHERE reservation_id=? AND last_attempt=?',[$outcome,$id,$now]);
        $result[$outcome]++;
        if($outcome==='unconfirmed')error_log('Dialogue provider hangup unresolved: HTTP '.($status??0));
        // The provider hangup endpoint ends an active call. A successful response
        // is sufficient to stop blocking the account, not to infer billable duration.
        if($outcome==='not_found'){
            // Only release missing calls after their allocated deadline and grace.
            // A 404 is not verified consumption or proof of a successful hangup.
            if((int)$row['deadline']<=time()-120 && dialogue_voice_close_observed((int)$row['user_id'],$id)){
                $result['closed_without_charge']++;
                error_log('Dialogue unavailable expired call released; recorded usage reconciled: '.$id);
            }
        }
        if($outcome==='accepted'&&dialogue_voice_close_observed((int)$row['user_id'],$id))$result['closed_without_charge']++;
        q('UPDATE dialogue_voice_supervisor SET heartbeat=? WHERE id=1',[time()]);
    }
    // Recover successful hangups persisted before an interrupted settlement.
    foreach(q_all("SELECT r.id,r.user_id FROM dialogue_voice_reservations r JOIN dialogue_voice_stop_attempts a ON a.reservation_id=r.id WHERE r.state IN ('reserved','unverified') AND a.outcome='accepted'") as $row){
        if(dialogue_voice_close_observed((int)$row['user_id'],$row['id']))$result['closed_without_charge']++;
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
