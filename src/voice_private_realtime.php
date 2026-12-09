<?php
declare(strict_types=1);
require_once __DIR__.'/voice_academy.php';
require_once __DIR__.'/voice_private_learning.php';
require_once __DIR__.'/voice_private_curriculum.php';
// Production pilot is intentionally disabled until cross-account and provider tests pass.
const EMMA_ACCOUNT_PILOT_READY = false;
function private_voice_account_pilot(): bool {
    return EMMA_ACCOUNT_PILOT_READY && env('VOICE_STAGING','0') !== '1'
        && env('EMMA_ACCOUNT_PILOT','0') === '1';
}
function private_voice_account_authorized(): bool {
    if (!private_voice_account_pilot() || !is_https()) return false;
    $user = current_user();
    return $user && tutor_free_access($user);
}
function private_voice_authenticated(): bool {
    if (env('VOICE_STAGING','0') !== '1') return private_voice_account_authorized();
    if(env('VOICE_STAGING')!=='1'||env('VOICE_TEST_PRIVATE_ACCESS')!=='1'||!is_https())return false;
    $secret=getenv('VOICE_TEST_PASSWORD');$hash=(string)env('VOICE_TEST_PASSWORD_HASH','');
    $plain=is_string($secret)&&strlen($secret)>=20&&strlen($secret)<=128;
    if(!$plain&&(strlen($hash)<50||!password_get_info($hash)['algo']))return false;
    $stamp=hash('sha256',$plain?'password:'.$secret:'hash:'.$hash);
    return isset($_SESSION['voice_private_stamp'],$_SESSION['voice_private_until'])&&hash_equals($stamp,(string)$_SESSION['voice_private_stamp'])&&(int)$_SESSION['voice_private_until']>time();
}
// Account ownership primitives for the production migration. The staging gate
// remains mandatory until all routes, storage and billing have been verified.
function private_voice_account_id(): int {
    if (env('VOICE_STAGING') === '1') return 0;
    $user = current_user();
    if (!$user || (int)$user['id'] <= 0) throw new RuntimeException('Account required');
    return (int)$user['id'];
}
function private_voice_assert_owner(string $id): void {
    if (!preg_match('/^[a-f0-9]{48}$/D', $id)) throw new InvalidArgumentException('Invalid call ID');
    if (!q_one('SELECT id FROM voice_private_call WHERE id=? AND user_id=?', [$id, private_voice_account_id()])) throw new RuntimeException('Call not found');
}
function private_voice_db_guard(): void {
    if (private_voice_account_pilot()) {
        $expected = env('EMMA_ACCOUNT_DB_NAME','');
        if ($expected === '' || str_starts_with($expected,'myteacher_voice_stage_') || db_is_sqlite() || q_val('SELECT DATABASE()') !== $expected) throw new RuntimeException('Unexpected pilot database');
        return;
    }
    $expected=env('VOICE_STAGING_DB_NAME','');
    if(env('VOICE_STAGING')!=='1'||!preg_match('/^myteacher_voice_stage_[a-z0-9_]+$/D',$expected)||db_is_sqlite()||q_val('SELECT DATABASE()')!==$expected)throw new RuntimeException('Not isolated staging');
}
function private_voice_schema(): void {
    private_voice_db_guard();
    db()->exec("CREATE TABLE IF NOT EXISTS voice_private_call (id CHAR(48) PRIMARY KEY, user_id BIGINT NOT NULL DEFAULT 0, INDEX voice_owner (user_id,created_at), created_at BIGINT NOT NULL, deadline BIGINT NOT NULL, provider_id VARCHAR(200) NULL, state VARCHAR(24) NOT NULL) ENGINE=InnoDB");
    db()->exec("CREATE TABLE IF NOT EXISTS voice_private_watchdog (id INT PRIMARY KEY, heartbeat BIGINT NOT NULL) ENGINE=InnoDB");
    q('INSERT IGNORE INTO voice_private_watchdog VALUES(1,0)');
    if (!q_one("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='voice_private_call' AND COLUMN_NAME='user_id'")) {
        db()->exec('ALTER TABLE voice_private_call ADD COLUMN user_id BIGINT NOT NULL DEFAULT 0, ADD INDEX voice_owner (user_id,created_at)');
    }
}
function private_voice_request(?string $offer=null,?string $call=null,?array $plan=null): array {
    $key=env('VOICE_TEST_OPENAI_API_KEY');
    if(!$key)throw new RuntimeException('Provider key missing');
    $url='https://api.openai.com/v1/realtime/calls';
    $headers=[];
    if($offer!==null){
        $session=['type'=>'realtime','model'=>'gpt-realtime-2.1-mini','instructions'=>voice_academy_instructions('emma',$plan['level']??'B1').' Selected speaking pace: '.(($plan['speech_speed']??0.8)<=0.65?'very slow, around 65 to 80 words per minute, with deliberate pauses between complete ideas.':(($plan['speech_speed']??0.8)<=0.8?'slow, around 80 to 100 words per minute, with clear pauses.':'natural teaching pace, appropriate to the level.')).' Introduce yourself only once at the start of the entire session, never again. Follow the selected speaking pace above, with natural pauses of one or two beats between complete ideas. These are guidance, not a mechanical audio speed setting. Prefer common words, short clauses, one concept at a time. Avoid long introductory chatter, lists spoken too quickly, idioms above the learner level, and multiple questions in one turn. Speak with a natural, bright, smooth and clear vocal tone at a relaxed teaching pace appropriate to the selected learner level. Preserve natural pitch and vocal timbre; use pauses between short phrases rather than stretching individual sounds. Do not adopt a low, breathy, gravelly or whispered voice. Use clear articulation and short complete sentences. Speak at a naturally unhurried conversational cadence with brief pauses between clauses and sentences. Avoid unnaturally drawn-out vowels or exaggerated breathing. Never rush or run words together. Keep each speaking turn brief: two to four complete sentences, with a natural stopping point. Never end mid-sentence or mid-example. Ask one question at a time, then stop speaking and give the learner time to think and answer. If the learner struggles, explain the same point with simpler words and one new example. If a student utterance is unclear, contains unrelated or unexpected language, or is just an acknowledgement, do not invent what the learner meant. Ask for clarification or continue the current teaching step. Never switch the assigned lesson because of an uncertain transcription.'.(($plan['mode']??null)==='placement'? ' This is an oral placement interview, not a lesson. Start with a simple A1 greeting and question. Ask exactly one question at a time and wait for the learner. Gradually increase complexity from personal information and routines through past events, future plans, opinions, hypothetical situations and nuanced arguments if the learner demonstrates readiness. If the learner struggles, simplify or repeat the question; do not supply answers, teach grammar or correct during the assessment. Gather multiple independent responses; aim for at least six meaningful exchanges if time allows. Do not claim an official level or certification. Explain at the start that the learner may finish the interview using the finish button. At the end thank them and ask them to click Finalizar evaluación.':($plan?private_curriculum_instructions($plan):'')),'output_modalities'=>['audio'],'max_output_tokens'=>2048,'audio'=>['input'=>['transcription'=>['model'=>'gpt-live-transcribe','languages'=>['en']],'noise_reduction'=>['type'=>'near_field'],'turn_detection'=>['type'=>'semantic_vad','eagerness'=>'low','create_response'=>true,'interrupt_response'=>false]],'output'=>['voice'=>$plan['voice']??'coral','speed'=>1.0]]];
        $body=['sdp'=>$offer,'session'=>json_encode($session,JSON_THROW_ON_ERROR)];
    }else{
        if(!$call||!preg_match('/^[A-Za-z0-9_-]{1,200}$/D',$call))throw new RuntimeException('Invalid call ID');
        $url.='/'.rawurlencode($call).'/hangup';$body='';
    }
    $ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>10,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key,'OpenAI-Safety-Identifier: myteacher-private-staging'],CURLOPT_HEADERFUNCTION=>static function($ch,$line)use(&$headers){if(str_contains($line,':')){[$k,$v]=explode(':',$line,2);$headers[strtolower(trim($k))]=trim($v);}return strlen($line);}]);
    try{$answer=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);return ['status'=>$status,'answer'=>$answer,'location'=>$headers['location']??''];}finally{curl_close($ch);}
}
function private_voice_allowed_seconds(): array {
    // Longer trials must be explicitly enabled after the initial audit.
    $cap=(int)env('VOICE_TEST_MAX_SECONDS','60');
    return array_values(array_filter([60,300,900,1800],static fn(int $s):bool=>$s<=max(60,min(1800,$cap))));
}
function private_voice_start(string $offer,int $seconds=60,string $level='B1',?string $dialogueId=null,float $speed=0.8,bool $placement=false,string $voice='coral'): array {
    if(!in_array($seconds,private_voice_allowed_seconds(),true))throw new InvalidArgumentException('Duration not authorized');
    private_voice_db_guard();
    if(env('VOICE_TEST_REALTIME_ENABLED','0')!=='1'||env('VOICE_ACADEMY_ENABLED','0')==='1'||env('VOICE_PAYMENTS_ENABLED','0')==='1'||!env('VOICE_TEST_OPENAI_API_KEY'))throw new RuntimeException('Private provider disabled');
    if(strlen($offer)>65536||!str_starts_with($offer,'v=0'))throw new InvalidArgumentException('Invalid SDP');
    private_curriculum_schema();$plan=$placement?['id'=>'PLACEMENT','level'=>'A1','title'=>'Oral placement interview','mode'=>'placement','seconds'=>$seconds]:private_curriculum_plan($level,$seconds,$dialogueId);$plan['speech_speed']=in_array($speed,[0.65,0.8,1.0],true)?$speed:0.8;$plan['voice']=in_array($voice,['coral','marin','cedar','sage','shimmer','ballad','alloy','ash','echo','verse'],true)?$voice:'coral';
    $pdo=db();$pdo->beginTransaction();
    try{
        $hb=(int)q_val('SELECT heartbeat FROM voice_private_watchdog WHERE id=1 FOR UPDATE');
        if($hb<time()-8)throw new RuntimeException('Watchdog offline');
        if(q_val("SELECT COUNT(*) FROM voice_private_call WHERE state NOT IN ('hangup_accepted','manual_reviewed','expired_provider_limit')"))throw new RuntimeException('Unresolved call');
        $id=bin2hex(random_bytes(24));$now=time();$deadline=$now+$seconds;
        q("INSERT INTO voice_private_call (id,user_id,created_at,deadline,provider_id,state) VALUES(?,?,?,?,NULL,'creating')",[$id,private_voice_account_id(),$now,$deadline]);private_curriculum_save($id,$plan);$pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    try{
        $r=private_voice_request($offer,null,$plan);
        if(!preg_match('~^(?:https://api[.]openai[.]com)?/v1/realtime/calls/([A-Za-z0-9_-]{1,200})$~D',$r['location'],$m))throw new RuntimeException('Uncertain provider outcome');
        $valid=$r['status']===201&&is_string($r['answer'])&&str_starts_with($r['answer'],'v=0')&&time()<$deadline;
        // Publish provider ID and final state atomically; watchdog must not see a
        // temporary stop request while a successful call is being established.
        q("UPDATE voice_private_call SET provider_id=?,state=? WHERE id=?",[$m[1],$valid?'active':'stop_requested',$id]);
        if(!$valid)throw new RuntimeException('Invalid provider answer');
        return ['id'=>$id,'deadline'=>$deadline,'seconds'=>$seconds,'sdp'=>$r['answer'],'plan'=>$plan];
    }catch(Throwable $e){q("UPDATE voice_private_call SET state='uncertain' WHERE id=? AND provider_id IS NULL",[$id]);throw $e;}
}
function private_voice_watchdog_tick(): void {
    private_voice_db_guard();
    q('UPDATE voice_private_watchdog SET heartbeat=? WHERE id=1',[time()]);
    // Realtime sessions have a documented 60-minute maximum. Allow two
    // additional minutes for request transit and clock uncertainty.
    // Expiration is not a provider-confirmed hangup; preserve that distinction.
    $cutoff=time()-3720;
    q("UPDATE voice_private_call SET state='expired_provider_limit' WHERE created_at<=? AND state IN ('closure_review','creating','uncertain','active','stop_requested')",[$cutoff]);
    foreach(q_all("SELECT id,provider_id FROM voice_private_call WHERE provider_id IS NOT NULL AND (state='stop_requested' OR (state='active' AND deadline<=?))",[time()]) as $s){
        try{$r=private_voice_request(null,$s['provider_id']);if($r['status']>=200&&$r['status']<300){
            q("UPDATE voice_private_call SET state='hangup_accepted' WHERE id=?",[$s['id']]);
            error_log('Private voice hangup accepted: HTTP '.(int)$r['status']);
        }elseif($r['status']===404){
            q("UPDATE voice_private_call SET state='closure_review' WHERE id=? AND state IN ('active','stop_requested')",[$s['id']]);
            error_log('Private voice closure review: provider returned HTTP 404; new calls remain blocked');
        }else{error_log('Private voice hangup unresolved: HTTP '.(int)$r['status']);}}
        catch(Throwable $e){error_log('Private voice hangup retry required');}
    }
}
