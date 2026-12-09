<?php
$full = has_full_access($u);
$colors = level_colors();
$first = explode(' ', $u['name'])[0];
?>
<link rel="stylesheet" href="/assets/learning-route.css?v=1">
<link rel="stylesheet" href="/assets/roadmap.css?v=1">
<section class="wrap page learning-dashboard">
  <?php
    $doneUnits = 0; $allSolved = 0; $allTotal = 0;
    foreach ($lp as $p) { $allSolved += $p['solved']; $allTotal += $p['total']; }
    $globalPct = $allTotal ? (int) round($allSolved * 100 / $allTotal) : 0;
  ?>
  <header class="dash-hero">
    <div>
      <p class="eyebrow">TU ESPACIO DE APRENDIZAJE</p>
      <h1><span data-greet>Hola</span>, <?= e($first) ?></h1>
      <p class="muted">Tu inglés crece conversación a conversación.</p>
    </div>
    <div class="dash-hero-side">
      <span class="pill <?= $full ? 'pill-ok' : 'pill-demo' ?>"><?= e(sub_label($u)) ?></span>
      <a class="dash-feedback" href="/opinion.php">¿Cómo te está yendo? Compartí tu experiencia</a>
    </div>
  </header>
  <?php trial_notice($u); ?>
  <nav class="mt-dialog-nav" aria-label="Espacio de aprendizaje"><a href="#dialog-start">Conversar</a><a href="#adaptive-plan">Mi ruta</a><a href="#my-progress">Mi evolución</a><a href="#resources">Biblioteca</a></nav>
  <section id="dialog-start" class="mt-dialog-hero">
    <div><p class="eyebrow">TU CLASE EMPIEZA CON UNA CONVERSACIÓN</p><h2>Speak. Learn. Grow.</h2><p>Dialogá con tu profesor IA, recibí una devolución y descubrí qué necesitás practicar. Tu próxima conversación es el punto de partida de tu aprendizaje.</p>
    <?php if (tutor_dialog_access($u)): ?><a class="mt-dialog-button" href="/profesor.php">Empezar mi conversación <span aria-hidden="true">→</span></a><?php else: ?><p>El profesor IA todavía no está habilitado para esta cuenta.</p><a class="mt-dialog-button" href="/english-dialogues.php">Practicar con diálogos y audio →</a><?php endif; ?>
    <a class="mt-dialog-secondary" href="/placement.php">Encontrá tu nivel</a></div>
    <div class="mt-dialog-example" aria-label="Ejemplo de conversación"><small>MYTEACHER · EJEMPLO</small><p lang="en">What did you do yesterday?</p><p lang="en">I went to the supermarket.</p><p lang="en">Great! Tell me more about it.</p></div>
  </section>
  <div class="mt-dialog-cycle" aria-label="Método de aprendizaje"><div><b>01</b><strong>Conversá</strong><span>Usá el inglés en contexto.</span></div><div><b>02</b><strong>Descubrí</strong><span>Recibí tu evaluación.</span></div><div><b>03</b><strong>Reforzá</strong><span>Estudiá lo que necesitás.</span></div><div><b>04</b><strong>Volvé a conversar</strong><span>Aplicá lo aprendido.</span></div></div>
  <div id="adaptive-plan">
  <?php
  // Reuse up to 20 recent completed conversations; no extra AI calls.
  $adaptiveFeedback = null;
  $adaptiveClass = null;
  $adaptiveHistory = [];
  if (tutor_dialog_access($u)) {
      require_once ROOT . '/src/tutor_classes.php';
      tutor_classes_schema();
      $adaptiveHistory = q_all("SELECT lesson_key, level, score, feedback, finished_at FROM tutor_classes WHERE user_id=? AND status='completed' AND feedback IS NOT NULL ORDER BY finished_at DESC, id DESC LIMIT 20", [(int)$u['id']]);
      foreach ($adaptiveHistory as $row) {
          $decoded = json_decode($row['feedback'], true);
          if (is_array($decoded)) { $adaptiveClass = $row; $adaptiveFeedback = $decoded; break; }
      }
  }
  ?>
  <?php
  $adaptiveUnits = [];
  $topicMemory = [];
  $memoryClasses = 0;
  if (is_array($adaptiveFeedback)) {
      $norm = static fn(string $s): string => strtr(mb_strtolower($s,'UTF-8'), ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u']);
      $topics = [
          ['present simple','presente simple','third person','tercera persona'],
          ['past simple','pasado simple','irregular verbs','verbos irregulares'],
          ['present continuous','presente continuo','presente progresivo'],
          ['past continuous','pasado continuo'],
          ['present perfect','presente perfecto'],
          ['past perfect','pasado perfecto'],
          ['verb to be','verbo to be'],
          ['comparative','comparativo','comparatives','comparativos','superlative','superlativo'],
          ['preposition','prepositions','preposicion','preposiciones'],
          ['possessive','possessives','posesivo','posesivos'],
          ['conditional','conditionals','condicional','condicionales'],
          ['passive voice','voz pasiva'],
          ['reported speech','estilo indirecto'],
          ['modal verbs','verbos modales'],
          ['countable','contable','uncountable','incontable'],
          ['articles','articulos definidos','articulos indefinidos'],
          ['pronouns','pronombres'],
          ['future','futuro','going to'],
      ];
      $matches = static function(string $text, array $aliases): bool {
          foreach ($aliases as $alias) if (preg_match('/(?<![a-z])'.preg_quote($alias,'/').'(?![a-z])/u',$text)) return true;
          return false;
      };
      // Count each topic at most once per evaluated class, prioritizing recent evidence.
      $labels = ['Presente simple','Pasado simple y verbos irregulares','Presente continuo','Pasado continuo','Presente perfecto','Pasado perfecto','Verbo to be','Comparativos y superlativos','Preposiciones','Posesivos','Condicionales','Voz pasiva','Estilo indirecto','Verbos modales','Sustantivos contables e incontables','Artículos','Pronombres','Futuro'];
      foreach ($adaptiveHistory as $row) {
          $fb = json_decode($row['feedback'], true);
          if (!is_array($fb)) continue;
          $memoryClasses++;
          $parts = [];
          // Next-step suggestions are recommendations, not evidence of mistakes.
          foreach ((array)($fb['mejorar'] ?? []) as $part) if (is_string($part)) $parts[] = $part;
          foreach ((array)($fb['correcciones'] ?? []) as $fix) if (is_array($fix) && is_string($fix['explicacion'] ?? null)) $parts[] = $fix['explicacion'];
          $feedbackText = $norm(implode(' ', $parts));
          foreach ($topics as $i => $aliases) {
              if (!$matches($feedbackText,$aliases)) continue;
              if (!isset($topicMemory[$i])) $topicMemory[$i] = ['label'=>$labels[$i],'count'=>0,'weight'=>0,'last'=>$row['finished_at']];
              $topicMemory[$i]['count']++;
              $topicMemory[$i]['weight'] += max(1, 6 - intdiv($memoryClasses-1,4));
          }
      }
      uasort($topicMemory, static fn($a,$b) => $b['weight'] <=> $a['weight'] ?: $b['count'] <=> $a['count']);
      $activeTopics = array_intersect_key($topics,$topicMemory);
      if ($activeTopics) {
          foreach (q_all('SELECT * FROM units WHERE is_published=1 AND level_code=? ORDER BY position,id', [strtolower($adaptiveClass['level'])]) as $candidate) {
              if (!can_access_unit($u,$candidate)) continue;
              $unitText = $norm(str_replace(['-','_'],' ',$candidate['slug'].' '.$candidate['title'].' '.$candidate['summary']));
              $score = 0;
              $lastFeedback = null;
              foreach ($activeTopics as $i => $aliases) {
                  if (!$matches($unitText,$aliases)) continue;
                  $score += $topicMemory[$i]['weight'];
                  $date = $topicMemory[$i]['last'];
                  if ($date && (!$lastFeedback || $date > $lastFeedback)) $lastFeedback = $date;
              }
              if (!$score || !$lastFeedback) continue;
              // Only recorded correct, unrevealed attempts after the latest relevant feedback count.
              // At least three distinct exercises on a UTC day qualify as a review session.
              $days = q_all("SELECT substr(a.created_at,1,10) AS practice_day, COUNT(DISTINCT a.exercise_id) AS correct_count
                  FROM attempts a JOIN exercises ex ON ex.id=a.exercise_id
                  WHERE a.user_id=? AND ex.unit_id=? AND a.created_at>? AND a.is_correct=1 AND a.revealed=0
                  GROUP BY substr(a.created_at,1,10) HAVING COUNT(DISTINCT a.exercise_id)>=3
                  ORDER BY practice_day", [(int)$u['id'],(int)$candidate['id'],$lastFeedback]);
              $intervals = [0,1,3,7,14,30];
              $due = new DateTimeImmutable(substr($lastFeedback,0,10), new DateTimeZone('UTC'));
              $stage = 0;
              foreach ($days as $day) {
                  if ($stage >= count($intervals)) break;
                  $practice = new DateTimeImmutable($day['practice_day'], new DateTimeZone('UTC'));
                  if ($practice < $due) continue;
                  $stage++;
                  if ($stage < count($intervals)) $due = $practice->modify('+'.($intervals[$stage]-$intervals[$stage-1]).' days');
              }
              // Verification uses first attempts on previously unseen grammar exercises.
              // A minimum of five such exercises is required; never infer oral mastery.
              $verification = q_one("SELECT COUNT(*) AS n, COALESCE(SUM(CASE WHEN a.is_correct=1 AND a.revealed=0 THEN 1 ELSE 0 END),0) AS ok
                  FROM attempts a JOIN exercises ex ON ex.id=a.exercise_id
                  WHERE a.user_id=? AND ex.unit_id=? AND ex.skill='grammar' AND a.created_at>?
                  AND NOT EXISTS (SELECT 1 FROM attempts earlier WHERE earlier.user_id=a.user_id AND earlier.exercise_id=a.exercise_id AND earlier.id<a.id)",
                  [(int)$u['id'],(int)$candidate['id'],$lastFeedback]);
              $n = (int)$verification['n'];
              $ok = (int)$verification['ok'];
              $accuracy = $n ? (int)round(100*$ok/$n) : null;
              $verified = $stage >= count($intervals) && $n >= 5 && $ok * 100 >= $n * 80;
              $state = $verified ? 'Refuerzo escrito verificado' : ($stage >= 3 ? 'En consolidación' : (($stage > 0 || $n > 0) ? 'En aprendizaje' : 'Dificultad detectada'));
              $adaptiveUnits[] = ['unit'=>$candidate,'score'=>$score,'stage'=>$stage,'due'=>$stage<count($intervals)?$due->format('Y-m-d'):null,'state'=>$state,'verification_n'=>$n,'verification_accuracy'=>$accuracy,'verified'=>$verified];
          }
          $todayReview = gmdate('Y-m-d');
          usort($adaptiveUnits, static function($a,$b) use ($todayReview) {
              $dueRank = static fn($x) => $x['due'] === null ? 2 : ($x['due'] <= $todayReview ? 0 : 1);
              return $dueRank($a) <=> $dueRank($b) ?: $b['score'] <=> $a['score'] ?: (int)$a['unit']['position'] <=> (int)$b['unit']['position'];
          });
          $adaptiveUnits = array_slice($adaptiveUnits,0,3);
      }
  }
  ?>
  <?php if (is_array($adaptiveFeedback)): ?>
  <section class="mt-daily" aria-labelledby="adaptive-heading">
    <header><div><p class="eyebrow">TU PROFESOR IA · APRENDIZAJE PERSONALIZADO</p><h2 id="adaptive-heading">Tu próximo desafío</h2><p>Recomendaciones basadas en tus conversaciones evaluadas más recientes.</p></div><span class="mt-daily-time"><?= e($adaptiveClass['level']) ?></span></header>
    <?php if (!empty($adaptiveFeedback['proximo_paso'])): ?><p><strong><?= e((string)$adaptiveFeedback['proximo_paso']) ?></strong></p><?php endif; ?>
    <?php if (!empty($adaptiveFeedback['mejorar']) && is_array($adaptiveFeedback['mejorar'])): ?>
      <h3>Qué necesitás reforzar</h3><ul><?php foreach (array_slice($adaptiveFeedback['mejorar'],0,3) as $tip): if (!is_string($tip)) continue; ?><li><?= e($tip) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <?php if ($topicMemory): ?>
      <h3>Tu memoria de aprendizaje</h3>
      <p>Basada en <?= (int)$memoryClasses ?> conversaciones evaluadas (hasta 20).</p>
      <ul>
        <?php foreach (array_slice($topicMemory,0,5,true) as $topic): ?>
          <li><strong><?= e($topic['label']) ?></strong> · apareció como tema de mejora en <?= (int)$topic['count'] ?> <?= $topic['count'] === 1 ? 'clase' : 'clases' ?></li>
        <?php endforeach; ?>
      </ul>
      <p class="fine">Se priorizan menciones recientes y repetidas. No se mide dominio ni pronunciación con estas menciones.</p>
    <?php endif; ?>
    <?php if ($adaptiveUnits): ?>
      <h3>Tu calendario de refuerzo</h3>
      <p>Los repasos pendientes aparecen primero. Cada sesión requiere al menos tres ejercicios distintos correctos sin revelar la solución.</p>
      <div class="mt-daily-grid">
        <?php foreach ($adaptiveUnits as $recommendation): $adaptiveUnit = $recommendation['unit']; ?>
          <a href="/book.php?code=<?= e($adaptiveUnit['level_code']) ?>&amp;chapter=<?= e($adaptiveUnit['slug']) ?>"><span>Teoría relacionada</span><strong><?= e($adaptiveUnit['title']) ?></strong><small>Leer y repasar</small></a>
          <a href="/unit.php?id=<?= (int)$adaptiveUnit['id'] ?>#t-practice"><span>Práctica relacionada</span><strong><?= e($adaptiveUnit['title']) ?></strong><small><?php if ($recommendation['due'] === null): ?>Ciclo de seis repasos completado<?php elseif ($recommendation['due'] <= gmdate('Y-m-d')): ?>Repaso pendiente · <?= (int)$recommendation['stage'] + 1 ?>/6<?php else: ?>Próximo repaso: <?= e(date('d/m/Y', strtotime($recommendation['due'].' UTC'))) ?> · <?= (int)$recommendation['stage'] + 1 ?>/6<?php endif; ?></small></a>
        <?php endforeach; ?>
      </div>
      <h3>Comprobación de tu aprendizaje</h3>
      <ul>
        <?php foreach ($adaptiveUnits as $recommendation): ?>
          <li><strong><?= e($recommendation['unit']['title']) ?></strong> · <?= e($recommendation['state']) ?>.
          <?php if ($recommendation['verification_n'] > 0): ?>
            <?= (int)$recommendation['verification_accuracy'] ?>% de aciertos en <?= (int)$recommendation['verification_n'] ?> primeros intentos de gramática.
          <?php else: ?>Sin ejercicios nuevos evaluados todavía.<?php endif; ?>
          <?php if (!$recommendation['verified'] && $recommendation['due'] === null): ?> Ciclo completado; falta evidencia suficiente para verificar el refuerzo escrito.<?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
      <p class="fine">La verificación exige completar los seis repasos y acertar al menos el 80% de un mínimo de cinco ejercicios de gramática nunca intentados antes, sin revelar respuestas. Si no hay suficientes ejercicios nuevos, queda sin verificar. No certifica dominio del tema ni fluidez oral.</p>
      <p class="fine">Calendario sugerido de 0, 1, 3, 7, 14 y 30 días, ajustado a las sesiones realizadas. Una nueva mención del tema como dificultad reinicia el ciclo. Completarlo no certifica dominio oral; las fechas se calculan en UTC. Las unidades con menos de tres ejercicios no pueden acreditar un repaso por este criterio.</p>
    <?php endif; ?>
    <div class="mt-daily-grid">
      <a href="/book.php?code=<?= e(strtolower($adaptiveClass['level'])) ?>"><span>01 · Comprender</span><strong>Repasá la teoría</strong><small>Libro de tu nivel</small></a>
      <a href="/review.php"><span>02 · Reforzar</span><strong>Practicá tus errores</strong><small>Ejercicios pendientes</small></a>
      <a href="/profesor.php"><span>03 · Conversar</span><strong>Volvé a practicar</strong><small>Clases y devoluciones del profesor</small></a>
    </div>
    <p class="fine">La recomendación cambia al finalizar otra conversación evaluada. Los ejercicios pendientes corresponden a tus prácticas registradas, no a una corrección automática de la conversación.</p>
  </section>
  <?php endif; ?>
  <?php if (!is_array($adaptiveFeedback)): ?><section class="mt-daily"><h2>Tu ruta empieza acá</h2><p>Después de tu primera conversación evaluada, si tenés acceso al profesor IA, encontrarás aquí tus recomendaciones de refuerzo.</p><a href="<?= tutor_dialog_access($u) ? '/profesor.php' : '/english-dialogues.php' ?>" class="btn">Ir a los diálogos</a></section><?php endif; ?>
  </div>
  <details id="my-progress" class="mt-dialog-details" open><summary>Mi evolución y actividad</summary>
  <ul class="dash-kpis" aria-label="Resumen de tu progreso">
    <li style="--kpi:#1764b0"><span class="dash-kpi-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19h16M6 15l4-4 3 3 5-6"/></svg></span><div><strong><?= $globalPct ?>%</strong><span>Avance total A1–C2</span><i class="dash-kpi-bar"><b style="width:<?= $globalPct ?>%"></b></i></div></li>
    <li style="--kpi:#1f8a5b"><span class="dash-kpi-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg></span><div><strong><?= (int) $solvedTotal ?></strong><span>Ejercicios completados</span></div></li>
    <li style="--kpi:#7a4fc2"><span class="dash-kpi-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="4"/><circle cx="12" cy="12" r=".6"/></svg></span><div><strong><?= $performanceAccuracy===null ? '—' : $performanceAccuracy.'%' ?></strong><span><?= $performanceAccuracy===null ? 'Precisión: todavía sin intentos' : 'Precisión en tus respuestas' ?></span></div></li>
    <li style="--kpi:#d4622a"><span class="dash-kpi-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3c1 4 5 5 5 10a5 5 0 0 1-10 0c0-2 1-3 2-4 0 2 1 3 2 3 0-3-1-5 1-9z"/></svg></span><div><strong data-count="<?= (int) $streak ?>"><?= (int) $streak ?></strong><span><?= (int) $streak === 1 ? 'día de racha' : 'días de racha' ?> · <b data-xp>0</b> XP</span></div></li>
  </ul>
  <details class="mt-route-caveat-details dash-kpi-help"><summary>¿Cómo se calculan estas métricas?</summary><p class="mt-route-caveat">El avance mide ejercicios resueltos; la precisión mide respuestas correctas sobre intentos, sin contar soluciones reveladas. Estas métricas orientan tu estudio, pero no certifican por sí solas el dominio del nivel.</p></details>
</details>
  <div id="resources"><p class="eyebrow">RECURSOS DE APOYO</p><h2>Tu biblioteca de refuerzo</h2><p>Consultá teoría, ejercicios y niveles cuando necesites profundizar lo aprendido en los diálogos.</p>
  <style>
  .mt-daily{margin:24px 0;padding:clamp(20px,3vw,34px);border-radius:26px;background:linear-gradient(135deg,#eef4ff,#f5efff 55%,#ecfaf5);border:1px solid #dce5f4;color:#172b50}
  .mt-daily header{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:20px}.mt-daily h2{font-size:clamp(1.6rem,3vw,2.2rem);letter-spacing:-.04em;margin:.25rem 0}.mt-daily header p{margin:.3rem 0}.mt-daily-time{background:#fff;border-radius:99px;padding:10px 16px;font-weight:700;white-space:nowrap}
  .mt-daily-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px}.mt-daily-grid a{display:flex;flex-direction:column;gap:10px;min-height:130px;padding:18px;border-radius:18px;background:#fff;color:#172b50;text-decoration:none;border:1px solid #dce5f4;box-shadow:0 8px 20px #243b6410;transition:transform .2s,box-shadow .2s}.mt-daily-grid a:nth-child(2n){background:#f9f5ff}.mt-daily-grid a:nth-child(3n){background:#effbf6}.mt-daily-grid a span{font-size:.75rem;font-weight:750;color:#4559a4}.mt-daily-grid a strong{font-size:1.1rem}.mt-daily-grid a small{color:#46566c}.mt-daily-grid a:hover{transform:translateY(-4px);box-shadow:0 12px 25px #243b6422}.mt-daily-grid a:focus-visible{outline:3px solid #4559a4;outline-offset:3px}@media(prefers-reduced-motion:reduce){.mt-daily-grid a{transition:none}.mt-daily-grid a:hover{transform:none}}
  </style>
  <section class="mt-roadmap" aria-labelledby="roadmap-heading">
    <p class="eyebrow">TU MAPA DE APRENDIZAJE</p>
    <h2 id="roadmap-heading">Tu recorrido de A1 a C2</h2>
    <p class="mt-roadmap-subtitle">Un recorrido visual de tu progreso, desde A1 hasta C2.</p>
    <?php
      $currentCode = $routeTarget['level_code'] ?? ($placement['level_code'] ?? 'a1');
      $hasCurrent = false;
      foreach ($levels as $levelRow) {
        if ($levelRow['code'] === $currentCode) { $hasCurrent = true; break; }
      }
      if (!$hasCurrent && $levels) $currentCode = $levels[0]['code'];
    ?>
    <ol class="mt-roadmap-levels">
      <?php foreach ($levels as $lv):
        $rp = $lp[$lv['code']] ?? ['total'=>0,'solved'=>0];
        $pc = pct($rp);
        $state = $rp['solved'] === $rp['total'] && $rp['total']>0 ? 'is-complete' : ($lv['code'] === $currentCode ? 'is-current' : ($pc>0 ? 'is-start' : 'is-pending'));
        $stateLabel = $rp['solved'] === $rp['total'] && $rp['total']>0 ? 'Completado' : ($lv['code'] === $currentCode ? 'En curso' : ($pc>0 ? 'Iniciado' : 'Por explorar'));
      ?>
      <li class="<?= $state ?>" style="--level: <?= e($colors[$lv['code']] ?? '#287bb8') ?>; --progress: <?= $pc ?>%"><a href="/level.php?code=<?= e($lv['code']) ?>" aria-label="Nivel <?= e(strtoupper($lv['code'])) ?>: <?= $pc ?>% de ejercicios resueltos, <?= e($stateLabel) ?>"><span class="mt-roadmap-code"><?= e(strtoupper($lv['code'])) ?></span><small><?= e($stateLabel) ?></small><small><?= $pc ?>% completado</small></a></li>
      <?php endforeach; ?>
    </ol>
    <p><a class="btn" href="/learning-path.php">Ver conceptos aprendidos y certificados →</a></p>
    <div class="mt-roadmap-legend"><span><i class="mt-roadmap-dot current"></i> Nivel actual</span><span><i class="mt-roadmap-dot complete"></i> Ejercicios completados</span><span><i class="mt-roadmap-dot progress"></i> Nivel iniciado</span><span><i class="mt-roadmap-dot"></i> Por explorar</span></div>
  </section>
  <section class="mt-learning-route" aria-labelledby="mt-route-title">
    <div class="mt-learning-route-top">
      <div><p class="eyebrow">TU RUTA PERSONAL DE APRENDIZAJE</p><h2 id="mt-route-title"><?= $routeTarget ? e(strtoupper($routeTarget['level_code']).' · '.$routeTarget['title']) : 'Elegí tu primer capítulo' ?></h2><p>Tu clase actual, en cuatro pasos simples.</p></div>
      <a href="/stats.php" class="mt-route-stats-link">Ver estadísticas completas ↗</a>
    </div>
    <?php if ($routeTarget): ?>
    <div class="mt-route-steps">
      <a href="/book.php?code=<?= e($routeTarget['level_code']) ?>&amp;chapter=<?= e($routeTarget['slug']) ?>"><span class="mt-step-icon" aria-hidden="true">01</span><span class="mt-step-copy"><b>Comprender</b><span>Leer teoría y ejemplos</span></span></a>
      <a href="/unit.php?id=<?= (int)$routeTarget['id'] ?>#t-practice"><span class="mt-step-icon" aria-hidden="true">02</span><span class="mt-step-copy"><b>Practicar</b><span>Resolver ejercicios</span></span></a>
      <a href="/grammar.php?id=<?= (int)$routeTarget['id'] ?>"><span class="mt-step-icon" aria-hidden="true">03</span><span class="mt-step-copy"><b>Comprobar</b><span>Practicar gramática</span></span></a>
      <a href="/review.php"><span class="mt-step-icon" aria-hidden="true">04</span><span class="mt-step-copy"><b>Reforzar</b><span>Revisar los errores</span></span></a>
    </div>
    <div class="mt-route-progress"><div><strong><?= $routeDone ?> de <?= $routeTotal ?></strong> ejercicios resueltos en esta unidad</div><div class="mt-route-track" role="progressbar" aria-label="Avance de la unidad" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $routePct ?>"><span style="width:<?= $routePct ?>%"></span></div><b><?= $routePct ?>%</b></div>
    <?php endif; ?>
  </section>



  <article class="mt-study-dashboard"><img src="/assets/images/study-desk-v2-640.webp" width="640" height="427" alt="Cuaderno y auriculares en una mesa de estudio. Imagen ilustrativa generada con IA." loading="lazy" decoding="async"><div class="mt-study-dashboard-copy"><p class="eyebrow">TU BIBLIOTECA DE ESTUDIO</p><h2>Una idea nueva. Un capítulo más.</h2><p>Teoría, ejemplos y actividades explicadas para estudiar a tu ritmo.</p><a class="mt-text-link" href="/book.php">Abrir mis libros de estudio ↗</a></div></article>
  <?php if (!$full): ?>
    <div class="upsell">
      <div>
        <h2>Estás usando la demo</h2>
        <p>Tenés abierta la primera unidad de cada nivel. Con la suscripción desbloqueás todas las unidades, de A1 a C2.</p>
      </div>
      <a class="btn" href="/account.php">Desbloquear todo por <?= money_ars(plan_price()) ?>/mes</a>
    </div>
  <?php endif; ?>



  <div class="desk-section-heading"><h2 class="section-title">Elegí tu próximo capítulo</h2><a class="text-link" href="/library.php">Ir a la biblioteca ↗</a></div>
  <ol class="level-grid">
    <?php foreach ($levels as $i => $lv):
      $p = $lp[$lv['code']] ?? ['total' => 0, 'solved' => 0];
      $pc = pct($p);
      $rec = $placement && $placement['level_code'] === $lv['code'];
    ?>
      <li class="level-card" style="--lv: <?= e($colors[$lv['code']] ?? '#2747D9') ?>">
        <a href="/level.php?code=<?= e($lv['code']) ?>">
          <span class="lc-top">
            <img src="/assets/images/levels/<?= e($lv['code']) ?>.svg" width="76" height="76" alt="">
            <span class="pring" style="--p: <?= $pc ?>" aria-label="Progreso <?= $pc ?>%"><span><?= $pc ?>%</span></span>
          </span>
          <h3><small><?= e(strtoupper($lv['code'])) ?></small><?= e($lv['name']) ?></h3>
          <p><?= e($lv['description']) ?></p>
          <?php if ($rec): ?><em class="tag">★ Recomendado para vos</em><?php endif; ?>
        </a>
      </li>
    <?php endforeach; ?>
  </ol>
</div>
</section>

<style>
/* MyTeacher dashboard: clear next step, visible progress and responsive study cards. */
body:has(.learning-dashboard) main > :first-child{display:none!important}
.learning-dashboard{max-width:1360px;padding:8px 24px 68px}
.learning-dashboard>.dash-head{margin:16px 0 22px;padding:26px 32px;border:1px solid #d9e6f2;border-radius:24px;background:linear-gradient(115deg,#eef6ff 0%,#fff 72%);box-shadow:0 16px 42px -32px rgba(16,45,82,.32)}
.learning-dashboard>.dash-head h1{font-size:clamp(2rem,4vw,2.85rem);letter-spacing:-.045em;color:#102d52}
.learning-dashboard>.dash-head .muted{font-size:1rem;line-height:1.55}
.learning-dashboard>.mt-dashboard-start{display:grid;grid-template-columns:minmax(0,1.42fr) minmax(285px,.78fr);gap:18px;margin:20px 0 24px}
.learning-dashboard .mt-start-main,.learning-dashboard .mt-start-side{min-height:250px;overflow:hidden;border:1px solid #dce6ef;border-radius:24px;box-shadow:0 16px 38px -30px rgba(16,45,82,.35)}
.learning-dashboard .mt-start-main{display:grid;grid-template-columns:minmax(0,1fr) minmax(210px,.68fr);align-items:center;gap:22px;padding:clamp(22px,3vw,34px);background:linear-gradient(125deg,#102d52 0%,#174f83 100%)!important;color:#fff!important}
.learning-dashboard .mt-start-content{position:relative;z-index:1;display:flex;flex-direction:column;align-items:flex-start;gap:11px}
.learning-dashboard .mt-start-main .eyebrow{margin:0;color:#b9d7f2!important}
.learning-dashboard .mt-start-level{display:inline-flex;align-items:center;gap:7px;padding:6px 10px;border:1px solid rgba(255,255,255,.24);border-radius:999px;color:#d8e7f5;font-size:.7rem;font-weight:800;letter-spacing:.08em}
.learning-dashboard .mt-start-main h2{max-width:24ch;margin:0;color:#fff!important;font-size:clamp(1.55rem,2.5vw,2.15rem);line-height:1.13;letter-spacing:-.025em}
.learning-dashboard .mt-start-main>div>p:not(.eyebrow){max-width:36ch;margin:0;color:#d8e7f5!important;line-height:1.55}
.learning-dashboard .mt-start-main .btn{margin-top:5px;padding:12px 18px;border:1px solid #cf3948!important;border-radius:12px;background:#cf3948!important;color:#fff!important;font-weight:750;box-shadow:0 8px 22px -14px rgba(0,0,0,.7)}
.learning-dashboard .mt-start-main .btn:hover{transform:translateY(-1px);background:#b72e3e!important}
.learning-dashboard .mt-start-visual{position:relative;min-width:0;height:210px;overflow:hidden;border:1px solid rgba(255,255,255,.2);border-radius:20px;background:#d8e6f2}
.learning-dashboard .mt-start-visual:after{position:absolute;inset:45% 0 0;content:"";background:linear-gradient(transparent,rgba(8,26,48,.48))}
.learning-dashboard .mt-start-visual img{width:100%;height:100%;display:block;object-fit:cover}
.learning-dashboard .mt-start-visual>span{position:absolute;z-index:1;right:12px;bottom:12px;padding:7px 10px;border:1px solid rgba(255,255,255,.4);border-radius:999px;background:rgba(10,36,64,.55);color:#fff;font-size:.65rem;font-weight:800;letter-spacing:.1em}
.learning-dashboard .mt-start-side{display:grid;grid-template-columns:96px minmax(0,1fr);align-items:center;gap:18px;padding:22px;background:linear-gradient(145deg,#fff 0%,#f2f7fb 100%)}
.learning-dashboard .mt-start-side-art{width:96px;height:128px;border-radius:16px;background:#dbe8ef url('/assets/images/scene-cafe.jpg') center/cover no-repeat;box-shadow:inset 0 -18px 24px -24px rgba(16,45,82,.45)}
.learning-dashboard .mt-start-side-copy{display:flex;flex-direction:column;align-items:flex-start;gap:12px}
.learning-dashboard .mt-start-side h3{margin:0;font-size:1.25rem;line-height:1.22;color:#102d52}
.learning-dashboard .mt-start-side .mt-badge{color:#174f83;background:#e8f1fa;border-radius:999px;padding:6px 9px;font-size:.64rem;font-weight:800;letter-spacing:.055em}
.learning-dashboard .mt-start-side .mt-text-link{color:#c83342;font-weight:750}
.learning-dashboard .mt-professor-feature{margin:20px 0 24px;padding:18px 22px;border-radius:20px}
.learning-dashboard .mt-professor-feature-copy p:not(.mt-professor-kicker){margin:.35rem 0;line-height:1.45}
.learning-dashboard .mt-professor-feature-note{font-size:.82rem}
.learning-dashboard .mt-roadmap,.learning-dashboard .mt-learning-route{padding:clamp(20px,3vw,30px);border:1px solid #e2eaf2;border-radius:22px;background:#fff;box-shadow:0 14px 36px -30px rgba(16,45,82,.34)}
.learning-dashboard .mt-roadmap{margin:24px 0}
.learning-dashboard .mt-roadmap h2,.learning-dashboard .mt-learning-route h2{color:#102d52;letter-spacing:-.025em}
.learning-dashboard .mt-roadmap-subtitle{margin:.35rem 0 20px;color:#607286;line-height:1.5}
.learning-dashboard .mt-roadmap-levels{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin:0;padding:0;list-style:none}
.learning-dashboard .mt-roadmap-levels li{min-width:0}
.learning-dashboard .mt-roadmap-levels li a{height:100%;min-height:112px;display:flex;flex-direction:column;justify-content:center;gap:7px;padding:14px 10px;border:1px solid #e1eaf2;border-radius:16px;background:#f8fbff;text-align:center;text-decoration:none;transition:transform .18s ease,border-color .18s ease}
.learning-dashboard .mt-roadmap-levels li a:hover{transform:translateY(-2px);border-color:#5a9dcc}
.learning-dashboard .mt-roadmap-levels li.is-current a{border:2px solid #2678b6;background:#edf7ff}
.learning-dashboard .mt-roadmap-code{font-size:1.15rem;font-weight:850;color:#174f83}
.learning-dashboard .mt-roadmap-levels small{color:#53677a;font-size:.73rem;line-height:1.25}
.learning-dashboard .mt-roadmap-legend{display:none}
.learning-dashboard .mt-learning-route{margin:22px 0}
.learning-dashboard .mt-learning-route-top{gap:16px}
.learning-dashboard .mt-learning-route-top h2{margin:.25rem 0}
.learning-dashboard .mt-learning-route-top p:not(.eyebrow){margin:.4rem 0;color:#607286}
.learning-dashboard .mt-route-steps{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:20px 0}
.learning-dashboard .mt-route-steps>a{min-height:88px;display:flex;flex-direction:column;justify-content:center;gap:7px;padding:15px;border:1px solid #e1eaf2;border-radius:16px;background:#f8fbff;text-decoration:none}
.learning-dashboard .mt-route-steps>a:hover{border-color:#7aafd1;background:#f1f8fd}
.learning-dashboard .mt-route-steps b{color:#174f83;font-size:.88rem}
.learning-dashboard .mt-route-steps span{color:#607286;font-size:.82rem}
.learning-dashboard .mt-route-progress{display:grid;grid-template-columns:minmax(0,1fr) 46px;align-items:center;gap:10px}
.learning-dashboard .mt-route-progress>div:first-child{grid-column:1/-1;color:#526579;font-size:.9rem}
.learning-dashboard .mt-route-progress>div:first-child strong{color:#102d52}
.learning-dashboard .mt-route-track{height:9px;overflow:hidden;border-radius:999px;background:#eaf0f6}
.learning-dashboard .mt-route-track span{height:100%;display:block;border-radius:inherit;background:linear-gradient(90deg,#287bb8,#55b5aa)}
.learning-dashboard .mt-route-progress>b{text-align:right;color:#174f83}
.learning-dashboard .mt-route-metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:18px 0 12px}
.learning-dashboard .mt-route-metrics>div{display:flex;flex-direction:column;gap:5px;padding:14px;border:1px solid #e1eaf2;border-radius:15px;background:#f9fbfd}
.learning-dashboard .mt-route-metrics strong{color:#174f83;font-size:1.4rem}
.learning-dashboard .mt-route-metrics span{color:#607286;font-size:.78rem;line-height:1.35}
.learning-dashboard .mt-route-caveat-details{margin-top:12px;color:#617286;font-size:.8rem}
.learning-dashboard .mt-route-caveat-details summary{width:max-content;cursor:pointer;color:#315e80;font-weight:700}
.learning-dashboard .mt-route-caveat{margin:.6rem 0 0;line-height:1.5}
.learning-dashboard .stat-row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:18px 0 26px}
.learning-dashboard .stat-row>.stat{min-width:0;display:flex;align-items:center;gap:14px;border:1px solid #e0e8f0;border-radius:17px;background:#fff;padding:16px 20px;box-shadow:0 10px 26px -24px rgba(16,45,82,.4)}
.learning-dashboard .stat-row>.stat strong{color:#102d52}
.learning-dashboard .stat-row>.stat .stat-ico{font-size:1.3rem}
.learning-dashboard .mt-study-dashboard{overflow:hidden;border:1px solid #dce6ef;border-radius:22px;box-shadow:0 14px 34px -30px rgba(16,45,82,.35)}
.learning-dashboard .mt-study-dashboard>img{width:38%;min-height:220px;object-fit:cover}
.learning-dashboard .mt-study-dashboard-copy{padding:clamp(20px,3vw,32px)}
.learning-dashboard .mt-study-dashboard-copy p:not(.eyebrow){max-width:52ch;line-height:1.55}
.learning-dashboard .level-grid{gap:14px}
.learning-dashboard .level-card{overflow:hidden;border:1px solid #e0e8f0;border-radius:19px;transition:transform .18s ease,box-shadow .18s ease}
.learning-dashboard .level-card:hover{transform:translateY(-3px);box-shadow:0 18px 38px -28px rgba(16,45,82,.42)}
.learning-dashboard .level-card .lc-top{align-items:center}
.learning-dashboard .level-card .lc-top>img{width:64px;height:64px}
.learning-dashboard .level-card p{display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2;overflow:hidden;line-height:1.4}
.learning-dashboard .desk-section-heading{margin-top:32px}
.learning-dashboard .upsell{margin:22px 0;border-radius:20px}
@media(max-width:1000px){
 .learning-dashboard>.mt-dashboard-start{grid-template-columns:1fr}
 .learning-dashboard .mt-start-main{grid-template-columns:minmax(0,1.2fr) minmax(220px,.8fr)}
 .learning-dashboard .mt-roadmap-levels{grid-template-columns:repeat(3,minmax(0,1fr))}
}
@media(max-width:680px){
 .learning-dashboard{padding-right:16px;padding-left:16px}
 .learning-dashboard>.dash-head{padding:21px;border-radius:18px}
 .learning-dashboard .mt-start-main{grid-template-columns:1fr;padding:22px;border-radius:18px}
 .learning-dashboard .mt-start-visual{height:180px}
 .learning-dashboard .mt-start-side{min-height:0;padding:18px;border-radius:18px}
 .learning-dashboard .mt-route-steps{grid-template-columns:repeat(2,minmax(0,1fr))}
 .learning-dashboard .mt-route-metrics{grid-template-columns:1fr}
 .learning-dashboard .mt-route-metrics>div{flex-direction:row;align-items:center;justify-content:space-between}
 .learning-dashboard .mt-roadmap-levels{gap:8px}
 .learning-dashboard .mt-roadmap-levels li a{min-height:90px;padding:10px 6px}
 .learning-dashboard .mt-study-dashboard>img{width:100%;max-height:230px}
 .learning-dashboard .stat-row{gap:8px}
 .learning-dashboard .stat-row>.stat{padding:13px;border-radius:14px}
}
@media(max-width:420px){
 .learning-dashboard .mt-start-side{grid-template-columns:72px minmax(0,1fr);gap:12px}
 .learning-dashboard .mt-start-side-art{width:72px;height:96px}
 .learning-dashboard .mt-start-side h3{font-size:1.08rem}
 .learning-dashboard .mt-route-steps{grid-template-columns:1fr}
}
html[data-theme=dark] .learning-dashboard>.dash-head{background:linear-gradient(120deg,#142c43,#172d42);border-color:#38556f}
html[data-theme=dark] .learning-dashboard>.dash-head h1,html[data-theme=dark] .learning-dashboard .mt-start-side h3,html[data-theme=dark] .learning-dashboard .mt-roadmap h2,html[data-theme=dark] .learning-dashboard .mt-learning-route h2{color:#eef5fc}
html[data-theme=dark] .learning-dashboard .mt-start-side,html[data-theme=dark] .learning-dashboard .stat-row>.stat,html[data-theme=dark] .learning-dashboard .mt-roadmap,html[data-theme=dark] .learning-dashboard .mt-learning-route{background:#172d42;border-color:#38556f}
html[data-theme=dark] .learning-dashboard .mt-start-side p,html[data-theme=dark] .learning-dashboard .stat-row>.stat strong,html[data-theme=dark] .learning-dashboard .mt-roadmap-subtitle,html[data-theme=dark] .learning-dashboard .mt-route-steps span,html[data-theme=dark] .learning-dashboard .mt-route-progress>div:first-child,html[data-theme=dark] .learning-dashboard .mt-route-metrics span{color:#dbe9f7}
html[data-theme=dark] .learning-dashboard .mt-roadmap-levels li a,html[data-theme=dark] .learning-dashboard .mt-route-steps>a,html[data-theme=dark] .learning-dashboard .mt-route-metrics>div{background:#1c354c;border-color:#38556f}

/* Color cues and imagery throughout the learning dashboard. */
.learning-dashboard .mt-start-side-art{display:block!important;width:96px!important;height:128px!important;object-fit:cover!important;border:1px solid rgba(16,45,82,.12);box-shadow:0 10px 24px -16px rgba(16,45,82,.45)}
.learning-dashboard .mt-start-side{background:linear-gradient(140deg,#eff9f7,#f9fbff 74%)}
.learning-dashboard .mt-professor-feature{position:relative;overflow:hidden;border-color:#bed9f2;background:linear-gradient(112deg,#eaf5ff 0%,#f2fbfa 64%,#eff6ff 100%)}
.learning-dashboard .mt-professor-feature:after{position:absolute;right:-70px;top:-100px;width:220px;height:220px;border:1px solid rgba(35,112,173,.12);border-radius:50%;content:"";pointer-events:none}
.learning-dashboard .mt-professor-feature-image{width:138px;height:94px;flex:0 0 138px;margin:0;overflow:hidden;border:3px solid #fff;border-radius:15px;box-shadow:0 9px 22px -14px rgba(16,45,82,.55)}
.learning-dashboard .mt-professor-feature-image img{width:100%;height:100%;display:block;object-fit:cover}
.learning-dashboard .mt-roadmap-levels li a{position:relative;overflow:hidden;border-color:color-mix(in srgb,var(--level) 24%,#e1eaf2);background:linear-gradient(180deg,color-mix(in srgb,var(--level) 9%,#fff),#fff 85%)}
.learning-dashboard .mt-roadmap-levels li a:after{position:absolute;right:12px;bottom:8px;left:12px;height:4px;border-radius:999px;background:linear-gradient(90deg,var(--level) 0 var(--progress),#e7edf5 var(--progress) 100%);content:""}
.learning-dashboard .mt-roadmap-code{color:var(--level)}
.learning-dashboard .mt-roadmap-levels li.is-current a{background:linear-gradient(150deg,#e6f4ff,#fff 90%);border-color:#2678b6}
.learning-dashboard .mt-route-steps>a{display:grid;grid-template-columns:42px minmax(0,1fr);align-items:center;gap:12px;min-height:94px;background:linear-gradient(140deg,#f7fbff,#fff);border-color:#e1eaf2}
.learning-dashboard .mt-step-icon{width:40px;height:40px;display:grid;place-items:center;border-radius:13px;background:#e7f1fc;color:#1764a5;font-size:.8rem;font-weight:850}
.learning-dashboard .mt-route-steps>a:nth-child(2) .mt-step-icon{background:#fff1e9;color:#bf5d28}
.learning-dashboard .mt-route-steps>a:nth-child(3) .mt-step-icon{background:#eef6e9;color:#4b842f}
.learning-dashboard .mt-route-steps>a:nth-child(4) .mt-step-icon{background:#f4edfb;color:#7a54a2}
.learning-dashboard .mt-step-copy{display:flex;flex-direction:column;gap:5px}
.learning-dashboard .mt-step-copy b{font-size:.88rem}
.learning-dashboard .mt-step-copy>span{font-size:.77rem}
.learning-dashboard .mt-route-progress{padding:14px;border-radius:16px;background:linear-gradient(100deg,#f3f8ff,#f1fbf8)}
.learning-dashboard .mt-route-track{height:11px;background:#e5edf6}
.learning-dashboard .mt-route-track span{background:linear-gradient(90deg,#287bb8,#5bb6a5)}
.learning-dashboard .mt-route-metrics>div{position:relative;overflow:hidden;padding:16px;border-color:#e4eaf3;background:linear-gradient(145deg,#f7fbff,#fff)}
.learning-dashboard .mt-route-metrics>div:before{position:absolute;top:0;right:0;left:0;height:3px;background:#3988bd;content:""}
.learning-dashboard .mt-route-metrics>div:nth-child(2):before{background:#52a786}
.learning-dashboard .mt-route-metrics>div:nth-child(3):before{background:#df9a50}
.learning-dashboard .mt-study-dashboard{background:linear-gradient(105deg,#edf7ff,#f7fbff 60%,#f4fbf7)}
.learning-dashboard .mt-study-dashboard>img{min-height:250px;object-fit:cover}
.learning-dashboard .level-card a{border-top:4px solid var(--lv);background:linear-gradient(165deg,color-mix(in srgb,var(--lv) 8%,#fff),#fff 58%)}
.learning-dashboard .level-card .lc-top>img{padding:5px;border:1px solid color-mix(in srgb,var(--lv) 18%,#fff);background:color-mix(in srgb,var(--lv) 9%,#fff);border-radius:19px}
.learning-dashboard .level-card h3{color:#173a5b}
.learning-dashboard .level-card .pring{box-shadow:0 0 0 5px color-mix(in srgb,var(--lv) 9%,#fff)}
.learning-dashboard .level-card a:focus-visible,.learning-dashboard .mt-roadmap-levels a:focus-visible,.learning-dashboard .mt-route-steps>a:focus-visible{outline:3px solid #1b76b6;outline-offset:3px}
html[data-theme=dark] .learning-dashboard .mt-start-side{background:linear-gradient(140deg,#1a3a42,#172d42)}
html[data-theme=dark] .learning-dashboard .mt-professor-feature{background:linear-gradient(112deg,#142e47,#173940);border-color:#395c78}
html[data-theme=dark] .learning-dashboard .mt-route-progress{background:linear-gradient(100deg,#1c354c,#1a3b3d)}
html[data-theme=dark] .learning-dashboard .mt-route-metrics>div{background:linear-gradient(145deg,#1c354c,#172d42);border-color:#38556f}
html[data-theme=dark] .learning-dashboard .mt-route-steps>a{background:linear-gradient(140deg,#1c354c,#172d42)}
html[data-theme=dark] .learning-dashboard .mt-study-dashboard{background:linear-gradient(105deg,#172e43,#19383a)}
html[data-theme=dark] .learning-dashboard .level-card a{background:linear-gradient(165deg,color-mix(in srgb,var(--lv) 18%,#172d42),#172d42 65%)}
html[data-theme=dark] .learning-dashboard .level-card h3{color:#edf5fb}
@media(max-width:900px){.learning-dashboard .mt-professor-feature-image{display:none}}
@media(max-width:680px){.learning-dashboard .mt-start-side-art{width:72px!important;height:96px!important}.learning-dashboard .mt-route-progress{padding:11px}.learning-dashboard .mt-roadmap-levels li a:after{right:7px;left:7px}}
</style>

<style>
.mt-dialog-nav{display:flex;gap:8px;flex-wrap:wrap;margin:16px 0}.mt-dialog-nav a{padding:10px 15px;border:1px solid #cbd9e7;border-radius:10px;text-decoration:none;color:inherit;font-weight:650}.mt-dialog-hero{display:grid;grid-template-columns:1.3fr 1fr;gap:32px;align-items:center;background:#102b43;color:#fff;border-radius:24px;padding:clamp(24px,5vw,52px);margin:18px 0}.mt-dialog-hero h2{font-size:clamp(2rem,5vw,3.8rem);letter-spacing:-.05em;line-height:1.05;color:#fff;margin:12px 0}.mt-dialog-hero p{color:#e3edf5;max-width:55ch;line-height:1.6}.mt-dialog-hero .eyebrow{color:#a9d9d0!important}.mt-dialog-button{display:inline-block;padding:13px 20px;border-radius:12px;background:#fff;color:#102b43!important;font-weight:750;text-decoration:none;margin:12px 8px 0 0}.mt-dialog-secondary{display:inline-block;color:#fff!important;margin:12px 0}.mt-dialog-example{padding:24px;background:#183c57;border-radius:18px;display:grid;gap:12px}.mt-dialog-example small{color:#b2d9e8;font-size:.72rem;letter-spacing:.08em}.mt-dialog-example p{margin:0;padding:12px 15px;border-radius:14px;background:#31546c;color:#fff}.mt-dialog-example p:nth-of-type(2){background:#d9f0e9;color:#183b36;justify-self:end}.mt-dialog-cycle{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:24px 0}.mt-dialog-cycle>div{display:grid;gap:8px;padding:18px;border:1px solid #cbd9e7;border-radius:14px}.mt-dialog-cycle b{font-size:.8rem;color:inherit;opacity:.7}.mt-dialog-cycle span{font-size:.88rem;opacity:.8}.mt-dialog-details{padding:20px;border:1px solid #cbd9e7;border-radius:16px;margin:24px 0}.mt-dialog-details summary{cursor:pointer;font-weight:750}.mt-dialog-details .dash-kpis{margin:18px 0}#resources{margin-top:32px}#adaptive-plan,#my-progress,#resources,#dialog-start{scroll-margin-top:100px}@media(max-width:720px){.mt-dialog-hero{grid-template-columns:1fr;gap:20px}.mt-dialog-cycle{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
