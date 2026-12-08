<?php
declare(strict_types=1);
require_once __DIR__.'/voice_wallet.php';
require_once __DIR__.'/mercadopago.php';

// Separate from legacy monthly subscriptions. Explicit staging migration.
const VOICE_PAYMENTS_RELEASE_READY = false;
function voice_payments_schema(): void {
    $engine=db_is_sqlite()?'':' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    db()->exec("CREATE TABLE IF NOT EXISTS voice_order (
      id VARCHAR(64) PRIMARY KEY,user_id BIGINT NOT NULL,seconds INT NOT NULL,
      amount_cents BIGINT NOT NULL,currency VARCHAR(3) NOT NULL,
      collector_id VARCHAR(32) NOT NULL,payment_id VARCHAR(32) NULL UNIQUE,
      state VARCHAR(20) NOT NULL,created_at BIGINT NOT NULL
    )$engine");
}
function voice_payments_enabled(): bool {
    return VOICE_PAYMENTS_RELEASE_READY && voice_academy_enabled() && mp_enabled()
        && env('VOICE_PAYMENTS_ENABLED','0')==='1';
}
function voice_payment_order(int $uid,int $seconds,string $collector): array {
    $packs=voice_academy_packs();
    if($uid<1 || !isset($packs[$seconds]) || !preg_match('/^[0-9]{1,32}$/D',$collector))
        throw new InvalidArgumentException('Invalid order.');
    $id=bin2hex(random_bytes(24));$amount=$packs[$seconds]*100;
    q("INSERT INTO voice_order(id,user_id,seconds,amount_cents,currency,collector_id,state,created_at) VALUES(?,?,?,?,'ARS',?,'pending',?)",[$id,$uid,$seconds,$amount,$collector,time()]);
    return ['id'=>$id,'user_id'=>$uid,'seconds'=>$seconds,'amount_cents'=>$amount,'currency'=>'ARS'];
}
/** Internal checkout payload; never accept prices from the browser. */
function voice_payment_preference(array $order): array {
    return ['items'=>[['id'=>'voice-'.$order['seconds'],'title'=>'MyTeacher - '.intdiv((int)$order['seconds'],60).' minutos de conversación','quantity'=>1,'currency_id'=>'ARS','unit_price'=>$order['amount_cents']/100]],
      'external_reference'=>'voice:'.$order['id']];
}
/** Pure validation, usable with fixtures. Input must come from authenticated payment API. */
function voice_payment_matches(array $order,array $payment,string $requestedId): bool {
    $amount=$payment['transaction_amount']??null;
    if(!is_numeric($amount) || !is_finite((float)$amount))return false;
    return preg_match('/^[0-9]{1,32}$/D',$requestedId)===1
      && (string)($payment['id']??'')===$requestedId
      && ($payment['status']??'')==='approved'
      && ($payment['currency_id']??'')==='ARS'
      && ($order['currency']??'')==='ARS'
      && abs((float)$amount*100-(int)$order['amount_cents'])<0.000001
      && (string)($payment['collector_id']??'')===(string)$order['collector_id']
      && ($payment['external_reference']??'')==='voice:'.$order['id']
      && is_numeric($payment['transaction_amount_refunded']??null)
      && (float)$payment['transaction_amount_refunded']===0.0;
}
/** Atomic order claim and wallet credit. No nested wallet transaction. */
function voice_payment_apply(array $payment,string $requestedId): bool {
    $ref=$payment['external_reference']??'';
    if(!is_string($ref)||!preg_match('/^voice:([a-f0-9]{48})$/D',$ref,$m))return false;
    return voice_wallet_transaction(function()use($m,$payment,$requestedId){
        $o=q_one('SELECT * FROM voice_order WHERE id=?',[$m[1]]);
        if(!$o || !voice_payment_matches($o,$payment,$requestedId))return false;
        if($o['state']==='credited')return $o['payment_id']===$requestedId;
        if($o['state']!=='pending')return false;
        $ref='mp:'.$requestedId;
        if(q_one('SELECT reference FROM voice_credit WHERE reference=?',[$ref]))throw new RuntimeException('Payment already allocated.');
        $insert=db_is_sqlite()?'INSERT OR IGNORE':'INSERT IGNORE';
        q("$insert INTO voice_wallet(user_id,seconds) VALUES(?,0)",[$o['user_id']]);
        q('INSERT INTO voice_credit(reference,user_id,seconds,created_at) VALUES(?,?,?,?)',[$ref,$o['user_id'],$o['seconds'],time()]);
        q('UPDATE voice_wallet SET seconds=seconds+? WHERE user_id=?',[$o['seconds'],$o['user_id']]);
        q("UPDATE voice_order SET payment_id=?,state='credited' WHERE id=?",[$requestedId,$o['id']]);
        return true;
    });
}
/** Not exposed publicly. Real checkout and signed webhook require release review.
 * Refunds, chargebacks, duplicate payments for one order, invoicing and reconciliation
 * must be handled before accepting money.
 */
function voice_payment_sync(string $paymentId): bool {
    if(!voice_payments_enabled())throw new RuntimeException('Voice payments disabled.');
    if(!preg_match('/^[0-9]{1,32}$/D',$paymentId))return false;
    $r=mp_request('GET','/v1/payments/'.rawurlencode($paymentId));
    if($r['code']!==200)throw new RuntimeException('Payment verification unavailable.');
    return voice_payment_apply($r['data'],$paymentId);
}
