<section class="wrap page professor-page mt-live-access" id="student-voice" data-enabled="<?= $enabled?'1':'0' ?>" data-csrf="<?= e(csrf_token()) ?>">
<header class="mt-access-hero"><p class="eyebrow">MYTEACHER / ENGLISH STUDIO</p><h1>Tu clase con Emma</h1><p>Conversación en inglés con inteligencia artificial.</p></header>
<div class="mt-access-grid"><article class="mt-access-card"><p class="eyebrow">AULA INDIVIDUAL</p><h2>Emma</h2><p>Profesora de conversación · Voz Verse</p>
<p id="sv-status" role="status" aria-live="polite"><?= $enabled?'Prepará tu micrófono para comenzar.':'El aula todavía no está habilitada para conversaciones comerciales.' ?></p>
<div class="form"><p><?= $plan['mode']==='placement'?'Evaluación inicial de nivel · 5 minutos':'Clase adaptada a tu nivel '.e($plan['level']).' · 15 minutos' ?></p><input type="hidden" id="sv-duration" value="<?= (int)$plan['seconds'] ?>">
<button class="btn" type="button" id="sv-start" <?= $enabled?'':'disabled' ?>>Iniciar conversación</button>
<button class="btn btn-ghost" type="button" id="sv-stop" disabled>Finalizar conversación</button>
<p id="sv-mic-status" role="status" aria-live="polite">Al iniciar, el navegador solicitará acceso al micrófono si es necesario.</p>
<button class="btn btn-ghost" type="button" id="sv-mic">Habilitar micrófono</button>
<div id="sv-mic-help" hidden><p>Android / Chrome: tocá el icono junto a la dirección web → Permisos → Micrófono → Permitir. Si sigue bloqueado, revisá los permisos de Chrome en Ajustes del celular.</p><p>iPhone / Safari: menú de página → Ajustes del sitio web → Micrófono → Permitir. Volvé al aula: el micrófono se comprobará automáticamente. Si no se detecta el cambio, tocá Reintentar.</p><p>No hace falta recargar la página. La comprobación no consume minutos ni inicia una clase.</p></div></div>
<audio id="sv-audio" autoplay playsinline></audio></article>
<article class="mt-access-card"><p class="eyebrow">SALDO DISPONIBLE</p><p class="mt-balance-number" id="sv-balance"><?= (int)floor($balance/60) ?> min</p><p>El servidor administra las reservas y el consumo.</p><a class="btn" href="/dialogue-checkout.php">Ver recargas</a><p><a href="/profesor.php">Volver a mi academia</a></p></article></div></section>
<script src="/assets/student-voice.js?v=3" defer></script>