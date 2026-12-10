<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
require_once ROOT.'/src/mercadopago.php';
require_once ROOT.'/src/contract.php';
require_once ROOT.'/src/billing.php';
$u=require_login();
if(tutor_owner_access($u)){flash('info','Tu cuenta de administrador no necesita recargas.');redirect('/profesor.php');exit;}
header('Cache-Control: private, no-store');
$ready=dialogue_sales_enabled() && legal_provider_ready();
$unavailableReason=!legal_provider_ready()?'La contratación está pendiente de completar los datos del prestador.':(!mp_configured()||!mp_enabled()||mp_test_mode()?'Mercado Pago no está disponible para cobros en producción.':'Las recargas están temporalmente deshabilitadas.');
$errors=[];
$provider=legal_provider();
$terms=dialogue_purchase_terms();
if(is_post()){
    csrf_check();
    if(!$ready){flash('info','La venta todavía no está habilitada. No se realizó ningún cobro.');redirect('/profesor.php');}
    $review=$_SESSION['dialogue_review']??null;
    if(!is_array($review)||($review['expires']??0)<time()||($review['uid']??0)!==(int)$u['id']
      ||!hash_equals($review['nonce']??'',post_str('nonce',64))
      ||!hash_equals($terms['hash'],$review['hash']??'')||post_str('agreement',2)!=='1'){
        $errors[]='Revisá y aceptá las condiciones vigentes.';
    }else{
        try{
            $billing=billing_validate($_POST,(float)DIALOGUE_PACK_ARS);
            unset($_SESSION['dialogue_review']);
            dialogue_billing_schema();
            $reference='dialogue:'.bin2hex(random_bytes(24));
            dialogue_record_purchase_review($reference,(int)$u['id'],$review['nonce'],$terms,$billing);
            redirect(dialogue_create_preference($u,$reference));
        }catch(Throwable $e){error_log('Dialogue checkout failed: '.get_class($e));$errors[]='No pudimos iniciar la recarga. No se acreditaron minutos. Consultá tu cuenta antes de reintentar.';}
    }
}
$nonce=bin2hex(random_bytes(24));
$_SESSION['dialogue_review']=['uid'=>(int)$u['id'],'nonce'=>$nonce,'hash'=>$terms['hash'],'expires'=>time()+1800];
render('dialogue_checkout',compact('u','ready','errors','provider','terms','nonce','unavailableReason'),'Recarga de conversación');
