<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
require_once ROOT . '/src/mercadopago.php';
$u = require_login();
header('Cache-Control: private, no-store');
$id = $_GET['payment_id'] ?? $_GET['collection_id'] ?? '';
if (is_string($id) && preg_match('/^[0-9]{1,40}$/D',$id)) {
    try {
        $r = mp_sync_payment($id);
        if ($r && ($r['kind'] ?? '') === 'dialogue' && $r['user_id'] === (int)$u['id']) {
            if ($r['credited'] && $r['status'] === 'approved') {
                flash('ok','Pago aprobado. Se acreditó tu recarga de conversación.');
                redirect('/account.php');
            }
            if (in_array($r['status'],['rejected','cancelled','refunded','charged_back'],true)) {
                flash('error','La recarga no está aprobada. Consultá el estado antes de intentar otro pago.');
                redirect('/account.php');
            }
        }
    } catch (Throwable $e) {
        log_line('Dialogue payment return: '.$e->getMessage());
    }
}
flash('info','Estamos verificando tu recarga. El saldo se acreditará únicamente al confirmar el pago.');
redirect('/account.php');
