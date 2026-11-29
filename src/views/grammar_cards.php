<link rel="stylesheet" href="/assets/grammar-cards.css?v=1">
<script src="/assets/grammar-cards.js?v=1" defer></script>
<section class="wrap page grammar-cards-page">
  <nav class="crumbs" aria-label="Ruta"><a href="/dashboard.php">Mis niveles</a> / <span>Fichas de gramática</span></nav>
  <header class="grammar-cards-hero">
    <div class="grammar-cards-hero-copy">
      <p class="eyebrow">MYTEACHER · REPASO A TU RITMO</p>
      <h1>Fichas de reglas gramaticales</h1>
      <p>Buscá un tema, repasá la regla y comprobá cómo se usa en un ejemplo. Volvé a estas fichas cada vez que lo necesites.</p>
      <div class="grammar-cards-hero-actions">
        <button class="btn" id="grammar-review-start" type="button"<?= $cards ? '' : ' disabled' ?>>Empezar repaso <span aria-hidden="true">→</span></button>
        <span class="grammar-cards-total"><strong><?= count($cards) ?></strong> fichas disponibles para tu cuenta</span>
      </div>
    </div>
    <div class="grammar-cards-hero-art">
      <img src="/assets/images/reading-notes-v1.webp" width="640" height="427" alt="Apuntes y libro de estudio para repasar gramática" loading="eager" decoding="async">
      <span>RECORDÁ · APLICÁ · REPASÁ</span>
    </div>
  </header>

  <section class="grammar-cards-toolbar" aria-label="Buscar y filtrar fichas">
    <label class="grammar-search-label" for="grammar-card-search"><span>Buscar una regla</span><input id="grammar-card-search" type="search" placeholder="Ej.: presente simple, preguntas, pasado" autocomplete="off"></label>
    <label class="grammar-level-label" for="grammar-card-level"><span>Filtrar por nivel</span><select id="grammar-card-level"><option value="">Todos los niveles</option><?php foreach ($levels as $level): ?><option value="<?= e($level) ?>"><?= e(strtoupper($level)) ?></option><?php endforeach; ?></select></label>
  </section>
  <p class="grammar-card-status" id="grammar-card-status" aria-live="polite"><?= count($cards) ?> fichas para repasar.</p>

  <?php if ($lockedCards > 0): ?>
    <aside class="grammar-locked-note">
      <span class="grammar-locked-icon" aria-hidden="true">✦</span>
      <p><strong>Hay <?= (int) $lockedCards ?> fichas más en otros temas.</strong> Se habilitan al acceder a las unidades correspondientes.</p>
      <a href="/account.php">Ver mi acceso <span aria-hidden="true">→</span></a>
    </aside>
  <?php endif; ?>

  <div class="grammar-card-grid" id="grammar-card-grid">
    <?php foreach ($cards as $card): ?>
      <article class="grammar-rule-card" data-grammar-card data-level="<?= e(strtoupper($card['level_code'])) ?>" data-goal="<?= e($card['goal']) ?>" data-rule="<?= e($card['rule']) ?>" data-contrast="<?= e($card['contrast']) ?>" data-example="<?= e($card['example']) ?>" data-reason="<?= e($card['reason']) ?>" style="--rule-accent: <?= e($card['accent']) ?>">
        <div class="grammar-rule-card-top"><span class="grammar-level-chip"><?= e($card['level']) ?></span><span class="grammar-card-index">FICHA <?= (int) $card['position'] ?></span></div>
        <h2><?= e($card['title']) ?></h2>
        <p class="grammar-rule-goal"><?= e($card['goal']) ?></p>
        <section class="grammar-key-idea">
          <span>IDEA CENTRAL</span>
          <p><?= e($card['summary']) ?></p>
        </section>
        <figure class="grammar-card-example">
          <figcaption>En contexto</figcaption>
          <blockquote lang="en"><?= e($card['example']) ?></blockquote>
          <p><?= e($card['reason']) ?></p>
          <button type="button" class="linkbtn speak" data-say="<?= e($card['example']) ?>">Escuchar ejemplo</button>
        </figure>
        <details class="grammar-card-detail">
          <summary>Estudiar la regla y sus diferencias</summary>
          <div><h3>Regla principal</h3><p><?= nl2br(e($card['rule'])) ?></p><h3>Comparación útil</h3><p><?= nl2br(e($card['contrast'])) ?></p><?php if ($card['foundation'] !== ''): ?><h3>Por qué funciona</h3><p><?= e($card['foundation']) ?></p><?php endif; ?></div>
        </details>
        <a class="grammar-card-practice" href="/grammar.php?id=<?= (int) $card['id'] ?>">Practicar este tema <span aria-hidden="true">↗</span></a>
      </article>
    <?php endforeach; ?>
  </div>
  <p class="grammar-card-empty" id="grammar-card-empty" hidden>No encontramos fichas con esos filtros. Probá con otra palabra o nivel.</p>

  <dialog class="grammar-review-dialog" id="grammar-review-dialog" aria-labelledby="grammar-review-title">
    <div class="grammar-review-panel">
      <div class="grammar-review-top"><p id="grammar-review-position">Ficha 1</p><button type="button" id="grammar-review-close" aria-label="Cerrar repaso">×</button></div>
      <span class="grammar-level-chip" id="grammar-review-level"></span>
      <h2 id="grammar-review-title"></h2>
      <p class="grammar-review-prompt" id="grammar-review-prompt">Antes de ver la respuesta, recordá la regla principal de este tema.</p>
      <button class="btn grammar-review-reveal" id="grammar-review-reveal" type="button">Mostrar regla</button>
      <div class="grammar-review-answer" id="grammar-review-answer" hidden>
        <section><h3>Regla principal</h3><p id="grammar-review-rule"></p></section>
        <figure><figcaption>Ejemplo</figcaption><blockquote id="grammar-review-example" lang="en"></blockquote><p id="grammar-review-reason"></p></figure>
        <details><summary>Comparar con otras formas</summary><p id="grammar-review-contrast"></p></details>
      </div>
      <div class="grammar-review-controls"><button class="btn btn-ghost" id="grammar-review-prev" type="button">← Anterior</button><button class="btn" id="grammar-review-next" type="button">Siguiente →</button></div>
    </div>
  </dialog>
</section>
