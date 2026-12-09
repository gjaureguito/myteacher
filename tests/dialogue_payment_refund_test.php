<?php
declare(strict_types=1);
require __DIR__.'/dialogue_billing_test.php';
q('INSERT INTO users VALUES (?)',[4]);
$ref4='dialogue:'.str_repeat('e',48);
q('INSERT INTO dialogue_orders VALUES (?,?,?,?,?)',[$ref4,4,1500000,3600,now_utc()]);
$payment=array_replace($p,['id'=>'4004','external_reference'=>$ref4]);
dialogue_sync_verified_payment($payment);
check(dialogue_balance(4)===3600,'new pack credited');
dialogue_sync_verified_payment(array_replace($payment,['transaction_amount_refunded'=>7500]));
check(dialogue_balance(4)===1800,'partial refund reduces credit proportionally');
dialogue_sync_verified_payment($payment);
check(dialogue_balance(4)===1800,'older approved result cannot restore refunded seconds');
dialogue_sync_verified_payment(array_replace($payment,['transaction_amount_refunded'=>15000]));
check(dialogue_balance(4)===0,'full refunded amount removes all credit even if status approved');
