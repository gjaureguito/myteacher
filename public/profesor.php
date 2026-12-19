<?php
require dirname(__DIR__).'/src/bootstrap.php';
require_once ROOT.'/src/mercadopago.php';
$user=require_login();
header('Cache-Control: no-store');
// Open the same classroom as students for the owner's account.
if (strtolower(trim((string)($user['email'] ?? ''))) === 'gjaureguito@gmail.com') {
    redirect('/student-voice.php');
    exit;
}
if (is_admin($user) && tutor_free_access($user)) {
    redirect('https://myteacher-voice-voice-testing.up.railway.app/voice-test.php');
    exit;
}
if(tutor_dialog_access($user)){render('tutor_clases',compact('user'),'Tu profesor con IA');exit;}
if(is_post()){
    csrf_check();
    if(post_str('action',40)==='recharge_interest'){
        dialogue_billing_schema();
        db()->exec("CREATE TABLE IF NOT EXISTS dialogue_purchase_interest (user_id BIGINT PRIMARY KEY, requested_at DATETIME NOT NULL)");
        $pdo=db();$pdo->beginTransaction();
        try{
            q('UPDATE users SET id=id WHERE id=?',[(int)$user['id']]);
            if(!q_one('SELECT user_id FROM dialogue_purchase_interest WHERE user_id=?',[(int)$user['id']]))q('INSERT INTO dialogue_purchase_interest(user_id,requested_at) VALUES(?,?)',[(int)$user['id'],now_utc()]);
            $pdo->commit();
            flash('ok','Registramos tu interés en contratar 60 minutos. No se realizó ningún cobro.');
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('error','No pudimos registrar tu solicitud. Intentá nuevamente.');}
        redirect('/profesor.php');
    }
}
$enrolled=(bool)q_one('SELECT user_id FROM tutor_members WHERE user_id=?',[$user['id']]);
$quota=tutor_quota((int)$user['id']);
$settings=tutor_settings();
$balance=dialogue_balance((int)$user['id']);
$payments=q_all('SELECT reference,amount_cents,currency,seconds,status,created_at FROM tutor_payments WHERE user_id=? ORDER BY id DESC LIMIT 50',[$user['id']]);
render('tutor',compact('user','enrolled','quota','settings','balance','payments'),'Tu profesor con IA');
