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
      <?php if ($chapterUnit && $chapterUnit['slug'] === 'a1-present-simple'): ?>
<style>
.book-page:has(.editorial-lesson) .book-cover{display:none}.editorial-lesson{max-width:850px;margin:auto;color:#233047;font-family:inherit;font-size:17px;line-height:1.7}.editorial-lesson h1{font-size:clamp(2rem,5vw,3.4rem);line-height:1.1;margin:.3em 0}.editorial-lesson h2{font-size:1.55rem;border-bottom:1px solid #d9e0e7;padding-bottom:.35em;margin-top:1.6em}.editorial-lesson .edition{font:700 12px/1.5 system-ui;letter-spacing:.15em;color:#356b83}.editorial-lesson table{width:100%;border-collapse:collapse;font:inherit}.editorial-lesson td,.editorial-lesson th{padding:10px;text-align:left;border-bottom:1px solid #d9e0e7}.editorial-lesson th{background:#edf3f7}.editorial-lesson aside{border-left:4px solid #b88b42;background:#fff9ed;padding:14px 20px;margin:20px 0}.editorial-lesson .speak{font:600 13px system-ui;margin-left:8px}.editorial-lesson details{margin:16px 0}.editorial-lesson summary{cursor:pointer;font-weight:bold}.editorial-lesson .edition-foot{border-top:1px solid #d9e0e7;padding-top:20px}.editorial-lesson svg{width:100%;height:auto;max-height:150px}
.editorial-lesson .editorial-listen-heading{display:flex;align-items:center;gap:12px}.editorial-lesson .editorial-audio{display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border:1px solid #d9e0e7;border-radius:50%;background:#f5f8fa;color:#356b83;cursor:pointer;margin:0;flex:none;transition:background .18s,color .18s}.editorial-lesson .editorial-audio:hover{background:#356b83;color:white}.editorial-lesson .editorial-audio:focus-visible{outline:2px solid #356b83;outline-offset:3px}.editorial-lesson .editorial-audio svg{width:22px;height:22px}</style>
<article class="editorial-lesson">
<p class="edition">MYTEACHER · A1 · STUDY GUIDE</p>
<h1>Present simple</h1><p><em>Everyday routines and facts</em></p>
<p>Al terminar esta unidad podrás describir hábitos, expresar hechos y formular preguntas sobre rutinas.</p>
<figure class="routine-photo"><img src="/assets/images/units/a1-present-simple-photo.php" alt="Fotografía en tres escenas: desayuno por la mañana, trabajo con una computadora y lectura por la noche." width="1200" height="600" loading="lazy" style="display:block;width:100%;height:auto;max-width:900px;border-radius:14px;margin:18px auto"><figcaption>Una rutina diaria: desayuno, trabajo y lectura.</figcaption></figure>
<h2 class="editorial-listen-heading">01 · Read and listen <button type="button" class="speak editorial-audio" aria-label="Escuchar la lectura en inglés" title="Escuchar la lectura" data-say="I wake up at seven. I work from nine to five. My sister works at home. We read in the evening."><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4z"/><path d="M15 9a4 4 0 0 1 0 6m3-9a8 8 0 0 1 0 12"/></svg></button></h2><p lang="en">I wake up at seven. I work from nine to five. My sister works at home. We read in the evening. </p>
<details><summary>Traducción</summary><p>Me despierto a las siete. Trabajo de nueve a cinco. Mi hermana trabaja en casa. Leemos por la noche.</p></details>
<h2>02 · Grammar in context</h2><p>Usamos el presente simple para hábitos, rutinas y hechos generales. En afirmaciones con he, she o it, el verbo normalmente termina en -s.</p>
<table><thead><tr><th>Forma</th><th>Ejemplo</th></tr></thead><tbody><tr><td>I / you / we / they + verb</td><td>I work.</td></tr><tr><td>He / she / it + verb + s</td><td>She works.</td></tr><tr><td>Don't / doesn't + verb</td><td>She doesn't work.</td></tr><tr><td>Do / does + subject + verb?</td><td>Does she work?</td></tr></tbody></table>
<aside><strong>Remember</strong><br>Después de does o doesn't, el verbo vuelve a su forma base: Does she work? No: Does she works?</aside>
<p>Algunos verbos agregan -es (go → goes, watch → watches); consonante + y cambia a -ies (study → studies). Have cambia a has.</p>
<h2>03 · Recall and practise</h2>
<p>Elegí la opción correcta. Recibí la corrección al instante.</p>
<style>.editorial-quiz fieldset{border:0;border-bottom:1px solid #e4e9ee;padding:12px 0;margin:0;min-width:0}.editorial-quiz legend{font-size:1rem;font-weight:600;padding-top:10px}.editorial-quiz label{display:inline-flex;align-items:center;gap:6px;border:1px solid #d5dfe7;border-radius:7px;padding:5px 12px;margin:4px 5px 4px 0;cursor:pointer;font-size:.9rem;line-height:1.5;transition:background .15s,border-color .15s}.editorial-quiz label input{width:14px;height:14px;margin:0;accent-color:#356b83}.editorial-quiz label:hover{background:#f0f5f8}.editorial-quiz label:has(input:checked){background:#e8f2ff;border-color:#356b83}.editorial-quiz label.is-right{background:#e8f6ee;border-color:#27834d;color:#17633c}.editorial-quiz label.is-wrong{background:#fff1ed;border-color:#c56a50;color:#9a3412}.editorial-quiz .quiz-feedback{margin:4px 0;font-size:.85rem;font-weight:500}.editorial-quiz .quiz-score{font-size:.9rem;font-weight:650}</style>
<div class="editorial-quiz" id="editorial-quiz"><form hidden id="editorial-token"><?= csrf_field() ?></form><p class="quiz-save" role="status"></p>
<?php $pilotQuestions = [
['She ___ English every day.', ['study','studies','studying'], 1, 'Con she, study cambia a studies.'],
['He ___ on Sundays.', ["don't work","doesn't works","doesn't work"], 2, "Después de doesn't usamos el verbo base: work."],
['___ you live in Argentina?', ['Do','Does','Are'], 0, 'Con you usamos Do para formular preguntas en presente simple.'],
['My brother ___ TV at night.', ['watch','watches','watchs'], 1, 'Con he, watch agrega -es.'],
['Does she ___ coffee?', ['drinks','drink','drinking'], 1, 'Después de Does usamos drink, sin -s.']
]; foreach ($pilotQuestions as $qi => [$sentence,$options,$correct,$explanation]): ?>
<fieldset data-question="<?= (int)$qi ?>" data-passed="<?= !empty($pilotSaved[$qi]) ? 1 : 0 ?>" data-correct="<?= (int)$correct ?>" data-explanation="<?= e($explanation) ?>"><legend><?= $qi+1 ?>. <?= e($sentence) ?></legend>
<?php foreach ($options as $oi => $option): ?><label><input type="radio" name="pilot-<?= $qi ?>" value="<?= $oi ?>"<?= !empty($pilotSaved[$qi]) && $oi === $correct ? " checked" : "" ?>> <?= e($option) ?></label><?php endforeach; ?>
<p class="quiz-feedback" role="status"></p></fieldset>
<?php endforeach; ?>
<p class="quiz-score" aria-live="polite">0 de 5 correctas</p>
</div>
<script>
(function(){const quiz=document.getElementById('editorial-quiz');if(!quiz)return;const fields=[...quiz.querySelectorAll('fieldset')];function score(){quiz.querySelector('.quiz-score').textContent=fields.filter(f=>f.dataset.passed==='1').length+' de '+fields.length+' correctas';}let pending=0,failed=false;const status=quiz.querySelector('.quiz-save');function save(f,selected){const body=new FormData(document.getElementById('editorial-token'));body.set('editorial_question',f.dataset.question);body.set('editorial_option',selected.value);pending++;status.textContent='Guardando…';fetch(location.href,{method:'POST',body,credentials:'same-origin'}).then(async r=>{if(!r.ok||!(await r.json()).saved)throw Error('save');}).catch(()=>{failed=true;}).finally(()=>{pending--;if(!pending)status.textContent=failed?'Algún intento no se pudo guardar.':'Progreso guardado.';});}fields.forEach(f=>{const feedback=f.querySelector('.quiz-feedback');f.addEventListener('change',()=>{const selected=f.querySelector('input:checked');if(!selected)return;const ok=selected.value===f.dataset.correct;f.querySelectorAll('label').forEach(l=>l.classList.remove('is-right','is-wrong'));selected.closest('label').classList.add(ok?'is-right':'is-wrong');if(ok)f.dataset.passed='1';save(f,selected);feedback.textContent=ok?'✓ Correcto. '+f.dataset.explanation:'✕ Incorrecto. Intentá otra opción.';feedback.style.color=ok?'#17633c':'#9a3412';score();});});score();})();
</script>
<h2>04 · Use it</h2><p>Contá tres cosas que hacés todos los días y una que hace otra persona. Leelas en voz alta. Mañana, intentá recordarlas sin mirar.</p>
<p><a class="btn" href="/unit.php?id=<?= (int)$chapterUnit['id'] ?>#t-practice">Continuar aprendiendo →</a></p>

<p class="edition-foot"><a href="/dashboard.php">Volver a mi sesión</a></p>
</article>
<?php elseif ($chapterUnit): ?>
        <?php $bookIllustration = unit_illustration($chapterUnit); ?>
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

