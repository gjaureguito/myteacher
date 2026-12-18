<link rel="stylesheet" href="/assets/student-voice.css?v=7">
<section class="wrap page professor-page mt-live-access sv-academy" id="student-voice" data-enabled="<?= $enabled?'1':'0' ?>" data-csrf="<?= e(csrf_token()) ?>">
<style>
/* Classroom layout: prioritize the live transcript over call controls. */
#student-voice.sv-academy{width:100%;max-width:1720px}
#student-voice .sv-classroom-grid{display:grid;grid-template-columns:minmax(240px,280px) minmax(0,1fr);gap:20px;align-items:start}
#student-voice .sv-call-card{padding:20px;min-width:0}
#student-voice .sv-chat-card{padding:0;min-height:0}
#student-voice .sv-chat-head{padding:20px 24px 16px}
#student-voice .sv-chat-log{min-height:480px;height:65vh;max-height:850px;padding:22px 26px;gap:18px;box-sizing:border-box}
#student-voice .sv-chat-row{max-width:92%;min-width:0}
#student-voice .sv-chat-label{font-size:13px}
#student-voice .sv-chat-bubble{font-size:18px;line-height:1.65;color:#17253d!important;padding:13px 17px}
#student-voice .sv-chat-student .sv-chat-bubble{background:#254dba;color:#fff!important}
#student-voice .sv-balance-inline{flex-wrap:wrap}
#student-voice .sv-study-mark{color:#17253d;box-decoration-break:clone;-webkit-box-decoration-break:clone;border-radius:2px;padding:1px 2px;font-weight:500}
#student-voice .sv-study-theory{background:#fff19a}
#student-voice .sv-study-example{background:#c9f4cf}
#student-voice .sv-study-correction{background:#ffd5ad}
#student-voice .sv-study-concept{background:#c8e6ff}
#student-voice .sv-student-corrected{display:block;margin-top:8px;padding:8px;border-radius:6px;background:#ffd5ad;color:#17253d;font-size:15px}
#student-voice .sv-study-bubble{white-space:pre-wrap}
#student-voice .sv-study-legend{display:flex;gap:12px;flex-wrap:wrap;font-size:13px;padding:0 24px 12px;color:#17253d}
#student-voice .sv-study-legend mark{padding:2px 6px;border-radius:3px;color:#17253d}
#student-voice .sv-translation-controls{padding:8px 24px 16px;display:grid;gap:5px}#student-voice .sv-translation-controls label{cursor:pointer;font-weight:600}#student-voice .sv-translation-controls small{color:#53647d}#student-voice .sv-chat-translation{margin:5px 0 0;display:grid;gap:10px;max-width:100%}
#student-voice .sv-translation-pair{padding:8px 12px;border-left:3px solid #7397dd;background:#edf3ff;border-radius:6px;white-space:pre-wrap;overflow-wrap:anywhere}
#student-voice .sv-line-original,#student-voice .sv-line-spanish{margin:0;line-height:1.55;color:#17253d!important}
#student-voice .sv-line-spanish{margin-top:4px;font-size:.92em;color:#405678!important}
#student-voice .sv-chat-translation[hidden],#student-voice .sv-chat-bubble[hidden]{display:none!important}
@media(max-width:900px){#student-voice .sv-classroom-grid{grid-template-columns:minmax(0,1fr);grid-template-areas:"call" "chat"}#student-voice .sv-chat-log{height:60vh;min-height:320px;padding:16px}#student-voice .sv-chat-bubble{font-size:17px}#student-voice .sv-chat-row{max-width:96%}}
.sv-study-report{margin-top:20px;padding:24px}.sv-study-report[hidden],#sv-report-retry[hidden]{display:none!important}
.sv-report-head{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap}.sv-report-head label{font-weight:600;cursor:pointer}
.sv-report-language{border-top:1px solid #c9d6ea;margin-top:16px;padding-top:12px}.sv-report-language h3{margin-top:20px}.sv-report-language h4{margin:12px 0 4px}
.sv-report-language p,.sv-report-language li{line-height:1.6;white-space:pre-wrap}.sv-report-language details{margin:8px 0}.sv-report-language blockquote{border-left:3px solid #8da8db;padding-left:12px;margin:8px 0}.sv-report-warning{color:#75520b}
</style>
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
      <p class="sv-plan-label" id="sv-plan-label"><?= $plan['mode']==='placement'?'Evaluación de nivel':'Ruta de aprendizaje' ?></p>
      <strong id="sv-plan-title"><?= $plan['mode']==='placement'?'Evaluación inicial':'Clase adaptada a tu nivel '.$plan['level'] ?></strong>
      <p id="sv-plan-duration">Duración de esta clase · <?= (int)floor($plan['seconds']/60) ?> min</p>
    </div>
    <div id="sv-assessment" style="padding:14px;margin:12px 0;border:1px solid #b9c9e6;border-radius:10px" role="status" aria-live="polite"><strong id="sv-assessment-title">Evaluación inicial</strong><p id="sv-assessment-feedback"></p><ul id="sv-assessment-priorities"></ul></div>
    <p id="sv-status" role="status" aria-live="polite"><?= $enabled?'Prepará tu micrófono para comenzar.':'Consultando disponibilidad del aula…' ?></p>
    <div class="form sv-controls">
      <input type="hidden" id="sv-duration" value="<?= (int)$plan['seconds'] ?>">
      <button class="btn" type="button" id="sv-start" disabled>Iniciar conversación</button>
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
    <div class="sv-translation-controls"><label><input type="checkbox" id="sv-show-translation"> Mostrar traducción al español</label><small>Cada frase en inglés aparece seguida de su traducción al español. La voz de Emma permanece en inglés.</small></div>
    <div class="sv-study-legend" aria-label="Colores de estudio"><mark class="sv-study-theory">Teoría gramatical</mark><mark class="sv-study-example">Ejemplos</mark><mark class="sv-study-correction">Correcciones</mark><mark class="sv-study-concept">Conceptos clave</mark></div>
    <div id="sv-transcript" class="sv-chat-log" role="log" aria-live="polite" aria-relevant="additions text" aria-label="Transcripción de la conversación">
      <p class="sv-chat-empty" id="sv-transcript-empty">Tu conversación aparecerá aquí cuando comience la clase.</p>
    </div>
    <p class="sv-chat-footnote">La transcripción escrita se guarda en tu cuenta para que puedas repasarla. No se almacena audio. Evitá compartir datos personales. <span id="sv-save-status" role="status" aria-live="polite"></span></p>
  </section>
</div>
<section class="mt-access-card sv-study-report" id="sv-study-report" hidden aria-labelledby="sv-report-title">
  <div class="sv-report-head"><div><p class="eyebrow">MY STUDY NOTES</p><h2 id="sv-report-title">Lesson study report</h2></div><label><input type="checkbox" id="sv-report-translate"> Mostrar traducción al español</label></div>
  <p id="sv-report-status" role="status" aria-live="polite"></p><button type="button" class="btn btn-ghost" id="sv-report-retry" hidden>Reintentar apunte</button>
  <div id="sv-report-content"></div>
</section>
<details class="mt-access-card" style="margin-top:20px;padding:24px" id="sv-notebook">
  <summary style="cursor:pointer;font-weight:700">Mi cuaderno de conversaciones</summary>
  <p>Consultá tus conversaciones anteriores con Emma, identificadas por tema gramatical y fecha. Los fragmentos de teoría, ejemplos y correcciones se resaltan con los mismos colores del aula.</p>
  <div class="form"><label>Conversación<select id="sv-history-select"><option value="">Elegí una conversación</option></select></label><button class="btn" id="sv-history-refresh" type="button">Actualizar cuaderno</button><button class="btn btn-ghost" id="sv-report-history" type="button" disabled>Ver apunte de estudio</button></div>
  <p id="sv-history-status" role="status"></p><div class="sv-chat-log" id="sv-history-log" style="min-height:160px;height:auto;max-height:65vh" aria-label="Conversación guardada"></div>
</details>
</section>
<script src="/assets/student-study-format.js?v=1" defer></script>
<script src="/assets/student-voice.js?v=22" defer></script>
<script src="/assets/student-study-report.js?v=1" defer></script>
