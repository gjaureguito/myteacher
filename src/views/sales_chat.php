<section class="mt-sales-chat" id="asesor-myteacher" aria-labelledby="mt-sales-title" data-csrf="<?= e(csrf_token()) ?>">
  <div class="mt-sales-head">
    <div><p class="eyebrow">MYTEACHER</p><h2 id="mt-sales-title">Asesor de clases</h2><p>Elegí una opción o escribí tu consulta.</p></div>
  </div>
  <div class="mt-sales-log" role="log" aria-live="polite" aria-label="Conversación con el asesor">
    <p class="mt-sales-bubble">¡Hola! Soy el asesor de MyTeacher. ¿Qué querés conocer sobre las clases con Martín?</p>
  </div>
  <div class="mt-sales-options">
    <button type="button" data-message="Empezar">Empezar</button>
    <button type="button" data-message="Precio">Precio</button>
    <button type="button" data-message="Niveles">Niveles</button>
    <button type="button" data-message="Cómo es la clase">Cómo es la clase</button>
    <button type="button" data-message="Contratar">Contratar</button>
  </div>
  <form class="mt-sales-form">
    <label class="sr-only" for="mt-sales-input">Tu consulta</label>
    <input id="mt-sales-input" name="message" maxlength="500" placeholder="Escribí tu consulta" required>
    <button type="submit">Enviar</button>
  </form>
  <p class="mt-sales-error" role="alert" hidden></p>
  <noscript><p><a href="/clases-ia.php">Consultá las clases</a> · <a href="/sales-start.php">Continuar a la contratación</a></p></noscript>
</section>
<link rel="stylesheet" href="/assets/sales-chat.css?v=1">
<script src="/assets/sales-chat.js?v=1" defer></script>
