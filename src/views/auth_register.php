<section class="auth mt-auth-layout" aria-label="Registro en MyTeacher">
  <aside class="mt-auth-brand" aria-label="MyTeacher English Studio"><div class="mt-auth-brand-inner"><p class="mt-auth-kicker"><span class="mt-signal"></span> ENGLISH STUDIO / MYTEACHER</p><h2>Tu inglés empieza<br><span>con una conversación.</span></h2><p>Un profesor particular con inteligencia artificial, orientado a tu nivel y a tus necesidades.</p><div class="mt-auth-wave" aria-hidden="true"><i style="height:12px"></i><i style="height:26px"></i><i style="height:42px"></i><i style="height:18px"></i><i style="height:34px"></i><i style="height:52px"></i><i style="height:28px"></i><i style="height:14px"></i><i style="height:38px"></i><i style="height:48px"></i><i style="height:24px"></i><i style="height:12px"></i><i style="height:30px"></i><i style="height:16px"></i></div><div class="mt-auth-quote"><span>Listen. Speak. Learn.</span><small>Conversaciones · Correcciones · Progreso</small></div><a class="mt-auth-back" href="/">← Volver al inicio</a></div></aside>
  <div class="mt-auth-form-area"><div class="auth-card">
    <p class="eyebrow">TU ACADEMIA PERSONAL</p>
    <h1>Creá tu cuenta</h1>
    <p class="muted">Registrate para consultar la disponibilidad de las clases particulares de inglés con IA. Crear una cuenta no incluye minutos de conversación ni una prueba gratuita.</p>
    <p class="fine">$15.000 ARS por 60 minutos de diálogo, sin suscripción mensual. Las recargas todavía no están disponibles.</p>
    <?php require __DIR__ . '/_social.php'; ?>
    <?php if ($errors): ?>
      <div class="flash flash-error" role="alert"><?= implode('<br>', array_map('e', $errors)) ?></div>
    <?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>Nombre<input name="name" value="<?= e($old['name']) ?>" autocomplete="name" required></label>
      <label>Email<input type="email" name="email" value="<?= e($old['email']) ?>" autocomplete="email" required></label>
      <label>Contraseña<input type="password" name="password" minlength="8" autocomplete="new-password" required>
        <small>Mínimo 8 caracteres.</small></label>
      <label class="check"><input type="checkbox" name="terms" value="1" required><span>Acepto los <a href="/terms.php" target="_blank" rel="noopener">términos</a> y la <a href="/privacy.php" target="_blank" rel="noopener">política de privacidad</a>.</span></label>
      <button class="btn btn-block">Crear cuenta</button>
    </form>
    <p class="muted center">¿Ya tenés cuenta? <a href="/login.php">Ingresá</a></p>
  </div></div>
</section>
