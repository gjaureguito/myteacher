<link rel="stylesheet" href="/assets/profesor.css?v=1">
<link rel="stylesheet" href="/assets/profesor-clase.css?v=2">
<section class="wrap page professor-page pc-page mt-live-class">
<header class="pc-head">
  <div>
    <p class="eyebrow">MYTEACHER · PROFESOR CON IA</p>
    <h1>Mis clases particulares</h1>
    <p class="pc-lead">Tu profesor guía cada diálogo, evalúa tus respuestas y registra una devolución. Tu profesor tiene en cuenta las devoluciones anteriores en las nuevas clases.</p>
  </div>
  <div class="pc-tabs" role="tablist">
    <button type="button" class="pc-tab is-active" data-tab="ruta" role="tab" aria-selected="true">Mis clases</button>
    <button type="button" class="pc-tab" data-tab="historial" role="tab" aria-selected="false">Historial y devoluciones</button>
  </div>
</header>


<!-- Ruta de clases -->
<div id="pc-ruta" class="pc-panel">
  <?php if (is_admin($user) && tutor_free_access($user)): ?>
  <div class="panel" style="margin-bottom:16px">
    <h2>Martín · Profesor particular con IA</h2>
    <p>Conversá automáticamente por voz con Martín. Acceso privado al aula original.</p>
    <a class="btn" href="https://myteacher-voice-voice-testing.up.railway.app/voice-test.php">Iniciar conversación con Martín</a>
  </div>
  <?php endif; ?>
  <div class="mt-class-intro"><p class="eyebrow">TU PRÓXIMA CONVERSACIÓN</p><h2>Prepará tu clase</h2><p>Practicá con tu profesor y recibí una devolución al finalizar.</p></div><div class="pc-levelbar">
    <label>Nivel <select id="pc-level"></select></label>
    <button class="btn" type="button" id="pc-next" disabled>Iniciar clase particular</button>
  </div>
  <p class="pc-lead">Elegí tu nivel e iniciá una conversación. El profesor guiará la clase y adaptará la práctica según tus devoluciones anteriores.</p>
</div>

<!-- Historial -->
<div id="pc-historial" class="pc-panel" hidden>
  <ul id="pc-history" class="pc-history"></ul>
</div>

<!-- Clase en curso o guardada -->
<div id="pc-class" class="pc-panel" hidden>
  <div class="pc-classhead">
    <button type="button" class="pc-back" id="pc-back">← Volver</button>
    <div>
      <p class="pc-kicker" id="pc-kicker"></p>
      <h2 id="pc-title"></h2>
      <p id="pc-goal" class="pc-goal"></p>
      <div id="pc-targets" class="pc-targets"></div>
    </div>
  </div>
  <div class="pc-progress"><span id="pc-progress-text"></span><progress id="pc-progress" max="1" value="0"></progress></div>
  <?php if (env('DIALOGUE_METER_TEST','0')==='1' && tutor_free_access($user)): ?>
  <div id="pc-meter" class="panel" aria-label="Medición de voz de prueba">
    <p>Actividad de voz estimada: <strong id="pc-meter-elapsed">0:00</strong> · Saldo comprado: <strong id="pc-meter-balance">—</strong></p>
    <small id="pc-meter-status">Medición de prueba · sin descuentos</small>
  </div>
  <?php endif; ?>
  <div class="pd-options">
    <label><input type="checkbox" id="pd-voice" checked> Leer en voz alta</label>
    <label><input type="checkbox" id="pd-auto"> Respuesta automática por voz</label>
    <button type="button" id="pd-translate" class="pd-translate-toggle" aria-pressed="false">Mostrar traducción al español</button>
  </div>
  <div id="pd-chat" class="pd-chat" role="log" aria-label="Clase con el profesor" aria-live="polite"></div>
  <form id="pd-form" class="pd-composer">
    <label class="pd-sr" for="pd-input">Tu respuesta</label>
    <textarea id="pd-input" rows="1" maxlength="800" placeholder="Respondé en inglés… (Enter envía, Shift+Enter nueva línea)"></textarea>
    <button class="pd-icon" type="button" id="pd-mic" aria-pressed="false" title="Hablar">🎙️</button>
    <button class="pd-icon pd-send" type="submit" id="pd-send" title="Enviar">➤</button>
  </form>
  <div class="pc-classactions"><button type="button" class="btn btn-ghost" id="pc-finish">Terminar la clase ahora</button></div>
  <div id="pc-feedback" class="pc-feedback" hidden></div>
  </div>
<p id="pd-status" class="pd-status" role="status" aria-live="polite"></p>
<p class="fine">Tus respuestas se procesan con OpenAI para generar las del profesor. Las clases (diálogo y devolución) se guardan en tu cuenta para que puedas repasarlas. No incluyas datos personales. La IA puede equivocarse y no reemplaza a un docente.</p>
<style>.pc-learning-link{margin:0 0 18px}.pc-learning-link a{font-weight:650;text-underline-offset:4px}</style>
</section>
<script src="/assets/profesor-clase.js?v=8" defer></script>
