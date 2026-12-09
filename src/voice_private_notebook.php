<?php
declare(strict_types=1);
function private_notebook_schema(): void {
    private_voice_db_guard();
    db()->exec("CREATE TABLE IF NOT EXISTS voice_private_turn (call_id CHAR(48) NOT NULL, turn_key VARCHAR(180) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, seq INT NOT NULL, role VARCHAR(10) NOT NULL, words TEXT NOT NULL, complete TINYINT NOT NULL, updated_at BIGINT NOT NULL, PRIMARY KEY(call_id,turn_key), INDEX(call_id,seq)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function private_notebook_save(string $id,array $turns): int {
    private_voice_assert_owner($id);
    private_notebook_schema();
    if(!preg_match('/^[a-f0-9]{48}$/D',$id)||count($turns)>50)throw new InvalidArgumentException('Invalid transcript batch');
    $clean=[];$bytes=0;
    foreach($turns as $t){
        if(!is_array($t)||!is_string($t['key']??null)||!preg_match('/^[A-Za-z0-9:_-]{1,180}$/D',$t['key'])||!is_int($t['seq']??null)||$t['seq']<0||$t['seq']>=3000||!in_array($t['role']??null,['emma','student'],true)||!is_string($t['text']??null)||!is_bool($t['complete']??null))throw new InvalidArgumentException('Invalid transcript turn');
        $bytes+=strlen($t['text']);
        if(strlen($t['text'])>12000||$bytes>48000)throw new InvalidArgumentException('Transcript batch too large');
        $clean[]=$t;
    }
    $pdo=db();$pdo->beginTransaction();
    try{
        $call=q_one("SELECT id FROM voice_private_call WHERE id=? AND provider_id IS NOT NULL AND created_at>? FOR UPDATE",[$id,time()-86400]);
        if(!$call)throw new RuntimeException('Notebook session unavailable');
        foreach($clean as $t){
            q("INSERT INTO voice_private_turn(call_id,turn_key,seq,role,words,complete,updated_at) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE words=IF(complete=0 OR VALUES(complete)=1,VALUES(words),words),updated_at=VALUES(updated_at),complete=GREATEST(complete,VALUES(complete))",[$id,$t['key'],$t['seq'],$t['role'],$t['text'],$t['complete']?1:0,time()]);
        }
        $n=(int)q_val('SELECT COUNT(*) FROM voice_private_turn WHERE call_id=?',[$id]);
        if($n>3000)throw new RuntimeException('Notebook turn limit exceeded');
        $pdo->commit();return $n;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function private_notebook_index(): array {
    private_notebook_schema();
    return q_all("SELECT c.id AS id,c.created_at AS created_at,COUNT(t.turn_key) AS turns FROM voice_private_call c JOIN voice_private_turn t ON t.call_id=c.id WHERE c.user_id=? GROUP BY c.id,c.created_at ORDER BY c.created_at DESC LIMIT 100",[private_voice_account_id()]);
}
function private_notebook_read(string $id): array {
    private_voice_assert_owner($id);
    private_notebook_schema();
    if(!preg_match('/^[a-f0-9]{48}$/D',$id))throw new InvalidArgumentException('Invalid notebook');
    $rows=q_all('SELECT turn_key AS turn_id,seq,role,words AS text,complete FROM voice_private_turn WHERE call_id=? ORDER BY seq,turn_key',[$id]);
    foreach($rows as &$row){$row['complete']=(bool)$row['complete'];$row['seq']=(int)$row['seq'];}unset($row);
    return $rows;
}
