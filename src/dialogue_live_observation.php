<?php
declare(strict_types=1);
require_once __DIR__.'/dialogue_provider_sessions.php';

/** Server-observed connected class time, not speech duration.
 * Gaps, initialization and observations after the stop request are not charged.
 * This records evidence only; transport shutdown must be confirmed separately. */
function dialogue_observe_connected(string $providerId,?int $now=null):void {
    dialogue_billing_schema();$now=$now??time();
    $r=q_one("SELECT r.id,r.user_id,r.deadline FROM dialogue_provider_sessions p JOIN dialogue_voice_reservations r ON r.id=p.reservation_id WHERE p.provider_id=? AND r.state='reserved' AND p.stop_requested_at IS NULL AND p.closed_at IS NULL",[$providerId]);
    if(!$r||$now>=(int)$r['deadline'])return;
    $pdo=db();$pdo->beginTransaction();
    try{
        q('UPDATE users SET id=id WHERE id=?',[$r['user_id']]);
        $live=q_one("SELECT r.id FROM dialogue_voice_reservations r JOIN dialogue_provider_sessions p ON p.reservation_id=r.id WHERE r.id=? AND r.state='reserved' AND p.stop_requested_at IS NULL AND p.closed_at IS NULL",[$r['id']]);
        if(!$live){$pdo->commit();return;}
        $old=q_one('SELECT last_seen,active_seconds FROM dialogue_live_observation WHERE reservation_id=?',[$r['id']]);
        if(!$old)q('INSERT INTO dialogue_live_observation VALUES(?,?,?,0)',[$r['id'],$now,$now]);
        elseif($now>(int)$old['last_seen']){
            $gap=$now-(int)$old['last_seen'];
            q('UPDATE dialogue_live_observation SET last_seen=?,active_seconds=? WHERE reservation_id=?',[$now,(int)$old['active_seconds']+($gap<=8?$gap:0),$r['id']]);
        }
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function dialogue_observed_seconds(string $id):int {
    dialogue_billing_schema();
    return (int)q_val('SELECT COALESCE(MAX(active_seconds),0) FROM dialogue_live_observation WHERE reservation_id=?',[$id]);
}

/** Sideband liveness is separate from billable connection observations. */
function dialogue_student_presence_schema():void {
    $engine=db_is_sqlite()?'':' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    db()->exec("CREATE TABLE IF NOT EXISTS dialogue_sideband_presence (
        reservation_id VARCHAR(48) PRIMARY KEY, seen_at BIGINT NOT NULL
    )$engine");
}
function dialogue_sideband_pulse(string $providerId):void {
    dialogue_student_presence_schema();
    $row=q_one("SELECT r.id FROM dialogue_provider_sessions p JOIN dialogue_voice_reservations r ON HEX(r.id)=HEX(p.reservation_id) WHERE p.provider_id=? AND r.state='reserved' AND p.stop_requested_at IS NULL",[$providerId]);
    if(!$row)return;
    $insert=db_is_sqlite()?'INSERT OR IGNORE':'INSERT IGNORE';
    q("$insert INTO dialogue_sideband_presence(reservation_id,seen_at) VALUES(?,?)",[$row['id'],time()]);
    q('UPDATE dialogue_sideband_presence SET seen_at=? WHERE reservation_id=?',[time(),$row['id']]);
}
