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
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>MyTeacher AI | Testing privado</title><link rel="stylesheet" href="/assets/voice-private-studio.css?v=14"><script src="/assets/voice-class-preview.js" defer></script></head><body><main class="shell"><header class="topbar"><a class="brand" href="/voice-test.php"><span class="brand-mark">M</span>MyTeacher <em>AI</em></a><nav class="nav"><?php if($allowed): ?><a href="#learning">Mi cuaderno</a><a href="/voice-test-usage.php">Consumo</a><?php endif; ?></nav></header><?php if(!$allowed): ?><section class="panel login"><h1>Bienvenido a MyTeacher AI</h1><p class="muted">Acceso privado al estudio de inglés.</p><form method="post"><?= csrf_field() ?><label for="password">Contraseña de testing</label><p><input id="password" type="password" name="password" required autocomplete="current-password"></p><button>Ingresar</button></form><p role="alert"><?= e($error) ?></p></section><?php else: ?><div class="intro"><div><p class="eyebrow">English learning studio</p><h1>Tu espacio para conversar.</h1><p class="muted">Practicá inglés a tu ritmo con Emma.</p></div><span class="pill">A1–C1 · Aula privada</span></div><section class="studio-grid" id="private-call" data-csrf="<?= e(csrf_token()) ?>"><section class="panel teacher-panel"><div class="teacher-stage"><span class="stage-label">AI ENGLISH TUTOR</span><div class="teacher-avatar" aria-hidden="true">E</div><h2>Emma</h2><p>Everyday English · British English</p></div><div class="teacher-controls"><label for="private-level">Nivel de inglés</label><select id="private-level"><option>A1</option><option>A2</option><option selected>B1</option><option>B2</option><option>C1</option></select><label for="private-duration">Duración de la clase</label><select id="private-duration"><?php foreach(private_voice_allowed_seconds() as $seconds): ?><option value="<?= $seconds ?>"><?= $seconds/60 ?> min</option><?php endforeach; ?></select><p class="selected-dialogue-label">Diálogo seleccionado</p><strong id="private-dialogue-selected">Cargando recomendación…</strong><p id="private-clock" style="font:36px system-ui">01:00</p><audio id="private-audio" autoplay playsinline controls></audio><p><button class="primary" id="private-start" data-enabled="<?= env('VOICE_TEST_REALTIME_ENABLED','0')==='1' && env('VOICE_TEST_OPENAI_API_KEY') ? '1' : '0' ?>" type="button" <?= env('VOICE_TEST_REALTIME_ENABLED','0')==='1' && env('VOICE_TEST_OPENAI_API_KEY') ? '' : 'disabled' ?>>Conversar con Emma</button> <button class="danger" id="private-stop" type="button" disabled>Finalizar clase</button></p><p id="private-status" role="status"><?= env('VOICE_TEST_REALTIME_ENABLED','0')==='1' && env('VOICE_TEST_OPENAI_API_KEY') ? 'Listo para solicitar autorización.' : 'Motor de voz pendiente de activación.' ?></p></div></section><section class="panel chat-panel"><header class="panel-heading"><div><h2>Live conversation</h2><p>Escuchá y leé en inglés. Seleccioná una palabra o expresión para ver su traducción.</p></div><span class="chat-pill">English · Diccionario</span><label class="reading-expand-label"><input class="reading-expand" type="checkbox"> Ampliar lectura</label></header><div class="transcript" id="private-transcript" role="log" aria-label="Transcripción de la conversación" aria-live="off"></div><footer class="chat-footer">Seleccioná una palabra o expresión para traducirla al español. Se guarda la conversación escrita durante la clase y se analiza al finalizar. Las correcciones se resaltan en amarillo y las expresiones útiles en verde fluorescente. No se guarda audio.</footer></section><section class="panel route-panel" aria-label="Ruta de aprendizaje"><p class="eyebrow">Learning path</p><h2>Mi ruta de aprendizaje</h2><div id="private-route" aria-live="polite">Cargando ruta…</div></section><section class="panel theory-panel" aria-label="Guía teórica de la clase"><p class="eyebrow">Lesson guide</p><h2>Guía teórica de la clase</h2><div id="private-guide" class="guide-content" aria-live="polite">Cargando programa académico…</div></section><section class="panel learning-panel" id="learning"><p class="eyebrow">My English notebook</p><h2>Mi cuaderno</h2><p id="learning-status" role="status">Tus conversaciones y correcciones se guardan aquí.</p><div id="learning-result" hidden></div><div id="notebook-history"></div></section></section><script src="/assets/voice-private.js?v=26" defer></script><button id="mic-start" type="button">Probar micrófono</button> <button id="mic-stop" type="button" disabled>Detener</button><meter id="mic-meter" min="0" max="1" value="0"></meter><p id="mic-status" role="status">Micrófono apagado.</p><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="logout"><button>Cerrar sesión</button></form><?php endif; ?></main></body></html>
