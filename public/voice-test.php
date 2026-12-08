<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
require_once ROOT.'/src/voice_private_realtime.php';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
if(env('VOICE_STAGING')!=='1'||env('VOICE_TEST_PRIVATE_ACCESS','0')!=='1'||!is_https()){http_response_code(404);exit;}
// Password supplied privately by the owner via Railway, never via Git.
$secret=getenv('VOICE_TEST_PASSWORD');
$hash=(string)env('VOICE_TEST_PASSWORD_HASH','');
$plainConfigured=is_string($secret)&&strlen($secret)>=20&&strlen($secret)<=128;
$hashConfigured=strlen($hash)>=50&&!!password_get_info($hash)['algo'];
if(!$plainConfigured&&!$hashConfigured){http_response_code(503);exit('Acceso privado pendiente de configuración.');}
$stamp=hash('sha256', $plainConfigured ? 'password:'.$secret : 'hash:'.$hash);
$allowed=isset($_SESSION['voice_private_stamp'],$_SESSION['voice_private_until']) && hash_equals($stamp,(string)$_SESSION['voice_private_stamp']) && (int)$_SESSION['voice_private_until']>time();
$error='';
if(is_post()){
    csrf_check();
    if(($_POST['action']??'')==='logout'){
        unset($_SESSION['voice_private_stamp'],$_SESSION['voice_private_until']);
        session_regenerate_id(true);redirect('/voice-test.php');
    }
    $pass=$_POST['password']??'';
    $key='voice-private-test';
    if(throttle_locked($key)){$error='Demasiados intentos. Intentá más tarde.';}
    elseif(is_string($pass)&&strlen($pass)<=256&&($plainConfigured ? hash_equals($secret,$pass) : password_verify($pass,$hash))){
        throttle_clear($key);
        session_regenerate_id(true);
        $_SESSION['voice_private_stamp']=$stamp;
        $_SESSION['voice_private_until']=time()+1800;
        redirect('/voice-test.php');
    }else{throttle_fail($key);$error='Contraseña incorrecta.';}
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>MyTeacher AI | Testing privado</title><style>body{background:#f5f6f8;color:#172534;font:16px/1.5 system-ui;margin:0}main{max-width:560px;margin:8vh auto;padding:32px;background:white;border-radius:24px}input,button{font:inherit;padding:12px;border:1px solid #aaa;border-radius:12px}input{width:90%}button{background:#172534;color:white;cursor:pointer}meter{width:100%}</style><script src="/assets/voice-class-preview.js" defer></script></head><body><main><h1>MyTeacher AI</h1><p>Entorno privado de pruebas</p><?php if(!$allowed): ?><form method="post"><?= csrf_field() ?><label for="password">Contraseña de testing</label><p><input id="password" type="password" name="password" required autocomplete="current-password"></p><button>Ingresar</button></form><p role="alert"><?= e($error) ?></p><?php else: ?><h2>Emma · Aula de prueba</h2><p>Acceso privado confirmado. Elegí una duración autorizada. <a href="/voice-test-usage.php">Ver control de consumo</a>.</p><section id="private-call" data-csrf="<?= e(csrf_token()) ?>"><label for="private-duration">Duración de la clase</label><select id="private-duration"><?php foreach(private_voice_allowed_seconds() as $seconds): ?><option value="<?= $seconds ?>"><?= $seconds/60 ?> min</option><?php endforeach; ?></select><p id="private-clock" style="font:36px system-ui">01:00</p><audio id="private-audio" autoplay playsinline controls></audio><p><button id="private-start" type="button" <?= env('VOICE_TEST_REALTIME_ENABLED','0')==='1' && env('VOICE_TEST_OPENAI_API_KEY') ? '' : 'disabled' ?>>Conversar con Emma</button> <button id="private-stop" type="button" disabled>Finalizar clase</button></p><p id="private-status" role="status"><?= env('VOICE_TEST_REALTIME_ENABLED','0')==='1' && env('VOICE_TEST_OPENAI_API_KEY') ? 'Listo para solicitar autorización.' : 'Motor de voz pendiente de activación.' ?></p></section><script src="/assets/voice-private.js?v=3" defer></script><button id="mic-start" type="button">Probar micrófono</button> <button id="mic-stop" type="button" disabled>Detener</button><meter id="mic-meter" min="0" max="1" value="0"></meter><p id="mic-status" role="status">Micrófono apagado.</p><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="logout"><button>Cerrar sesión</button></form><?php endif; ?></main></body></html>
