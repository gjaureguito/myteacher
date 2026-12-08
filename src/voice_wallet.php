<?php
declare(strict_types=1);
require_once __DIR__.'/voice_academy.php';

// Explicit staging migration only. No legacy credits are imported automatically.
function voice_wallet_schema(): void {
    $engine=db_is_sqlite()?'':' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    db()->exec("CREATE TABLE IF NOT EXISTS voice_gate (id INT PRIMARY KEY, touched INT NOT NULL DEFAULT 0)$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS voice_wallet (user_id BIGINT PRIMARY KEY, seconds BIGINT NOT NULL DEFAULT 0)$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS voice_credit (reference VARCHAR(100) PRIMARY KEY,user_id BIGINT NOT NULL,seconds INT NOT NULL,created_at BIGINT NOT NULL)$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS voice_session (id VARCHAR(64) PRIMARY KEY,user_id BIGINT NOT NULL,teacher VARCHAR(20) NOT NULL,level VARCHAR(4) NOT NULL,reserved_seconds INT NOT NULL,used_seconds INT NULL,state VARCHAR(20) NOT NULL,created_at BIGINT NOT NULL,deadline BIGINT NOT NULL)$engine");
    $insert=db_is_sqlite()?'INSERT OR IGNORE':'INSERT IGNORE';
    q("$insert INTO voice_gate(id,touched) VALUES(1,0)");
}
function voice_wallet_transaction(callable $work): mixed {
    $pdo=db();$pdo->beginTransaction();
    try {
        // Serialize all grants, reservations and settlement across replicas.
        q('UPDATE voice_gate SET touched=1 WHERE id=1');
        if (!q_val('SELECT touched FROM voice_gate WHERE id=1')) throw new RuntimeException('Voice schema not initialized.');
        $result=$work();$pdo->commit();return $result;
    } catch(Throwable $e) {if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
// Internal only: caller must verify settled provider payment, currency and amount.
function voice_wallet_credit(int $uid,string $reference,int $seconds): void {
    if($uid<1 || !preg_match('/^[A-Za-z0-9:_-]{1,100}$/D',$reference) || !isset(voice_academy_packs()[$seconds])) throw new InvalidArgumentException('Invalid credit.');
    voice_wallet_transaction(function()use($uid,$reference,$seconds){
        $old=q_one('SELECT user_id,seconds FROM voice_credit WHERE reference=?',[$reference]);
        if($old){if((int)$old['user_id']!==$uid || (int)$old['seconds']!==$seconds)throw new RuntimeException('Credit reference conflict.');return;}
        $insert=db_is_sqlite()?'INSERT OR IGNORE':'INSERT IGNORE';
        q("$insert INTO voice_wallet(user_id,seconds) VALUES(?,0)",[$uid]);
        q('INSERT INTO voice_credit(reference,user_id,seconds,created_at) VALUES(?,?,?,?)',[$reference,$uid,$seconds,time()]);
        q('UPDATE voice_wallet SET seconds=seconds+? WHERE user_id=?',[$seconds,$uid]);
    });
}
function voice_wallet_balance(int $uid): int {
    return (int)q_val('SELECT seconds FROM voice_wallet WHERE user_id=?',[$uid]);
}
function voice_session_reserve(int $uid,string $teacher,string $level,int $seconds): array {
    if(!voice_academy_enabled())throw new RuntimeException('Voice service disabled.');
    voice_academy_instructions($teacher,$level);
    if($uid<1 || $seconds<1 || $seconds>600)throw new InvalidArgumentException('Invalid session duration.');
    return voice_wallet_transaction(function()use($uid,$teacher,$level,$seconds){
        // Expired reservations remain occupied until provider termination is confirmed.
        if(q_val("SELECT COUNT(*) FROM voice_session WHERE user_id=? AND state='reserved'",[$uid]))throw new RuntimeException('Existing session.');
        if((int)q_val("SELECT COUNT(*) FROM voice_session WHERE state='reserved'")>=VOICE_ACADEMY_MAX_CONCURRENT)throw new RuntimeException('Capacity reached.');
        if(q('UPDATE voice_wallet SET seconds=seconds-? WHERE user_id=? AND seconds>=?',[$seconds,$uid,$seconds])->rowCount()!==1)throw new RuntimeException('Insufficient balance.');
        $id=bin2hex(random_bytes(24));$now=time();$deadline=$now+$seconds;
        q("INSERT INTO voice_session(id,user_id,teacher,level,reserved_seconds,state,created_at,deadline) VALUES(?,?,?,?,?,'reserved',?,?)",[$id,$uid,$teacher,$level,$seconds,$now,$deadline]);
        return ['id'=>$id,'deadline'=>$deadline,'reserved_seconds'=>$seconds];
    });
}
// Internal only, after confirmed provider disconnect; never trust client time.
function voice_session_settle(string $id,int $providerSeconds): void {
    if($providerSeconds<0)throw new InvalidArgumentException('Invalid duration.');
    voice_wallet_transaction(function()use($id,$providerSeconds){
        $s=q_one('SELECT * FROM voice_session WHERE id=?',[$id]);
        if(!$s)throw new RuntimeException('Unknown session.');
        if($s['state']==='settled')return;
        if($s['state']!=='reserved')throw new RuntimeException('Invalid state.');
        $reserved=(int)$s['reserved_seconds'];$used=min($reserved,$providerSeconds);
        q('UPDATE voice_wallet SET seconds=seconds+? WHERE user_id=?',[$reserved-$used,$s['user_id']]);
        q("UPDATE voice_session SET state='settled',used_seconds=? WHERE id=?",[$used,$id]);
        if($providerSeconds>$reserved)error_log('Voice provider exceeded authorized duration: '.$id);
    });
}
