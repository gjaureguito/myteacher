<section class="auth mt-auth-layout" aria-label="Ingreso a MyTeacher">
  <aside class="mt-auth-brand" aria-label="MyTeacher English Studio"><div class="mt-auth-brand-inner"><p class="mt-auth-kicker"><span class="mt-signal"></span> ENGLISH STUDIO / MYTEACHER</p><h2>El inglés se aprende<br><span>hablándolo.</span></h2><p>Volvé a tu academia y continuá aprendiendo con tu profesor particular de inglés con IA.</p><div class="mt-auth-wave" aria-hidden="true"><i style="height:12px"></i><i style="height:26px"></i><i style="height:42px"></i><i style="height:18px"></i><i style="height:34px"></i><i style="height:52px"></i><i style="height:28px"></i><i style="height:14px"></i><i style="height:38px"></i><i style="height:48px"></i><i style="height:24px"></i><i style="height:12px"></i><i style="height:30px"></i><i style="height:16px"></i></div><div class="mt-auth-quote"><span>Listen. Speak. Learn.</span><small>Conversaciones · Correcciones · Progreso</small></div><a class="mt-auth-back" href="/">← Volver al inicio</a></div></aside>
  <div class="mt-auth-form-area"><div class="auth-card">
    <p class="eyebrow">TU ACADEMIA PERSONAL</p>
    <h1>Ingresá a tu cuenta</h1>
    <p class="muted">Continuá tus conversaciones y tu aprendizaje con Emma.</p>
    <?php require __DIR__ . '/_social.php'; ?>
    <?php if ($errors): ?>
      <div class="flash flash-error" role="alert"><?= implode('<br>', array_map('e', $errors)) ?></div>
    <?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>Email<input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required></label>
      <label>Contraseña<input type="password" name="password" autocomplete="current-password" required></label>
      <button class="btn btn-block">Ingresar</button>
    </form>
    <p class="muted center"><a href="/forgot.php<?= $email ? '?email=' . e(rawurlencode($email)) : '' ?>">¿Olvidaste tu contraseña?</a></p>
    <p class="muted center">¿No tenés cuenta? <a href="/register.php">Creá tu cuenta</a></p>
  </div></div>
</section>
