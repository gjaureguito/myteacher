<link rel="stylesheet" href="/assets/admin-whatsapp.css?v=1">
<section class="wrap page wa-admin">
  <header class="wa-page-head">
    <div><p class="wa-eyebrow">ADMINISTRACIÓN · ATENCIÓN</p><h1>Conversaciones de WhatsApp</h1><p class="wa-subtitle">Revisá las consultas y las respuestas de MyTeacher.</p></div>
  </header>
  <?php require __DIR__ . '/admin_nav.php'; ?>

  <div class="wa-metrics" aria-label="Resumen de actividad">
    <?php foreach ($metrics as $label => $value): ?>
      <div class="wa-metric"><span><?= e($label) ?></span><strong><?= number_format((int) $value, 0, ',', '.') ?></strong></div>
    <?php endforeach; ?>
  </div>
  <p class="wa-caption">Los mensajes se cuentan según las fechas elegidas. Las conversaciones respetan los filtros. El total de bloqueadas es general.</p>

  <div class="wa-workspace<?= $explicitSelection && $selectedThread ? ' wa-show-chat' : '' ?>">
    <aside class="wa-sidebar" aria-labelledby="wa-list-title">
      <div class="wa-sidebar-head">
        <h2 id="wa-list-title">Chats</h2>
        <form method="get" class="wa-filter-form">
          <label for="wa-search" class="wa-label">Buscar teléfono o mensaje</label>
          <div class="wa-search-row"><input id="wa-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Teléfono o palabra clave"><button class="btn" type="submit">Buscar</button></div>
          <details class="wa-filter-details"<?= ($from !== '' || $to !== '' || $filter !== '') ? ' open' : '' ?>>
            <summary>Filtros</summary>
            <label>Estado
              <select name="status">
                <option value="">Todos</option>
                <option value="open"<?= $filter === 'open' ? ' selected' : '' ?>>Sin bloqueo</option>
                <option value="blocked"<?= $filter === 'blocked' ? ' selected' : '' ?>>Bloqueados</option>
              </select>
            </label>
            <div class="wa-date-row">
              <label>Desde <input type="date" name="from" value="<?= e($from) ?>"></label>
              <label>Hasta <input type="date" name="to" value="<?= e($to) ?>"></label>
            </div>
            <div class="wa-filter-actions"><button class="btn" type="submit">Aplicar filtros</button><a href="/admin/whatsapp.php">Limpiar</a></div>
          </details>
        </form>
      </div>
      <div class="wa-list" aria-label="Lista de conversaciones">
        <?php if (!$threads): ?>
          <p class="wa-empty">No hay conversaciones para estos filtros.</p>
        <?php else: foreach ($threads as $thread): ?>
          <?php
            $params = ['thread' => (int) $thread['id'], 'q' => $search, 'from' => $from, 'to' => $to, 'status' => $filter];
            $params = array_filter($params, static fn($v) => $v !== '');
            $url = '/admin/whatsapp.php?' . http_build_query($params);
            $active = $selectedThread && (int) $selectedThread['id'] === (int) $thread['id'];
          ?>
          <a class="wa-thread<?= $active ? ' is-active' : '' ?>" href="<?= e($url) ?>"<?= $active ? ' aria-current="true"' : '' ?>>
            <span class="wa-avatar" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg>
            </span>
            <span class="wa-thread-content">
              <span class="wa-thread-top"><strong>+<?= e($thread['wa_id']) ?></strong><time><?= e(wa_admin_display_time($thread['last_message_at'], 'd/m H:i')) ?></time></span>
              <span class="wa-preview"><?= e(mb_strimwidth((string) $thread['last_body'], 0, 110, '…', 'UTF-8')) ?></span>
              <span class="wa-thread-meta"><?= (int) $thread['inbound_count'] ?> mensajes del contacto<?php if (!empty($thread['spam_blocked'])): ?> <span class="wa-badge">Bloqueado</span><?php endif; ?></span>
            </span>
          </a>
        <?php endforeach; endif; ?>
      </div>
      <p class="wa-list-foot">Hasta 100 chats · Hora de Argentina</p>
    </aside>

    <section class="wa-chat" aria-labelledby="wa-chat-title">
      <?php if ($selectedThread): ?>
        <?php $backParams = array_filter(['q' => $search, 'from' => $from, 'to' => $to, 'status' => $filter], static fn($v) => $v !== ''); ?>
        <a class="wa-back" href="<?= e('/admin/whatsapp.php' . ($backParams ? '?' . http_build_query($backParams) : '')) ?>">← Volver a chats</a>
        <header class="wa-chat-head">
          <span class="wa-avatar" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg></span>
          <div class="wa-chat-identity"><h2 id="wa-chat-title">+<?= e($selectedThread['wa_id']) ?></h2><p>Última actividad · <?= e(wa_admin_display_time($selectedThread['last_message_at'])) ?></p></div>
          <details class="wa-chat-menu">
            <summary>Opciones</summary>
            <div class="wa-menu-content">
              <p>Inicio del chat · <?= e(wa_admin_display_time($selectedThread['created_at'])) ?></p>
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="thread_id" value="<?= (int) $selectedThread['id'] ?>">
                <?php if (!empty($selectedThread['spam_blocked'])): ?>
                  <button class="btn btn-ghost" name="action" value="unblock_spam" type="submit">Reactivar respuestas</button>
                <?php else: ?>
                  <button class="btn btn-ghost" name="action" value="block_spam" type="submit">Bloquear respuestas</button>
                <?php endif; ?>
              </form>
              <form method="post" onsubmit="return confirm('¿Eliminar permanentemente esta conversación y todos sus mensajes?');">
                <?= csrf_field() ?>
                <input type="hidden" name="thread_id" value="<?= (int) $selectedThread['id'] ?>">
                <button class="wa-danger" name="action" value="delete" type="submit">Eliminar conversación</button>
              </form>
            </div>
          </details>
        </header>
        <?php if (!empty($selectedThread['spam_blocked'])): ?>
          <p class="wa-warning" role="status">Respuestas automáticas bloqueadas · <?= e($selectedThread['spam_reason'] ?: 'spam') ?>. Los mensajes entrantes siguen guardándose.</p>
        <?php endif; ?>
        <div class="wa-transcript" id="wa-transcript" aria-label="Mensajes de la conversación" tabindex="0">
          <?php $lastDay = ''; foreach ($conversationMessages as $message): ?>
            <?php $day = wa_admin_display_time($message['created_at'], 'd/m/Y'); ?>
            <?php if ($day !== $lastDay): $lastDay = $day; ?>
              <div class="wa-day"><span><?= e($day) ?></span></div>
            <?php endif; ?>
            <article class="wa-bubble <?= $message['direction'] === 'in' ? 'wa-in' : 'wa-out' ?>">
              <span class="wa-sender"><?= $message['direction'] === 'in' ? 'Contacto' : 'MyTeacher' ?></span>
              <p><?= e($message['body']) ?></p>
              <time><?= e(wa_admin_display_time($message['created_at'], 'H:i')) ?></time>
            </article>
          <?php endforeach; ?>
          <?php if (!$conversationMessages): ?><p class="wa-empty">Este chat no tiene mensajes guardados.</p><?php endif; ?>
        </div>
        <div class="wa-chat-foot">Solo lectura · Conversación guardada en MyTeacher</div>
      <?php else: ?>
        <div class="wa-chat-placeholder"><h2 id="wa-chat-title">Detalle del chat</h2><p>Seleccioná una conversación para ver sus mensajes.</p></div>
      <?php endif; ?>
    </section>
  </div>
  <details class="wa-privacy"><summary>Información de privacidad</summary><p>Los mensajes y teléfonos se guardan en MyTeacher. Solo los administradores pueden verlos. Eliminá las conversaciones cuando ya no necesites conservarlas.</p></details>
</section>
<script>
(() => {
  const transcript = document.getElementById('wa-transcript');
  if (transcript) transcript.scrollTop = transcript.scrollHeight;
})();
</script>
