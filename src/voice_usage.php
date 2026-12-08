<?php
declare(strict_types=1);
require_once __DIR__.'/voice_wallet.php';

/** Explicit staging migration only, no provider calls. */
function voice_usage_schema(): void {
    $engine=db_is_sqlite()?'':' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    db()->exec("CREATE TABLE IF NOT EXISTS voice_usage (
        session_id VARCHAR(64) NOT NULL,response_id VARCHAR(200) NOT NULL,
        mode VARCHAR(12) NOT NULL,input_tokens BIGINT NULL,output_tokens BIGINT NULL,
        input_audio_tokens BIGINT NULL,output_audio_tokens BIGINT NULL,
        cached_input_tokens BIGINT NULL,created_at BIGINT NOT NULL,
        PRIMARY KEY(session_id,response_id)
    )$engine");
}

/** Internal only: input must originate from an authenticated server-side provider observer.
 * Never expose this function as a browser or public webhook endpoint.
 * Missing usage remains NULL, not zero. No credit changes or monetary estimates.
 */
function voice_usage_record(string $providerId,array $event): bool {
    if(!preg_match('/^[A-Za-z0-9_-]{1,200}$/D',$providerId))throw new InvalidArgumentException('Invalid provider ID.');
    $rid=$event['responseId']??null;
    if(($event['kind']??null)!=='response.done'||!is_string($rid)||!preg_match('/^[A-Za-z0-9_-]{1,200}$/D',$rid))return false;
    $values=[];
    foreach(['inputTokens','outputTokens','inputAudioTokens','outputAudioTokens','cachedInputTokens'] as $key){
        $v=$event[$key]??null;
        if($v!==null&&(!is_int($v)||$v<0||$v>9007199254740991))throw new InvalidArgumentException('Invalid usage count.');
        $values[]=$v;
    }
    if(($values[0]!==null&&$values[2]!==null&&$values[2]>$values[0])||
       ($values[1]!==null&&$values[3]!==null&&$values[3]>$values[1])||
       ($values[0]!==null&&$values[4]!==null&&$values[4]>$values[0]))throw new InvalidArgumentException('Inconsistent usage.');
    return voice_wallet_transaction(function()use($providerId,$rid,$values){
        $s=q_one('SELECT p.session_id FROM voice_provider_call p JOIN voice_session s ON s.id=p.session_id WHERE p.provider_id=?',[$providerId]);
        if(!$s)throw new RuntimeException('Unmapped provider call.');
        $sid=$s['session_id'];
        $mode=q_one('SELECT session_id FROM voice_test_session WHERE session_id=?',[$sid])?'testing':'commercial';
        $old=q_one('SELECT * FROM voice_usage WHERE session_id=? AND response_id=?',[$sid,$rid]);
        if($old){
            foreach(['input_tokens','output_tokens','input_audio_tokens','output_audio_tokens','cached_input_tokens'] as $i=>$key){
                $prior=$old[$key]===null?null:(int)$old[$key];
                if($prior!==$values[$i])throw new RuntimeException('Usage replay conflict; reconcile manually.');
            }
            return false;
        }
        q('INSERT INTO voice_usage(session_id,response_id,mode,input_tokens,output_tokens,input_audio_tokens,output_audio_tokens,cached_input_tokens,created_at) VALUES(?,?,?,?,?,?,?,?,?)',[$sid,$rid,$mode,...$values,time()]);
        return true;
    });
}

/** Observed token totals only; incomplete event coverage is not a provider invoice. */
function voice_usage_totals(string $mode): array {
    if(!in_array($mode,['testing','commercial'],true))throw new InvalidArgumentException('Invalid usage mode.');
    return q_one('SELECT COUNT(*) AS responses, COUNT(DISTINCT session_id) AS sessions, SUM(input_tokens) AS input_tokens, SUM(output_tokens) AS output_tokens, SUM(input_audio_tokens) AS input_audio_tokens, SUM(output_audio_tokens) AS output_audio_tokens, SUM(cached_input_tokens) AS cached_input_tokens, COUNT(input_tokens) AS known_input, COUNT(output_tokens) AS known_output FROM voice_usage WHERE mode=?',[$mode])??[];
}
