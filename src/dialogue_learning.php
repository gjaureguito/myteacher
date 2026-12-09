<?php
declare(strict_types=1);
require_once __DIR__.'/dialogue_billing.php';
function dialogue_learning_schema():void {
    $engine=db_is_sqlite()?'':' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    db()->exec("CREATE TABLE IF NOT EXISTS dialogue_learning_assessments (
      reservation_id VARCHAR(48) PRIMARY KEY,user_id BIGINT NOT NULL,level VARCHAR(4) NOT NULL,
      feedback TEXT NOT NULL,priorities TEXT NOT NULL,assessed_at BIGINT NOT NULL
    )$engine");
}
function dialogue_learning_profile(int $uid):?array {
    dialogue_learning_schema();
    $r=q_one('SELECT level,feedback,priorities,assessed_at FROM dialogue_learning_assessments WHERE user_id=? ORDER BY assessed_at DESC,reservation_id DESC LIMIT 1',[$uid]);
    if(!$r)return null;
    $r['priorities']=json_decode($r['priorities'],true,16,JSON_THROW_ON_ERROR);
    return $r;
}
/** Internal only. Accept a validated assessor result from a trusted transcript pipeline.
 * Neither the browser nor the student's claimed level can assign the profile. */
function dialogue_learning_record(int $uid,string $id,array $result):void {
    if(($result['sufficient']??null)!==true||!in_array($result['level']??null,['A1','A2','B1','B2','C1'],true)||!is_string($result['feedback']??null))throw new InvalidArgumentException('Insufficient assessment evidence.');
    dialogue_billing_schema();dialogue_learning_schema();
    $pdo=db();$pdo->beginTransaction();
    try{
        q('UPDATE users SET id=id WHERE id=?',[$uid]);
        if(!q_one("SELECT id FROM dialogue_voice_reservations WHERE id=? AND user_id=? AND state='settled'",[$id,$uid]))throw new RuntimeException('Assessment session not owned or not settled.');
        if(!q_one('SELECT reservation_id FROM dialogue_learning_assessments WHERE reservation_id=?',[$id])){
            $goals=[];foreach(array_slice(is_array($result['priorities']??null)?$result['priorities']:[],0,3) as $g){if(is_string($g))$goals[]=substr($g,0,300);}
            q('INSERT INTO dialogue_learning_assessments VALUES(?,?,?,?,?,?)',[$id,$uid,$result['level'],substr($result['feedback'],0,1800),json_encode($goals,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE),time()]);
        }
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function dialogue_learning_plan(int $uid):array {
    $profile=dialogue_learning_profile($uid);
    if(!$profile)return ['mode'=>'placement','level'=>'A1','seconds'=>300];
    return ['mode'=>'lesson','level'=>$profile['level'],'seconds'=>900];
}
