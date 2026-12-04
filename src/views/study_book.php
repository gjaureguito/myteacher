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
          .book-page:has(.editorial-lesson) .book-cover{display:none}
          .editorial-lesson{max-width:850px;margin:auto;color:#233047;font-family:inherit;font-size:17px;line-height:1.7}
          .editorial-lesson h1{font-size:clamp(2rem,5vw,3.4rem);line-height:1.1;margin:.3em 0}
          .editorial-lesson h2{font-size:1.55rem;border-bottom:1px solid #d9e0e7;padding-bottom:.35em;margin-top:1.6em}
          .editorial-lesson h3{font-size:1.15rem;margin-top:1.3em}
          .editorial-lesson .edition{font:700 12px/1.5 system-ui;letter-spacing:.15em;color:#356b83}
          .editorial-lesson .editorial-example{padding:clamp(18px,4vw,30px);background:#f5f8fa;border:1px solid #d9e0e7;border-radius:16px}
          .editorial-lesson .editorial-example blockquote{margin:0;font-size:clamp(1.2rem,3vw,1.55rem);font-weight:650;line-height:1.55;color:#173d68}
          .editorial-lesson .editorial-photo{margin:22px 0;padding:10px;background:#fff;border:1px solid #d9e0e7;border-radius:16px}
          .editorial-lesson .editorial-photo img{display:block;width:100%;height:auto;max-height:430px;object-fit:cover;border-radius:10px}
          .editorial-lesson .editorial-photo figcaption{padding:9px 5px 2px;color:#526276;font-size:.92rem}
          .editorial-lesson aside{border-left:4px solid #b88b42;background:#fff9ed;padding:14px 20px;margin:20px 0}
          .editorial-lesson details{margin:16px 0;padding:12px 16px;border:1px solid #d9e0e7;border-radius:10px;background:#fff}
          .editorial-lesson summary{cursor:pointer;font-weight:700;color:#244b77}
          .editorial-lesson .edition-foot{border-top:1px solid #d9e0e7;padding-top:20px;margin-top:30px}
          .editorial-lesson .book-chapter-developed{font:inherit;color:inherit}
          .editorial-lesson .book-chapter-developed h2{font-size:1.55rem;border-bottom:1px solid #d9e0e7;padding-bottom:.35em;margin-top:1.6em}
          .editorial-lesson .book-chapter-developed h3{font-size:1.15rem}
          @media(max-width:650px){.editorial-lesson{font-size:16px}}
        </style>
        <article class="editorial-lesson">
          <p class="edition">MYTEACHER · <?= e(strtoupper($code)) ?> · STUDY GUIDE</p>
          <h1><?= e($chapterUnit['title']) ?></h1>
          <?php if ($chapter): ?><p><em><?= e($chapter['goal']) ?></em></p><?php endif; ?>
          <p><?= e($chapterUnit['summary']) ?></p>
          <?php if ($bookIllustration): ?>
          <figure class="editorial-photo"><img src="<?= e($bookIllustration['src']) ?>" alt="<?= e($bookIllustration['alt']) ?>" width="1200" height="600" loading="lazy" decoding="async"><figcaption><?= e($bookIllustration['caption']) ?></figcaption></figure>
          <?php endif; ?>
          <h2>01 · Read and listen</h2>
          <?php if ($chapter): ?>
          <div class="editorial-example"><blockquote lang="en"><?= e($chapter['example']) ?></blockquote><button type="button" class="speak" data-say="<?= e($chapter['example']) ?>">▶ Escuchar el ejemplo</button></div>
          <details><summary>¿Qué expresa este ejemplo?</summary><p><?= e($chapter['reason']) ?></p></details>
          <?php else: ?><p>Leé los ejemplos de la regla y escuchá las oraciones de la unidad.</p><?php endif; ?>
          <h2>02 · Grammar in context</h2>
          <?php if ($chapter): ?><p><?= e($chapter['explain']) ?></p><p><?= e($chapter['contrast']) ?></p><?php else: ?><p><?= e($chapterUnit['summary']) ?></p><?php endif; ?>
          <details class="editorial-theory"><summary>Ver la regla completa y sus ejemplos</summary>
            <section class="theory book-theory" id="chapter-theory" data-unit-id="<?= (int)$chapterUnit['id'] ?>"><h3>Fundamentos de la unidad</h3><p>Leé esta explicación después de identificar la idea principal. Observá las formas y compará los ejemplos.</p>
              <?= book_theory($chapterUnit['theory_html'], ['unit' => (int) $chapterUnit['position'], 'title' => $chapterUnit['title'], 'summary' => $chapterUnit['summary']]) /* contenido publicado */ ?>
            </section>
          </details>
          <h2>03 · Recall and practise</h2>
          <p>Elegí una respuesta, comprobá tu elección y leé la explicación. Si te equivocás, revisá la regla y volvé a intentarlo.</p>
          <?php if ($chapter): $editorialPracticeOnly = true; require __DIR__ . '/study_chapter.php'; unset($editorialPracticeOnly); else: ?><p><a class="btn" href="/unit.php?id=<?= (int)$chapterUnit['id'] ?>#t-practice">Abrir la práctica guiada →</a></p><?php endif; ?>
          <h2>04 · Use it</h2>
          <?php if ($chapter): ?><h3>Write your own answer</h3><p><?= e($chapter['task']) ?></p><details><summary>Leer un ejemplo para empezar</summary><p lang="en"><?= e($chapter['model']) ?></p></details><h3>Speak</h3><p><?= e($chapter['speaking']) ?></p>
          <?php else: ?><p>Creá tres oraciones propias para aplicar lo aprendido y después comprobá tus respuestas en la práctica.</p><?php endif; ?>
          <?php $words = json_decode($chapterUnit['vocab_json'], true) ?: []; if ($words): ?><details><summary>Words to use in context</summary><dl class="book-glossary"><?php foreach ($words as $word): ?><div><dt lang="en"><?= e($word[0]) ?></dt><dd><?= e($word[1]) ?></dd></div><?php endforeach; ?></dl></details><?php endif; ?>
          <section class="book-section book-practice" id="chapter-platform-practice"><h3>Continue practising</h3><p>Resolvé ahora los ejercicios de la unidad para reforzar gramática, vocabulario, comprensión y expresión.</p><div class="book-next-actions"><a class="btn" href="/unit.php?id=<?= (int) $chapterUnit['id'] ?>#t-practice">Continuar con la práctica →</a><a class="btn btn-ghost" href="/grammar.php?id=<?= (int) $chapterUnit['id'] ?>">Abrir el cuaderno de gramática</a><a class="btn btn-ghost" href="/book-pdf.php?code=<?= e($code) ?>&amp;chapter=<?= e($chapterUnit['slug']) ?>">Descargar material en PDF</a></div></section>
          <p class="edition-foot"><a href="/dashboard.php">Volver a mi sesión</a></p>
        </article>
        <nav class="book-pagination" aria-label="Capítulos"><?php if ($previous): ?><a href="/book.php?code=<?= e($code) ?>&amp;chapter=<?= e($previous['slug']) ?>">← <?= e($previous['title']) ?></a><?php endif; ?><?php if ($next): ?><a href="/book.php?code=<?= e($code) ?>&amp;chapter=<?= e($next['slug']) ?>"><?= e($next['title']) ?> →</a><?php else: ?><a href="/book.php?code=<?= e($code) ?>#project">Proyecto de cierre →</a><?php endif; ?></nav>
      <?php else: ?>
        <h2>Qué vas a aprender</h2><ul><?php foreach ($book['outcomes'] as $outcome): ?><li><?= e($outcome) ?></li><?php endforeach; ?></ul>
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

