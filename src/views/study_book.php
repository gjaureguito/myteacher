<link rel="stylesheet" href="/assets/book.css?v=15">
<link rel="stylesheet" href="/assets/book-theory.css?v=1">
<?php require_once ROOT . '/src/book_theory.php'; require_once ROOT . '/src/unit_illustration.php'; ?>
<style>
.focus-study{padding:clamp(20px,4vw,38px);border-radius:24px;background:linear-gradient(135deg,#eef4ff,#f1faf7);color:#172b50;margin-bottom:18px}.focus-study h2{font-size:clamp(1.4rem,3vw,2rem);line-height:1.3}.focus-study p{line-height:1.7;max-width:70ch}.focus-study figure{margin:20px 0;padding:20px;background:#fff;border-radius:16px}.focus-study blockquote{font-size:1.4rem;font-weight:700;margin:0 0 12px}.focus-study figcaption{margin-top:12px;line-height:1.6}.focus-extra{margin:12px 0;border:1px solid #dce5ef;border-radius:14px;padding:16px}.focus-extra>summary{cursor:pointer;font-weight:700;color:#244b77}.focus-extra[open]>summary{margin-bottom:16px}
.book-study-visual{margin:22px 0 26px;padding:12px;background:#fff;border:1px solid #dbe4ed;border-radius:18px;box-shadow:0 10px 28px rgba(30,55,85,.08)}
.book-study-visual img{display:block;width:100%;height:auto;max-height:430px;object-fit:cover;border-radius:12px}
.book-study-visual figcaption{padding:10px 6px 2px;color:#526276;line-height:1.55}
.book-learning-route{margin:22px 0 28px;padding:20px clamp(16px,3vw,28px);border-radius:18px;background:#f5f8fc;border:1px solid #dbe4ed;color:#233047}
.book-learning-route strong{display:block;margin-bottom:10px;color:#173d68;font-size:1.08rem}
.book-learning-route ol{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:0;padding-left:22px}
.book-learning-route li{padding-right:10px;line-height:1.55}
@media(max-width:650px){.book-learning-route ol{grid-template-columns:1fr;gap:8px}}

/* Teoría: una sola superficie de lectura, con jerarquía clara. */
.book-editorial-feed #lu-rule .book-theory{margin:18px 0 0!important}
.book-editorial-feed #lu-rule .book-theory>.giu{
  margin:0!important;padding:0!important;border:0!important;border-radius:0!important;
  box-shadow:none!important;background:transparent!important;
  color:#1d1d1f!important;font-family:Inter,Aptos,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif!important;
}
.book-editorial-feed #lu-rule .book-theory .giu-head{
  align-items:center!important;gap:12px!important;padding:0 0 16px!important;
  margin:0 0 4px!important;border-bottom:1px solid #e5e5ea!important;
}
.book-editorial-feed #lu-rule .book-theory .giu-tab,
.book-editorial-feed #lu-rule .book-theory .giu-tab b{
  color:#fff!important;background:#06c!important;
}
.book-editorial-feed #lu-rule .book-theory .giu-tab{
  padding:7px 12px!important;border-radius:999px!important;
  font-size:.69rem!important;letter-spacing:.06em!important;
}
.book-editorial-feed #lu-rule .book-theory .giu-tab b{font-size:1rem!important}
.book-editorial-feed #lu-rule .book-theory .giu-title{
  color:#1d1d1f!important;font-family:inherit!important;
  font-size:clamp(1.2rem,2.3vw,1.5rem)!important;line-height:1.25!important;
  letter-spacing:-.025em!important;
}
.book-editorial-feed #lu-rule .book-theory .giu-simple{
  margin:18px 0 10px!important;padding:17px 19px!important;
  border:1px solid #dce8f7!important;border-left:4px solid #06c!important;
  border-radius:14px!important;background:#f5f9ff!important;
}
.book-editorial-feed #lu-rule .book-theory .giu-simple-label{color:#06c!important}
.book-editorial-feed #lu-rule .book-theory .giu-simple p{color:#1d1d1f!important;font-size:1rem!important}
.book-editorial-feed #lu-rule .book-theory .giu-sec{
  border-top-color:#e5e5ea!important;padding:21px 0 14px!important;
}
.book-editorial-feed #lu-rule .book-theory .giu-body>h2{
  color:#1d1d1f!important;font-family:inherit!important;
  font-size:1.18rem!important;line-height:1.35!important;
}
.book-editorial-feed #lu-rule .book-theory .giu-body p{
  color:#3a3a3c!important;line-height:1.75!important;
}
@media(max-width:650px){
  .book-editorial-feed #lu-rule .book-theory .giu-head{align-items:flex-start!important}
  .book-editorial-feed #lu-rule .book-theory .giu-title{font-size:1.17rem!important}
  .book-editorial-feed #lu-rule .book-theory .giu-simple{padding:15px!important}
}
</style>
<section class="wrap page book-page">
  <nav class="crumbs" aria-label="Ruta"><a href="/dashboard.php">Mis niveles</a> / <a href="/level.php?code=<?= e($code) ?>"><?= e(strtoupper($code)) ?></a> / <a href="/book.php?code=<?= e($code) ?>">Libro de estudio</a></nav>
  <header class="book-cover">
    <p class="eyebrow">MYTEACHER · LIBRO DE ESTUDIO <?= e(strtoupper($code)) ?></p>
    <h1><?= e($chapterUnit ? $chapterUnit['title'] : $book['title']) ?></h1>
    <p><?= e($chapter ? $chapter['goal'] : $book['intro']) ?></p>
    <div class="book-badges"><span>Teoría desarrollada</span><span>Ejemplos analizados</span><span>Práctica con soluciones</span></div>
  </header>
  <div class="book-layout">
    <article class="book-paper">
      <?php if ($chapterUnit): ?>
        <?php $bookIllustration = ($chapterUnit['slug'] ?? '') === 'a1-present-simple' ? ['src' => '/assets/images/units/a1-present-simple-photo.php', 'alt' => 'Fotografía de escenas cotidianas: desayuno, trabajo y lectura.', 'caption' => 'Una rutina diaria: desayuno, trabajo y lectura.'] : unit_illustration($chapterUnit); ?>
        <style>
          .book-page:has(.learning-unit) .book-cover{display:none}
          .learning-unit{--lu-ink:#28323a;--lu-muted:#5b6268;--lu-accent:#285d64;--lu-line:#d8d5cc;--lu-soft:#f5f3ed;max-width:860px;margin:0 auto;padding:0 clamp(8px,2vw,22px);color:var(--lu-ink);font-family:Georgia,"Times New Roman",serif;font-size:17px;line-height:1.78}
          .lu-header{padding:18px 0 26px;border-radius:0;background:transparent;color:var(--lu-ink);border-bottom:2px solid #285d64;margin:0 0 20px}
          .lu-cover-grid{display:grid;grid-template-columns:minmax(0,1.08fr) minmax(280px,.92fr);gap:clamp(22px,4vw,42px);align-items:center}
          .lu-cover-copy{max-width:620px}
          .lu-photo{margin:0;padding:8px;border:1px solid #d8d5cc;border-radius:4px;background:#fff;box-shadow:0 15px 35px rgba(24,49,65,.12);transform:rotate(1deg)}
          .lu-photo img{display:block;width:100%;height:320px;max-height:none;object-fit:cover;border-radius:2px}
          .lu-photo figcaption{padding:9px 6px 2px;color:#5b6268;font-size:.82rem;font-style:italic}
          .lu-discovery{position:relative;margin:28px 0 36px;padding:22px clamp(18px,4vw,30px);border-top:1px solid #c8d8cf;border-bottom:1px solid #c8d8cf;background:linear-gradient(110deg,#f4f7f2,#eef4f6);scroll-margin-top:100px}
          .lu-discovery-kicker{font-family:system-ui,sans-serif;color:#42665f;font-size:.72rem;letter-spacing:.13em;font-weight:850;text-transform:uppercase}
          .lu-discovery h2{margin:.3rem 0 .6rem!important;color:#173e51;font-family:Georgia,"Times New Roman",serif;font-size:clamp(1.3rem,2.6vw,1.8rem)}
          .lu-discovery-prompt{padding:14px 18px;background:white;border-left:4px solid #c99a42;font-size:1.08rem;font-weight:700}
          .lu-discovery details{margin-top:12px}
          .lu-discovery details[open]{padding-top:12px;border-top:1px solid #d8d5cc}
          .lu-kicker{font-family:system-ui,sans-serif;font-size:.72rem;font-weight:800;letter-spacing:.13em;text-transform:uppercase;color:#526f70;margin:0 0 12px}
          .lu-header h1{font-family:Georgia,"Times New Roman",serif;font-size:clamp(2.1rem,5vw,3rem);line-height:1.08;margin:.15em 0 .35em;color:#173f49}
          .lu-header p{max-width:68ch;margin:.4em 0;line-height:1.65}
          .lu-objective{margin:18px 0 0;padding:12px 16px;border-left:3px solid #74938a;background:#f5f3ed;border-radius:0}
          .lu-objective strong{display:block;font-family:system-ui,sans-serif;font-size:.72rem;letter-spacing:.09em;text-transform:uppercase;color:#42665f}
          .lu-route{display:flex;flex-wrap:wrap;gap:8px;margin:18px 0 30px;padding:0;list-style:none}
          .lu-route a{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border:1px solid var(--lu-line);border-radius:999px;color:var(--lu-accent);background:#fff;text-decoration:none;font-size:.88rem;font-weight:750}
          .lu-route a:hover,.lu-route a:focus-visible{background:var(--lu-soft);text-decoration:underline}
          .lu-route b{display:grid;place-items:center;width:22px;height:22px;border-radius:50%;background:#e3eef1;font-size:.75rem}
          .lu-section{margin:32px 0;padding:0 0 28px;border-bottom:1px solid var(--lu-line);scroll-margin-top:100px}
          .lu-section:last-of-type{border-bottom:0}
          .lu-section-heading{display:flex;align-items:flex-start;gap:14px;margin:0 0 16px}
          .lu-section-number{flex:0 0 38px;display:grid;place-items:center;width:38px;height:38px;border-radius:12px;background:#e7f0f2;color:var(--lu-accent);font-size:1rem;font-weight:850}
          .lu-section h2{margin:0!important;padding:0!important;border:0!important;font-family:Georgia,"Times New Roman",serif;font-size:clamp(1.3rem,2.5vw,1.65rem);line-height:1.25;color:#173e51}
          .lu-section-intro{margin:-6px 0 18px 52px;color:var(--lu-muted);font-size:.96rem;line-height:1.6}
          .lu-example{margin:16px 0;padding:clamp(18px,4vw,28px);border:1px solid #dce7e9;border-left:5px solid #589078;border-radius:14px;background:#f5f9f6}
          .lu-example-label{display:block;margin-bottom:8px;color:#416e5a;font-size:.74rem;font-weight:850;letter-spacing:.1em;text-transform:uppercase}
          .lu-example blockquote{margin:0 0 10px;color:#173e51;font-family:Georgia,serif;font-size:clamp(1.2rem,2.7vw,1.55rem);font-weight:650;line-height:1.55}
          .lu-example button{margin-top:8px}
          .lu-note{margin:16px 0;padding:16px 18px;border:1px solid #ead8a9;border-left:4px solid #c99a42;border-radius:0 12px 12px 0;background:#fffaf0}
          .lu-rule-card{margin:16px 0;padding:clamp(17px,3vw,24px);border:1px solid var(--lu-line);border-radius:16px;background:#fff}
          .lu-rule-card h3{margin:0 0 8px!important;color:var(--lu-accent);font-size:1.08rem}
          .lu-rule-card p:last-child{margin-bottom:0}
          .lu-apply{padding:clamp(18px,4vw,28px);border-radius:18px;background:var(--lu-soft);border:1px solid #d7e6e7}
          .lu-apply h3{margin-top:0!important;color:#173e51}
          .lu-model{margin:14px 0;padding:16px 18px;background:#fff;border-radius:12px;border:1px solid var(--lu-line)}
          .lu-model summary,.learning-unit details summary{cursor:pointer;font-weight:750;color:var(--lu-accent)}
          .lu-model p[lang=en]{font-family:Georgia,serif;line-height:1.75}
          .lu-review{margin:12px 0 0;padding-left:1.4rem}
          .lu-review li{padding:5px 0;line-height:1.6;font-size:1rem}
          .learning-unit .editorial-theory{margin:20px 0}
          .learning-unit .book-section{margin-top:20px}
          .learning-unit .book-next-actions{gap:10px}
          .learning-unit .book-glossary{margin-top:14px}
          @media(max-width:650px){.learning-unit{font-size:16px}.lu-route{gap:6px}.lu-route a{font-size:.82rem;padding:7px 10px}.lu-section-intro{margin-left:0}.lu-cover-grid{grid-template-columns:1fr}.lu-photo{transform:none}.lu-photo img{height:250px}}
          @media print{.lu-route,.lu-example button,.book-next-actions{display:none!important}.lu-header{background:white;color:#111;border-bottom:2px solid #555;padding:18px 0}.lu-header h1{color:#111}.lu-photo,.lu-rule-card,.lu-apply,.lu-example{break-inside:avoid;box-shadow:none}}
        </style>
        <article class="learning-unit">
          <header class="lu-header">
            <div class="lu-cover-grid">
              <div class="lu-cover-copy">
                <p class="lu-kicker">MyTeacher · Libro de estudio · <?= e(strtoupper($code)) ?> · Unidad <?= (int) $chapterUnit['position'] ?></p>
                <h1><?= e($chapterUnit['title']) ?></h1>
                <div class="lu-objective"><strong>En esta unidad vas a descubrir</strong><?= e($chapter['goal'] ?? $chapterUnit['summary']) ?></div>
              </div>
              <?php if ($bookIllustration): ?><figure class="lu-photo"><img src="<?= e($bookIllustration['src']) ?>" alt="<?= e($bookIllustration['alt']) ?>" width="1200" height="600" loading="lazy" decoding="async"><figcaption><?= e($bookIllustration['caption']) ?></figcaption></figure><?php endif; ?>
            </div>
          </header>

          <div class="book-editorial-layout">
          <div class="book-editorial-feed" aria-label="Contenido de la unidad">

          <?php if ($chapter && !empty($chapter['practice'])): [$hookPrompt, $hookAnswer, $hookWhy] = $chapter['practice'][0]; ?>
          <section class="lu-discovery" aria-label="Desafío de entrada">
            <p class="lu-discovery-kicker">Un desafío para empezar</p>
            <h2>¿Qué respuesta elegirías?</h2>
            <p class="lu-discovery-prompt"><?= e($hookPrompt) ?></p>
            <p>Probá resolverlo antes de leer la explicación. Después abrí la respuesta para comparar tu razonamiento.</p>
            <details><summary>Revelar respuesta explicada</summary><p><strong>Respuesta:</strong> <?= e($hookAnswer) ?></p><p><?= e($hookWhy) ?></p></details>
          </section>
          <?php endif; ?>

          <section class="lu-section" id="lu-example">
            <div class="lu-section-heading"><span class="lu-section-number">1</span><h2>Observá el inglés en contexto</h2></div>
            <p class="lu-section-intro">Leé el ejemplo completo. Después fijate qué parte de la frase comunica la idea central de esta unidad.</p>
            <?php if ($chapter): ?>
            <figure class="lu-example"><figcaption class="lu-example-label">Ejemplo modelo</figcaption><blockquote lang="en"><?= e($chapter['example']) ?></blockquote><button type="button" class="linkbtn speak" data-say="<?= e($chapter['example']) ?>">▶ Escuchar el ejemplo</button></figure>
            <aside class="lu-note"><strong>¿Qué está pasando?</strong><br><?= e($chapter['reason']) ?></aside>
            <?php else: ?><p><?= e($chapterUnit['summary']) ?></p><?php endif; ?>
          </section>

          <section class="lu-section" id="lu-rule">
            <div class="lu-section-heading"><span class="lu-section-number">2</span><h2>Desarrollo teórico</h2></div>
            <p class="lu-section-intro">Leé la explicación en orden. Las tablas resumen las formas y los ejemplos muestran cómo se usan en una situación real.</p>
            <section class="theory book-theory" id="chapter-theory" data-unit-id="<?= (int)$chapterUnit['id'] ?>">
              <?= book_theory($chapterUnit['theory_html'], ['unit' => (int) $chapterUnit['position'], 'title' => $chapterUnit['title'], 'summary' => $chapterUnit['summary']]) ?>
            </section>
          </section>

          <?php $words = json_decode($chapterUnit['vocab_json'], true) ?: []; if ($words): ?>
          <section class="lu-section" id="lu-vocabulary">
            <div class="lu-section-heading"><span class="lu-section-number">3</span><h2>Vocabulario clave</h2></div>
            <p class="lu-section-intro">Palabras y expresiones para comprender los ejemplos y completar las actividades.</p>
            <dl class="book-glossary"><?php foreach ($words as $word): ?><div><dt lang="en"><?= e($word[0]) ?></dt><dd><?= e($word[1]) ?></dd></div><?php endforeach; ?></dl>
          </section>
          <?php endif; ?>

          <section class="lu-section" id="lu-practice">
            <div class="lu-section-heading"><span class="lu-section-number">4</span><h2>Actividades guiadas</h2></div>
            <p class="lu-section-intro">Resolvé cada consigna, comprobá tu respuesta y leé por qué es correcta. Si te equivocás, volvé a la regla y probá de nuevo.</p>
            <?php if ($chapter): $editorialPracticeOnly = true; $editorialSkipPracticeCount = 1; require __DIR__ . '/study_chapter.php'; unset($editorialPracticeOnly, $editorialSkipPracticeCount); else: ?><a class="btn" href="/unit.php?id=<?= (int)$chapterUnit['id'] ?>#t-practice">Abrir la práctica guiada →</a><?php endif; ?>
          </section>

          <section class="lu-section" id="lu-apply">
            <div class="lu-section-heading"><span class="lu-section-number">5</span><h2>Producción personal</h2></div>
            <?php if ($chapter): ?>
            <div class="lu-apply"><h3>Tu producción</h3><p><?= e($chapter['task']) ?></p><details class="lu-model"><summary>Ver un modelo y tomar ideas</summary><p lang="en"><?= e($chapter['model']) ?></p></details><h3>Ahora hablá</h3><p><?= e($chapter['speaking']) ?></p></div>
            <?php else: ?><div class="lu-apply"><p>Escribí y decí tres oraciones propias para aplicar lo que aprendiste.</p></div><?php endif; ?>
          </section>

          <section class="lu-section" id="lu-review">
            <div class="lu-section-heading"><span class="lu-section-number">6</span><h2>Repaso de la unidad</h2></div>
            <p>Tapá la regla y comprobá si podés:</p>
            <ul class="lu-review"><li>Explicar la idea principal con tus palabras.</li><li>Crear un ejemplo propio y justificar la forma que elegiste.</li><li>Usar el inglés de esta unidad en una situación cotidiana.</li></ul>
          </section>

          <section class="book-section book-practice" id="chapter-platform-practice"><h3>Seguí practicando</h3><p>Reforzá el contenido con los ejercicios de la unidad, el cuaderno de gramática o el material descargable.</p><div class="book-next-actions"><a class="btn" href="/unit.php?id=<?= (int) $chapterUnit['id'] ?>#t-practice">Continuar con ejercicios →</a><a class="btn btn-ghost" href="/grammar.php?id=<?= (int) $chapterUnit['id'] ?>">Abrir cuaderno de gramática</a><a class="btn btn-ghost" href="/book-pdf.php?code=<?= e($code) ?>&amp;chapter=<?= e($chapterUnit['slug']) ?>">Descargar PDF</a></div></section>
          <p class="edition-foot"><a href="/dashboard.php">Volver al panel de aprendizaje</a></p></p>
        </div>
        <aside class="book-editorial-nav" aria-label="Panel de estudio">
          <nav class="chapter-contents" aria-label="Contenido de la unidad">
            <strong>Contenido de la unidad</strong>
            <p class="chapter-progress-help">Recorrido del capítulo</p>
            <ol>
              <li><a href="#lu-example">Inglés en contexto</a></li>
              <li><a href="#lu-rule">Desarrollo teórico</a></li>
              <li><a href="#lu-vocabulary">Vocabulario clave</a></li>
              <li><a href="#lu-practice">Actividades guiadas</a></li>
              <li><a href="#lu-apply">Producción personal</a></li>
              <li><a href="#lu-review">Repaso de la unidad</a></li>
            </ol>
          </nav>
          <section class="book-editorial-extra">
            <p class="book-editorial-nav-label">HERRAMIENTAS</p>
            <h2>Seguí practicando</h2>
            <a href="/unit.php?id=<?= (int) $chapterUnit['id'] ?>#t-practice">Ejercicios interactivos <span aria-hidden="true">↗</span></a>
            <a href="/grammar.php?id=<?= (int) $chapterUnit['id'] ?>">Cuaderno de gramática <span aria-hidden="true">↗</span></a>
            <a href="/book-pdf.php?code=<?= e($code) ?>&amp;chapter=<?= e($chapterUnit['slug']) ?>">Descargar PDF <span aria-hidden="true">↓</span></a>
          </section>
          <section class="book-editorial-extra book-editorial-note">
            <p class="book-editorial-nav-label">UNA SUGERENCIA</p>
            <p>Leé el ejemplo, encontrá la regla y probá usarla con una frase propia.</p>
          </section>
        </aside>
      </div>
        </article>
        <nav class="book-pagination" aria-label="Capítulos"><?php if ($previous): ?><a href="/book.php?code=<?= e($code) ?>&amp;chapter=<?= e($previous['slug']) ?>">← <?= e($previous['title']) ?></a><?php endif; ?><?php if ($next): ?><a href="/book.php?code=<?= e($code) ?>&amp;chapter=<?= e($next['slug']) ?>"><?= e($next['title']) ?> →</a><?php else: ?><a href="/book.php?code=<?= e($code) ?>#project">Proyecto de cierre →</a><?php endif; ?></nav>
      <?php else: ?><ul><?php foreach ($book['outcomes'] as $outcome): ?><li><?= e($outcome) ?></li><?php endforeach; ?></ul>
        <h2>Antes de empezar</h2><p><?= e($book['before']) ?></p>
        <h2>Cómo trabajar cada capítulo</h2><ol class="book-method"><li><strong>Leé para comprender.</strong> Identificá qué comunica la estructura y qué situaciones resuelve.</li><li><strong>Observá el ejemplo.</strong> Explicá por qué se eligió cada forma y comparala con otra posible.</li><li><strong>Practicá sin mirar.</strong> Resolvé las cuatro actividades en papel; después consultá las soluciones comentadas.</li><li><strong>Producí.</strong> Escribí y hablá usando ideas propias. Compará tu texto con el modelo y revisá errores.</li><li><strong>Comprobá y retomá.</strong> Completá la práctica interactiva y volvé después a lo que todavía no podés explicar.</li></ol>
        <p class="book-note">Organizá el estudio en sesiones de lectura, práctica y revisión. El avance depende de lo que podés comprender y producir; no de cuántas páginas recorrés.</p>
        <?php if ($units): ?><a class="btn" href="/book.php?code=<?= e($code) ?>&amp;chapter=<?= e($units[0]['slug']) ?>">Empezar el primer capítulo →</a><?php else: ?><p>Este nivel todavía no tiene capítulos publicados.</p><?php endif; ?>
        <?php require __DIR__ . '/study_picture.php'; ?>
        <section class="book-section" id="project"><p class="eyebrow">INTEGRAR LO APRENDIDO</p><h2>Proyecto de cierre</h2><p><?= e($book['project']) ?></p><h3>Lista de revisión del nivel</h3><ul><?php foreach ($book['review'] as $question): ?><li><?= e($question) ?></li><?php endforeach; ?></ul><p>Guardá un primer borrador y una versión revisada. Marcá qué cambiaste y por qué. Si no podés justificar una forma, retomá el capítulo correspondiente.</p></section>
        <p class="fine">Este libro desarrolla las unidades publicadas del programa. Sus capítulos y proyectos son material de estudio autónomo; no constituyen por sí solos una evaluación completa ni una certificación de nivel.</p>
      <?php endif; ?>
    </article>
  </div>
</section>

