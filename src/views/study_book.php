<link rel="stylesheet" href="/assets/book.css?v=3">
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
          .learning-unit{--lu-ink:#1d2b3a;--lu-muted:#536579;--lu-accent:#1d5570;--lu-line:#dce5eb;--lu-soft:#f2f7f8;max-width:920px;margin:0 auto;color:var(--lu-ink);font-size:17px;line-height:1.72}
          .lu-header{padding:clamp(24px,5vw,48px);border-radius:22px;background:linear-gradient(130deg,#153c52,#28667a);color:#fff;margin:0 0 24px}
          .lu-kicker{font-size:.76rem;font-weight:800;letter-spacing:.13em;text-transform:uppercase;color:#b9dfd0;margin:0 0 12px}
          .lu-header h1{font-size:clamp(2.1rem,5vw,3.4rem);line-height:1.08;margin:.15em 0 .35em;color:#fff}
          .lu-header p{max-width:68ch;margin:.4em 0;line-height:1.65}
          .lu-objective{margin:20px 0 0;padding:16px 18px;border-left:4px solid #c5df8a;background:rgba(255,255,255,.1);border-radius:0 12px 12px 0}
          .lu-objective strong{display:block;font-size:.76rem;letter-spacing:.09em;text-transform:uppercase;color:#d9edb8}
          .lu-route{display:flex;flex-wrap:wrap;gap:8px;margin:18px 0 30px;padding:0;list-style:none}
          .lu-route a{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border:1px solid var(--lu-line);border-radius:999px;color:var(--lu-accent);background:#fff;text-decoration:none;font-size:.88rem;font-weight:750}
          .lu-route a:hover,.lu-route a:focus-visible{background:var(--lu-soft);text-decoration:underline}
          .lu-route b{display:grid;place-items:center;width:22px;height:22px;border-radius:50%;background:#e3eef1;font-size:.75rem}
          .lu-photo{margin:0 0 30px;padding:10px;border:1px solid var(--lu-line);border-radius:18px;background:#fff;box-shadow:0 12px 32px rgba(24,49,65,.07)}
          .lu-photo img{display:block;width:100%;height:auto;max-height:450px;object-fit:cover;border-radius:12px}
          .lu-photo figcaption{padding:10px 8px 2px;color:var(--lu-muted);font-size:.9rem}
          .lu-section{margin:32px 0;padding:0 0 28px;border-bottom:1px solid var(--lu-line);scroll-margin-top:100px}
          .lu-section:last-of-type{border-bottom:0}
          .lu-section-heading{display:flex;align-items:flex-start;gap:14px;margin:0 0 16px}
          .lu-section-number{flex:0 0 38px;display:grid;place-items:center;width:38px;height:38px;border-radius:12px;background:#e7f0f2;color:var(--lu-accent);font-size:1rem;font-weight:850}
          .lu-section h2{margin:0!important;padding:0!important;border:0!important;font-size:clamp(1.3rem,2.5vw,1.7rem);line-height:1.25;color:#173e51}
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
          .lu-review{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:16px 0 0;padding:0;list-style:none}
          .lu-review li{padding:13px 14px;border:1px solid var(--lu-line);border-radius:12px;background:#fff;line-height:1.5;font-size:.92rem}
          .learning-unit .editorial-theory{margin:20px 0}
          .learning-unit .book-section{margin-top:20px}
          .learning-unit .book-next-actions{gap:10px}
          .learning-unit .book-glossary{margin-top:14px}
          @media(max-width:650px){.learning-unit{font-size:16px}.lu-route{gap:6px}.lu-route a{font-size:.82rem;padding:7px 10px}.lu-section-intro{margin-left:0}.lu-review{grid-template-columns:1fr}.lu-photo img{max-height:280px}}
          @media print{.lu-route,.lu-example button,.book-next-actions{display:none!important}.lu-header{background:white;color:#111;border:1px solid #aaa;padding:18px}.lu-header h1{color:#111}.lu-photo,.lu-rule-card,.lu-apply,.lu-example{break-inside:avoid;box-shadow:none}}
        </style>
        <article class="learning-unit">
          <header class="lu-header">
            <p class="lu-kicker">MyTeacher · Libro de estudio · <?= e(strtoupper($code)) ?> · Unidad <?= (int) $chapterUnit['position'] ?></p>
            <h1><?= e($chapterUnit['title']) ?></h1>
            <div class="lu-objective"><strong>Al terminar vas a poder</strong><?= e($chapter['goal'] ?? $chapterUnit['summary']) ?></div>
          </header>

          <nav aria-label="Recorrido de aprendizaje"><ol class="lu-route">
            <li><a href="#lu-example"><b>1</b> Observá</a></li><li><a href="#lu-rule"><b>2</b> Comprendé</a></li><li><a href="#lu-practice"><b>3</b> Practicá</a></li><li><a href="#lu-apply"><b>4</b> Aplicá</a></li>
          </ol></nav>

          <?php if ($bookIllustration): ?><figure class="lu-photo"><img src="<?= e($bookIllustration['src']) ?>" alt="<?= e($bookIllustration['alt']) ?>" width="1200" height="600" loading="lazy" decoding="async"><figcaption><?= e($bookIllustration['caption']) ?></figcaption></figure><?php endif; ?>

          <section class="lu-section" id="lu-example">
            <div class="lu-section-heading"><span class="lu-section-number">1</span><h2>Observá el inglés en contexto</h2></div>
            <p class="lu-section-intro">Leé el ejemplo completo. Después fijate qué parte de la frase comunica la idea central de esta unidad.</p>
            <?php if ($chapter): ?>
            <figure class="lu-example"><figcaption class="lu-example-label">Ejemplo modelo</figcaption><blockquote lang="en"><?= e($chapter['example']) ?></blockquote><button type="button" class="linkbtn speak" data-say="<?= e($chapter['example']) ?>">▶ Escuchar el ejemplo</button></figure>
            <aside class="lu-note"><strong>¿Qué está pasando?</strong><br><?= e($chapter['reason']) ?></aside>
            <?php else: ?><p><?= e($chapterUnit['summary']) ?></p><?php endif; ?>
          </section>

          <section class="lu-section" id="lu-rule">
            <div class="lu-section-heading"><span class="lu-section-number">2</span><h2>Comprendé la regla paso a paso</h2></div>
            <?php if ($chapter): ?>
            <div class="lu-rule-card"><h3>La idea principal</h3><p><?= e($chapter['explain']) ?></p></div>
            <div class="lu-rule-card"><h3>Cómo elegir la forma correcta</h3><p><?= e($chapter['contrast']) ?></p></div>
            <?php $visual = study_visual($chapterUnit['slug'] ?? ''); if ($visual): ?><div class="lu-rule-card"><h3>Por qué se construye así</h3><p><?= e($visual['foundation']) ?></p></div><?php endif; ?>
            <?php else: ?><div class="lu-rule-card"><h3>Idea principal</h3><p><?= e($chapterUnit['summary']) ?></p></div><?php endif; ?>
            <details class="editorial-theory"><summary>Ver explicación ampliada, formas y más ejemplos</summary>
              <section class="theory book-theory" id="chapter-theory" data-unit-id="<?= (int)$chapterUnit['id'] ?>"><h3>Desarrollo completo de la unidad</h3><?= book_theory($chapterUnit['theory_html'], ['unit' => (int) $chapterUnit['position'], 'title' => $chapterUnit['title'], 'summary' => $chapterUnit['summary']]) ?></section>
            </details>
          </section>

          <section class="lu-section" id="lu-practice">
            <div class="lu-section-heading"><span class="lu-section-number">3</span><h2>Practicá con orientación</h2></div>
            <p class="lu-section-intro">Resolvé cada consigna, comprobá tu respuesta y leé por qué es correcta. Si te equivocás, volvé a la regla y probá de nuevo.</p>
            <?php if ($chapter): $editorialPracticeOnly = true; require __DIR__ . '/study_chapter.php'; unset($editorialPracticeOnly); else: ?><a class="btn" href="/unit.php?id=<?= (int)$chapterUnit['id'] ?>#t-practice">Abrir la práctica guiada →</a><?php endif; ?>
          </section>

          <section class="lu-section" id="lu-apply">
            <div class="lu-section-heading"><span class="lu-section-number">4</span><h2>Usá lo aprendido para comunicar</h2></div>
            <?php if ($chapter): ?>
            <div class="lu-apply"><h3>Tu producción</h3><p><?= e($chapter['task']) ?></p><details class="lu-model"><summary>Ver un modelo y tomar ideas</summary><p lang="en"><?= e($chapter['model']) ?></p></details><h3>Ahora hablá</h3><p><?= e($chapter['speaking']) ?></p></div>
            <?php else: ?><div class="lu-apply"><p>Escribí y decí tres oraciones propias para aplicar lo que aprendiste.</p></div><?php endif; ?>
            <?php $words = json_decode($chapterUnit['vocab_json'], true) ?: []; if ($words): ?><details><summary>Vocabulario clave de la unidad</summary><dl class="book-glossary"><?php foreach ($words as $word): ?><div><dt lang="en"><?= e($word[0]) ?></dt><dd><?= e($word[1]) ?></dd></div><?php endforeach; ?></dl></details><?php endif; ?>
          </section>

          <section class="lu-section" id="lu-review">
            <div class="lu-section-heading"><span class="lu-section-number">5</span><h2>Repasá antes de avanzar</h2></div>
            <p>Tapá la regla y comprobá si podés:</p>
            <ul class="lu-review"><li>Explicar la idea principal con tus palabras.</li><li>Crear un ejemplo propio y justificar la forma que elegiste.</li><li>Usar el inglés de esta unidad en una situación cotidiana.</li></ul>
          </section>

          <section class="book-section book-practice" id="chapter-platform-practice"><h3>Seguí practicando</h3><p>Reforzá el contenido con los ejercicios de la unidad, el cuaderno de gramática o el material descargable.</p><div class="book-next-actions"><a class="btn" href="/unit.php?id=<?= (int) $chapterUnit['id'] ?>#t-practice">Continuar con ejercicios →</a><a class="btn btn-ghost" href="/grammar.php?id=<?= (int) $chapterUnit['id'] ?>">Abrir cuaderno de gramática</a><a class="btn btn-ghost" href="/book-pdf.php?code=<?= e($code) ?>&amp;chapter=<?= e($chapterUnit['slug']) ?>">Descargar PDF</a></div></section>
          <p class="edition-foot"><a href="/dashboard.php">Volver al panel de aprendizaje</a></p>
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

