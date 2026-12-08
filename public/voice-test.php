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
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>MyTeacher AI | Testing privado</title><style>body{background:#f5f6f8;color:#172534;font:16px/1.5 system-ui;margin:0}main{max-width:960px;margin:8vh auto;padding:32px;background:white;border-radius:24px}input,button{font:inherit;padding:12px;border:1px solid #aaa;border-radius:12px}input{width:90%}button{background:#172534;color:white;cursor:pointer}meter{width:100%}#private-transcript{max-height:420px;min-height:140px;overflow-y:auto;padding:16px;background:#f5f6f8;border-radius:16px;display:flex;flex-direction:column;gap:12px}.transcript-turn{background:white;padding:14px 18px;border-radius:14px;max-width:85%;align-self:flex-start;overflow-wrap:anywhere}.transcript-turn.student{background:#e7efff;align-self:flex-end}.transcript-turn p{margin:6px 0}.transcript-turn button{background:transparent;color:#165694;border:0;padding:4px 0;font-size:13px}.transcript-turn button:disabled{opacity:.45;cursor:default}.translation{color:#526477;font-size:14px;border-top:1px solid #dce2e9;padding-top:8px}@media(max-width:600px){main{margin:0;padding:18px;border-radius:0}}</style><script src="/assets/voice-class-preview.js" defer></script></head><body><main><h1>MyTeacher AI</h1><p>Entorno privado de pruebas</p><?php if(!$allowed): ?><form method="post"><?= csrf_field() ?><label for="password">Contraseña de testing</label><p><input id="password" type="password" name="password" required autocomplete="current-password"></p><button>Ingresar</button></form><p role="alert"><?= e($error) ?></p><?php else: ?><h2>Emma · Aula de prueba</h2><p>Acceso privado confirmado. Elegí una duración autorizada. <a href="/voice-test-usage.php">Ver control de consumo</a>.</p><section id="private-call" data-csrf="<?= e(csrf_token()) ?>"><label for="private-duration">Duración de la clase</label><select id="private-duration"><?php foreach(private_voice_allowed_seconds() as $seconds): ?><option value="<?= $seconds ?>"><?= $seconds/60 ?> min</option><?php endforeach; ?></select><p id="private-clock" style="font:36px system-ui">01:00</p><audio id="private-audio" autoplay playsinline controls></audio><p><button id="private-start" type="button" <?= env('VOICE_TEST_REALTIME_ENABLED','0')==='1' && env('VOICE_TEST_OPENAI_API_KEY') ? '' : 'disabled' ?>>Conversar con Emma</button> <button id="private-stop" type="button" disabled>Finalizar clase</button></p><p id="private-status" role="status"><?= env('VOICE_TEST_REALTIME_ENABLED','0')==='1' && env('VOICE_TEST_OPENAI_API_KEY') ? 'Listo para solicitar autorización.' : 'Motor de voz pendiente de activación.' ?></p><h3>Conversación en tiempo real</h3><p>Leé el diálogo en inglés y traducí cada intervención cuando lo necesites. Las transcripciones pueden contener errores y no se guardan en MyTeacher al cerrar la página.</p><div id="private-transcript" role="log" aria-label="Transcripción de la conversación" aria-live="off"></div></section><script src="/assets/voice-private.js?v=4" defer></script><button id="mic-start" type="button">Probar micrófono</button> <button id="mic-stop" type="button" disabled>Detener</button><meter id="mic-meter" min="0" max="1" value="0"></meter><p id="mic-status" role="status">Micrófono apagado.</p><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="logout"><button>Cerrar sesión</button></form><?php endif; ?></main></body></html>
