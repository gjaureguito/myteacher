<?php $full = has_full_access($u); ?>
<section class="wrap page mt-account-page">
  <h1>Mi cuenta</h1>
  <p>Clases particulares con IA: <strong><?= tutor_dialog_access($u) ? "Acceso habilitado" : "Acceso pendiente de habilitación" ?></strong>.</p><p><a href="/profesor.php">Ir a mi profesor →</a></p>
  <p><a class="btn btn-ghost" href="/opinion.php">Compartir mi experiencia</a></p>
  <?php $agreements=q_all('SELECT id,accepted_at FROM purchase_agreements WHERE user_id=? ORDER BY id DESC LIMIT 10',[$u['id']]); if($agreements): ?>
  <details class="panel"><summary>Contratos aceptados y datos de facturación</summary><?php foreach($agreements as $agreement): ?><p><a href="/agreement.php?id=<?= (int)$agreement['id'] ?>">Contratación del <?= e($agreement['accepted_at']) ?> UTC</a></p><?php endforeach; ?></details><?php endif; ?>

  <div class="grid-2">
    <div class="panel">
      <h2>Minutos de conversación</h2><?php if(tutor_owner_access($u)): ?><p>Tu cuenta de administrador no requiere saldo ni recargas.</p><p><a class="btn" href="/profesor.php">Entrar a Emma</a></p><?php else: ?><p class="price">$15.000 ARS <small>por 60 minutos</small></p><p>Saldo recargable, sin suscripción mensual para las clases con IA.</p><p>Saldo disponible: <strong><?= (int)floor(dialogue_balance((int)$u["id"])/60) ?> min <?= dialogue_balance((int)$u["id"])%60 ?> s</strong></p><p class="note">Consultá el estado de las recargas y solicitá acceso desde tu academia.</p><p><a class="btn" href="/profesor.php">Ver recargas de conversación</a></p><?php endif; ?><hr><h3>Suscripción anterior</h3>
      <p class="status-line"><span class="pill <?= $full ? 'pill-ok' : 'pill-demo' ?>"><?= e(sub_label($u)) ?></span></p>

      <?php if (is_admin($u)): ?>
        <p class="muted">Como administrador tenés acceso completo sin suscripción.</p>
      <?php elseif ($u['sub_status'] === 'active' && $full): ?>
        <p>Tu suscripción se renueva mensualmente por Mercado Pago. El importe vigente es el de tu autorización de pago.</p>
        <form method="post" onsubmit="return confirm('¿Cancelar la suscripción? Mantenés el acceso hasta el fin del período pago.')">
          <?= csrf_field() ?><input type="hidden" name="action" value="cancel">
          <button class="btn btn-ghost">Cancelar suscripción</button>
        </form>
      <?php else: ?>
        <?php if ($u['sub_status'] === 'pending'): ?>
          <p class="note">Iniciaste el pago y estamos esperando la confirmación de Mercado Pago.</p>
          <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="refresh">
            <button class="btn btn-ghost btn-sm">Ya pagué, actualizar estado</button></form>
        <?php endif; ?>
        <div class="price-box"><p>La contratación de clases particulares con IA todavía requiere habilitación. No realices pagos de la modalidad anterior para acceder al profesor.</p><a class="btn" href="https://wa.me/5492646263385" target="_blank" rel="noopener noreferrer">Consultar disponibilidad</a></div>
      <?php endif; ?>
    </div>

    <div class="panel">
      <h2>Tus datos</h2>
      <form method="post" class="form">
        <?= csrf_field() ?><input type="hidden" name="action" value="profile">
        <label>Nombre<input name="name" value="<?= e($u['name']) ?>" required></label>
        <label>Email<input value="<?= e($u['email']) ?>" disabled></label>
        <button class="btn btn-ghost">Guardar</button>
      </form>
      <h3>Contraseña</h3>
      <form method="post" class="form">
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <?php if ($u['password_hash']): ?>
          <label>Contraseña actual<input type="password" name="current_password" autocomplete="current-password" required></label>
        <?php else: ?>
          <p class="muted">Ingresás con Google o Microsoft. Si querés, podés crear una contraseña para entrar también con email.</p>
        <?php endif; ?>
        <label>Nueva contraseña<input type="password" name="new_password" minlength="8" autocomplete="new-password" required></label>
        <button class="btn btn-ghost">Cambiar contraseña</button>
      </form>
    </div>
  </div>
</section>
