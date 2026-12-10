<?php
declare(strict_types=1);

/** One-time dialogue credit purchases. Explicit operator opt-in; default off. */
const DIALOGUE_PACK_ARS = 15000;
const DIALOGUE_PACK_SECONDS = 3600;
define('DIALOGUE_METER_READY', env('DIALOGUE_METER_READY','0') === '1');
// Separate release gate for account-isolated realtime voice and verified settlement.
define('DIALOGUE_STUDENT_VOICE_READY', env('DIALOGUE_STUDENT_VOICE_READY','0') === '1');

/** Commercial classroom eligibility; separate from legacy free text classes. */
function dialogue_commercial_access(?array $user): bool {
    if (!$user || (int)($user['id'] ?? 0) <= 0) return false;
    if (!DIALOGUE_METER_READY || !DIALOGUE_STUDENT_VOICE_READY || env('DIALOGUE_VOICE_ENABLED','0') !== '1') return false;
    if (!env('OPENAI_API_KEY')) return false;
    return dialogue_balance((int)$user['id']) > 0;
}

function dialogue_sales_enabled(): bool {
    return DIALOGUE_METER_READY && DIALOGUE_STUDENT_VOICE_READY && env('DIALOGUE_SALES_ENABLED','0') === '1' && mp_enabled() && !mp_test_mode();
}
function dialogue_billing_schema(): void {
    static $done = false;
    if ($done) return;
    $engine = db_is_sqlite() ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    db()->exec("CREATE TABLE IF NOT EXISTS dialogue_orders (
        reference VARCHAR(64) PRIMARY KEY, user_id BIGINT NOT NULL,
        amount_cents BIGINT NOT NULL, seconds INT NOT NULL,
        created_at DATETIME NOT NULL
    )$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS dialogue_payment_credits (
        payment_id VARCHAR(40) PRIMARY KEY, order_reference VARCHAR(64) NOT NULL UNIQUE,
        user_id BIGINT NOT NULL, seconds INT NOT NULL, status VARCHAR(30) NOT NULL,
        updated_at DATETIME NOT NULL
    )$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS dialogue_usage (
        request_key VARCHAR(64) PRIMARY KEY, user_id BIGINT NOT NULL,
        seconds INT NOT NULL, created_at DATETIME NOT NULL
    )$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS dialogue_meter_sessions (
        user_id BIGINT PRIMARY KEY, session_key VARCHAR(64) NOT NULL,
        class_id BIGINT NOT NULL, phase VARCHAR(16) NOT NULL,
        last_seen BIGINT NOT NULL, sequence_no BIGINT NOT NULL DEFAULT 0
    )$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS dialogue_voice_reservations (
        id VARCHAR(48) PRIMARY KEY, user_id BIGINT NOT NULL,
        reserved_seconds INT NOT NULL, used_seconds INT NULL,
        state VARCHAR(24) NOT NULL, created_at BIGINT NOT NULL, deadline BIGINT NOT NULL
    )$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS dialogue_provider_sessions (
        reservation_id VARCHAR(48) PRIMARY KEY, provider_id VARCHAR(200) NOT NULL UNIQUE,
        stop_requested_at BIGINT NULL, closed_at BIGINT NULL, verified_seconds INT NULL
    )$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS dialogue_voice_supervisor (
        id INT PRIMARY KEY, heartbeat BIGINT NOT NULL
    )$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS dialogue_voice_stop_attempts (
        reservation_id VARCHAR(48) PRIMARY KEY, last_attempt BIGINT NOT NULL,
        outcome VARCHAR(32) NOT NULL
    )$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS dialogue_live_observation (
        reservation_id VARCHAR(48) PRIMARY KEY, first_seen BIGINT NOT NULL,
        last_seen BIGINT NOT NULL, active_seconds INT NOT NULL DEFAULT 0
    )$engine");
    $insert=db_is_sqlite()?'INSERT OR IGNORE':'INSERT IGNORE';
    q("$insert INTO dialogue_voice_supervisor(id,heartbeat) VALUES(1,0)");
    $done = true;
}
function dialogue_balance(int $uid): int {
    dialogue_billing_schema();
    $credits = (int)q_val("SELECT COALESCE(SUM(seconds),0) FROM dialogue_payment_credits WHERE user_id=? AND status='approved'",[$uid]);
    $spent = (int)q_val("SELECT COALESCE(SUM(seconds),0) FROM dialogue_usage WHERE user_id=?",[$uid]);
    $reserved=(int)q_val("SELECT COALESCE(SUM(reserved_seconds),0) FROM dialogue_voice_reservations WHERE user_id=? AND state='reserved'",[$uid]);
    return max(0,$credits-$spent-$reserved);
}
function dialogue_create_preference(array $u, string $reference): string {
    if (!dialogue_sales_enabled()) throw new RuntimeException('La venta de minutos todavía no está habilitada.');
    dialogue_billing_schema();
    if (!preg_match('/^dialogue:[a-f0-9]{48}$/D',$reference) || !q_one('SELECT reference FROM dialogue_purchase_reviews WHERE reference=? AND user_id=?',[$reference,(int)$u['id']])) throw new RuntimeException('Revisión de contratación requerida.');
    q('INSERT INTO dialogue_orders (reference,user_id,amount_cents,seconds,created_at) VALUES (?,?,?,?,?)',
        [$reference,(int)$u['id'],DIALOGUE_PACK_ARS*100,DIALOGUE_PACK_SECONDS,now_utc()]);
    $r = mp_request('POST','/checkout/preferences',[
        'items'=>[['id'=>'dialogue-60','title'=>'MyTeacher - 60 minutos de diálogo con IA','quantity'=>1,'currency_id'=>'ARS','unit_price'=>DIALOGUE_PACK_ARS]],
        'payer'=>['email'=>$u['email']],
        'external_reference'=>$reference,
        'back_urls'=>['success'=>app_url('/dialogue-payment-return.php'),'pending'=>app_url('/dialogue-payment-return.php'),'failure'=>app_url('/dialogue-payment-return.php')],
        'notification_url'=>app_url('/webhook/mercadopago.php?source_news=webhooks'),
        'auto_return'=>'approved'
    ]);
    if ($r['code'] !== 201 || empty($r['data']['init_point'])) throw new RuntimeException('No pudimos iniciar la recarga.');
    $url=(string)$r['data']['init_point'];
    $parts=parse_url($url);
    if(($parts['scheme']??'')!=='https'||!in_array(strtolower($parts['host']??''),['www.mercadopago.com.ar','mercadopago.com.ar','www.mercadopago.com','mercadopago.com'],true)||isset($parts['user'])||isset($parts['pass']))throw new RuntimeException('URL de pago inválida.');
    return $url;
}

/** Only accepts provider-verified data fetched with our merchant credentials. */
function dialogue_sync_verified_payment(array $p): ?array {
    $ref = (string)($p['external_reference'] ?? '');
    if (!preg_match('/^dialogue:[a-f0-9]{48}$/D',$ref)) return null;
    dialogue_billing_schema();
    $order = q_one('SELECT * FROM dialogue_orders WHERE reference=?',[$ref]);
    if (!$order) return null;
    $pid = (string)($p['id'] ?? '');
    $status = (string)($p['status'] ?? '');
    if (!preg_match('/^[0-9]{1,40}$/D',$pid) || ($p['currency_id'] ?? '') !== 'ARS'
        || !is_numeric($p['transaction_amount'] ?? null)
        || (int)round((float)$p['transaction_amount']*100) !== (int)$order['amount_cents']
        || ($p['live_mode'] ?? false) !== true) return null;
    $refund=$p['transaction_amount_refunded']??0;
    if(!is_numeric($refund)||!is_finite((float)$refund)||(float)$refund<0)return null;
    $refundCents=min((int)$order['amount_cents'],(int)round((float)$refund*100));
    $remainingSeconds=(int)floor((int)$order['seconds']*((int)$order['amount_cents']-$refundCents)/(int)$order['amount_cents']);
    $uid = (int)$order['user_id'];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        q('UPDATE users SET id=id WHERE id=?',[$uid]);
        // Lock the order before inserting or changing credit. Duplicate webhooks cannot add a second pack.
        q('UPDATE dialogue_orders SET seconds=seconds WHERE reference=?',[$ref]);
        $existing = q_one('SELECT * FROM dialogue_payment_credits WHERE order_reference=?',[$ref]);
        if ($existing) {
            if ((string)$existing['payment_id'] !== $pid) throw new RuntimeException('Duplicate payment on dialogue order; manual reconciliation required.');
            // Do not restore a reversed credit automatically.
            if ($existing['status'] === 'approved' && in_array($status,['refunded','charged_back','cancelled'],true)) {
                q('UPDATE dialogue_payment_credits SET status=?,updated_at=? WHERE payment_id=?',[$status,now_utc(),$pid]);
            } elseif ($existing['status']==='approved' && $remainingSeconds<(int)$existing['seconds']) {
                q('UPDATE dialogue_payment_credits SET seconds=?,status=?,updated_at=? WHERE payment_id=?',[$remainingSeconds,$remainingSeconds===0?'refunded':'approved',now_utc(),$pid]);
            }
        } elseif ($status === 'approved' && $remainingSeconds>0) {
            q('INSERT INTO dialogue_payment_credits (payment_id,order_reference,user_id,seconds,status,updated_at) VALUES (?,?,?,?,?,?)',
                [$pid,$ref,$uid,$remainingSeconds,'approved',now_utc()]);
        }
        $credit = q_one('SELECT status FROM dialogue_payment_credits WHERE order_reference=?',[$ref]);
        $pdo->commit();
        return ['user_id'=>$uid,'status'=>$status,'kind'=>'dialogue','credited'=>($credit['status'] ?? '')==='approved'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/** Metering prototype: one active class per account, server elapsed time, bounded heartbeat.
 * Not a trusted proof of speech: paid access remains disabled until provider-side
 * audio measurement, abuse controls and integration tests are complete.
 */
const DIALOGUE_HEARTBEAT_MAX_SECONDS = 8;
function dialogue_meter_tick(int $uid, int $classId, string $key, int $seq, string $phase): array {
    if (!preg_match('/^[a-f0-9]{32,64}$/D',$key) || $seq < 1
        || !in_array($phase,['listening','speaking','paused','closed'],true)) {
        throw new InvalidArgumentException('Sesión de diálogo inválida.');
    }
    dialogue_billing_schema();
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Serialize metering and credits for this account. Never trust a client duration.
        q('UPDATE users SET id=id WHERE id=?',[$uid]);
        $now = time();
        $m = q_one('SELECT * FROM dialogue_meter_sessions WHERE user_id=?',[$uid]);
        $balance = dialogue_balance($uid);
        $owned = q_one("SELECT id,status FROM tutor_classes WHERE id=? AND user_id=?",[$classId,$uid]);
        if (!$owned || !in_array($owned['status'],['active','ended'],true)) {
            throw new RuntimeException('La clase no está activa.');
        }
        if (!$m || $m['session_key'] !== $key) {
            if ($m && in_array($m['phase'],['listening','speaking'],true)
                && $now-(int)$m['last_seen'] <= DIALOGUE_HEARTBEAT_MAX_SECONDS) {
                throw new RuntimeException('Ya hay una conversación activa en otra pestaña.');
            }
            if ($m) q('DELETE FROM dialogue_meter_sessions WHERE user_id=?',[$uid]);
            q('INSERT INTO dialogue_meter_sessions (user_id,session_key,class_id,phase,last_seen,sequence_no) VALUES (?,?,?,?,?,?)',
                [$uid,$key,$classId,$balance>0?$phase:'paused',$now,$seq]);
            $pdo->commit();
            return ['balance_seconds'=>$balance,'charged_seconds'=>0,'exhausted'=>$balance<=0];
        }
        if ((int)$m['class_id'] !== $classId) throw new RuntimeException('La sesión pertenece a otra clase.');
        if ($seq <= (int)$m['sequence_no']) {
            $pdo->commit();
            return ['balance_seconds'=>$balance,'charged_seconds'=>0,'exhausted'=>$balance<=0];
        }
        $gap = max(0,$now-(int)$m['last_seen']);
        // A lost connection or suspended browser is not billable. Only consecutive
        // bounded heartbeats from a previously active phase may consume time.
        $charge = in_array($m['phase'],['listening','speaking'],true)
            && $gap <= DIALOGUE_HEARTBEAT_MAX_SECONDS ? min($gap,$balance) : 0;
        if ($charge > 0) {
            $request = hash('sha256',$uid.':'.$key.':'.$seq);
            q('INSERT INTO dialogue_usage (request_key,user_id,seconds,created_at) VALUES (?,?,?,?)',
                [$request,$uid,$charge,now_utc()]);
        }
        $balance -= $charge;
        q('UPDATE dialogue_meter_sessions SET phase=?,last_seen=?,sequence_no=? WHERE user_id=?',
            [$balance>0?$phase:'paused',$now,$seq,$uid]);
        $pdo->commit();
        return ['balance_seconds'=>$balance,'charged_seconds'=>$charge,'exhausted'=>$balance<=0];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function dialogue_purchase_terms(): array {
    $p=legal_provider();
    $version='dialogue-2026-12-09.1';
    $text="Prestador: ".$p['name'].". CUIT: ".$p['cuit'].". Domicilio: ".$p['address'].". Contacto: ".$p['email'].".\n\n"
      ."Recarga personal de 60 minutos de conversación con profesor de inglés de inteligencia artificial. Precio final: 15.000 pesos argentinos. Pago único, sin renovación automática ni suscripción. No incluye una prueba gratuita. El saldo solo se acredita tras la confirmación de Mercado Pago.\n\n"
      ."El servicio requiere conexión a Internet y un navegador compatible con audio y micrófono. La evaluación de nivel es orientativa; no se garantiza un resultado educativo ni una certificación oficial. Los datos de pago se procesan en Mercado Pago. Consultá nuestra política de privacidad y los canales de reclamo y arrepentimiento. No se renuncia a derechos del consumidor.";
    return ['version'=>$version,'text'=>$text,'hash'=>hash('sha256',$version."\n".$text)];
}
function dialogue_record_purchase_review(string $reference,int $uid,string $nonce,array $terms,array $billing):void {
    $engine=db_is_sqlite()?'':' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    db()->exec("CREATE TABLE IF NOT EXISTS dialogue_purchase_reviews (reference VARCHAR(64) PRIMARY KEY,user_id BIGINT NOT NULL,nonce VARCHAR(64) NOT NULL UNIQUE,version VARCHAR(40) NOT NULL,document_hash VARCHAR(64) NOT NULL,document_text TEXT NOT NULL,billing_data TEXT NOT NULL,accepted_at DATETIME NOT NULL)$engine");
    q('INSERT INTO dialogue_purchase_reviews(reference,user_id,nonce,version,document_hash,document_text,billing_data,accepted_at) VALUES(?,?,?,?,?,?,?,?)',[$reference,$uid,$nonce,$terms['version'],$terms['hash'],$terms['text'],json_encode($billing,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),now_utc()]);
}
