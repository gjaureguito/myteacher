<link rel="stylesheet" href="/assets/student-voice.css?v=4">
<section class="wrap page professor-page mt-live-access sv-academy" id="student-voice" data-enabled="<?= $enabled?'1':'0' ?>" data-csrf="<?= e(csrf_token()) ?>">
<header class="mt-access-hero sv-academy-hero">
  <p class="eyebrow">MYTEACHER / ENGLISH STUDIO</p>
  <div class="sv-hero-row"><div><h1>Clase virtual</h1><p>Conversá con Emma y avanzá a tu ritmo.</p></div>
    <span class="sv-level-chip"><?= $plan['mode']==='placement'?'Evaluación inicial':'Nivel '.e($plan['level']).' · Aula privada' ?></span>
  </div>
</header>
<div class="mt-access-grid sv-classroom-grid">
  <article class="mt-access-card sv-call-card">
    <p class="eyebrow">AI ENGLISH TUTOR</p>
    <div class="sv-teacher"><span class="sv-teacher-avatar">E</span><div><h2>Emma</h2><p>Profesora de conversación · Voz Verse</p></div></div>
    <div class="sv-plan-panel">
      <p class="sv-plan-label"><?= $plan['mode']==='placement'?'Evaluación de nivel':'Ruta de aprendizaje' ?></p>
      <strong><?= $plan['mode']==='placement'?'Evaluación inicial':'Clase adaptada a tu nivel '.$plan['level'] ?></strong>
      <p>Duración de esta clase · <?= (int)floor($plan['seconds']/60) ?> min</p>
    </div>
    <p id="sv-status" role="status" aria-live="polite"><?= $enabled?'Prepará tu micrófono para comenzar.':'Consultando disponibilidad del aula…' ?></p>
    <div class="form sv-controls">
      <input type="hidden" id="sv-duration" value="<?= (int)$plan['seconds'] ?>">
      <button class="btn" type="button" id="sv-start" <?= $enabled?'':'disabled' ?>>Iniciar conversación</button>
      <button class="btn btn-ghost" type="button" id="sv-stop" disabled>Finalizar conversación</button>
      <p id="sv-mic-status" role="status" aria-live="polite">Al iniciar, el navegador solicitará acceso al micrófono si es necesario.</p>
      <button class="btn btn-ghost" type="button" id="sv-mic">Habilitar micrófono</button>
      <div id="sv-mic-help" hidden><p>Android / Chrome: tocá el icono junto a la dirección web → Permisos → Micrófono → Permitir. Si sigue bloqueado, revisá los permisos de Chrome en Ajustes del celular.</p><p>iPhone / Safari: menú de página → Ajustes del sitio web → Micrófono → Permitir. Volvé al aula: el micrófono se comprobará automáticamente. Si no se detecta el cambio, tocá Reintentar.</p><p>No hace falta recargar la página. La comprobación no consume minutos ni inicia una clase.</p></div>
    </div>
    <audio id="sv-audio" autoplay playsinline></audio>
    <div class="sv-balance-inline"><div><p class="eyebrow">SALDO DISPONIBLE</p><p class="mt-balance-number" id="sv-balance"><?= (int)floor($balance/60) ?> min</p></div><a class="btn" href="/dialogue-checkout.php">Ver recargas</a></div>
    <p class="sv-academy-link"><a href="/profesor.php">Volver a mi academia</a></p>
  </article>
  <section class="mt-access-card sv-chat-card" aria-labelledby="sv-chat-heading">
    <div class="sv-chat-head"><div><p class="eyebrow">CONVERSACIÓN EN INGLÉS</p><h2 id="sv-chat-heading">Emma y vos</h2><p class="sv-chat-intro">Escuchá a Emma y respondé en voz alta. La transcripción aparece aquí mientras conversan; no se guarda audio.</p></div></div>
    <div id="sv-transcript" class="sv-chat-log" role="log" aria-live="polite" aria-relevant="additions text" aria-label="Transcripción de la conversación">
      <p class="sv-chat-empty" id="sv-transcript-empty">Tu conversación aparecerá aquí cuando comience la clase.</p>
    </div>
    <p class="sv-chat-footnote">La transcripción se conserva durante esta sesión en este navegador.</p>
  </section>
</div>
</section>
<script src="/assets/student-voice.js?v=6" defer></script>