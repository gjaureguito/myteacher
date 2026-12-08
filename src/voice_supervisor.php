<?php
declare(strict_types=1);
require_once __DIR__.'/voice_realtime.php';

/** Explicit migration; run after voice_wallet_schema() in staging. */
function voice_supervisor_schema(): void {
    $engine=db_is_sqlite()?'':' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    db()->exec("CREATE TABLE IF NOT EXISTS voice_provider_call (
      session_id VARCHAR(64) PRIMARY KEY, provider_id VARCHAR(200) NOT NULL UNIQUE,
      created_at BIGINT NOT NULL, termination_requested_at BIGINT NULL,
      termination_confirmed_at BIGINT NULL, last_attempt_at BIGINT NULL
    )$engine");
}
function voice_supervisor_register(string $sessionId,string $providerId): void {
    if(!preg_match('/^[A-Za-z0-9_-]{1,200}$/D',$providerId))throw new InvalidArgumentException('Invalid provider ID.');
    voice_wallet_transaction(function()use($sessionId,$providerId){
        $s=q_one('SELECT state FROM voice_session WHERE id=?',[$sessionId]);
        if(!$s || $s['state']!=='reserved')throw new RuntimeException('No active reservation.');
        $p=q_one('SELECT provider_id FROM voice_provider_call WHERE session_id=?',[$sessionId]);
        if($p){if($p['provider_id']!==$providerId)throw new RuntimeException('Provider mapping conflict.');return;}
        q('INSERT INTO voice_provider_call(session_id,provider_id,created_at) VALUES(?,?,?)',[$sessionId,$providerId,time()]);
    });
}
/** Request stop early (authenticated ownership must be checked by caller). */
function voice_supervisor_request_stop(string $sessionId,int $uid): void {
    q('UPDATE voice_provider_call SET termination_requested_at=COALESCE(termination_requested_at,?) WHERE session_id=? AND EXISTS(SELECT 1 FROM voice_session WHERE id=? AND user_id=? AND state=?)',[time(),$sessionId,$sessionId,$uid,'reserved']);
}
/** Single pass. Worker must run independently of HTTP/browser and be monitored.
 * Callback returns true ONLY when termination is confirmed by trusted provider evidence.
 * 'accepted' records an acknowledged request without confirming closure.
 * No refund or capacity release without trusted duration evidence.
 */
function voice_supervisor_tick(callable $terminate): array {
    $now=time();
    $rows=q_all("SELECT s.id,p.provider_id FROM voice_session s JOIN voice_provider_call p ON p.session_id=s.id
      WHERE s.state='reserved' AND p.termination_confirmed_at IS NULL
      AND (s.deadline<=? OR p.termination_requested_at IS NOT NULL)
      AND (p.last_attempt_at IS NULL OR p.last_attempt_at<=?)",[$now,$now-30]);
    $result=['confirmed'=>0,'accepted'=>0,'failed'=>0];
    foreach($rows as $row){
        $claimed=q('UPDATE voice_provider_call SET last_attempt_at=?,termination_requested_at=COALESCE(termination_requested_at,?) WHERE session_id=? AND termination_confirmed_at IS NULL AND (last_attempt_at IS NULL OR last_attempt_at<=?)',[$now,$now,$row['id'],$now-30])->rowCount();
        if($claimed!==1)continue;
        try{
            $outcome=$terminate($row['provider_id']);
            // HTTP acceptance is not trusted evidence of actual disconnection.
            if($outcome==='accepted'){$result['accepted']++;continue;}
            if($outcome!==true)throw new RuntimeException('Unconfirmed termination.');
            q('UPDATE voice_provider_call SET termination_confirmed_at=? WHERE session_id=? AND termination_confirmed_at IS NULL',[time(),$row['id']]);
            $result['confirmed']++;
        }catch(Throwable $e){$result['failed']++;error_log('Voice termination pending for session '.$row['id']);}
    }
    return $result;
}
/** Only a trusted provider metering path may supply duration. */
function voice_supervisor_settle(string $sessionId,int $providerSeconds): void {
    if(!q_val('SELECT termination_confirmed_at FROM voice_provider_call WHERE session_id=?',[$sessionId]))throw new RuntimeException('Termination not confirmed.');
    voice_session_settle($sessionId,$providerSeconds);
}
/** Surface stranded reservations instead of automatically refunding them. */
function voice_supervisor_pending(): array {
    return q_all("SELECT s.id,s.deadline,p.provider_id,p.termination_confirmed_at FROM voice_session s LEFT JOIN voice_provider_call p ON p.session_id=s.id WHERE s.state='reserved' AND s.deadline<=? ORDER BY s.deadline",[time()]);
}
