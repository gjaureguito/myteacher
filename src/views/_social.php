<?php $hasGoogle = oauth_enabled('google'); $hasMs = oauth_enabled('microsoft'); $hasFacebook = oauth_enabled('facebook'); ?>
<?php if ($hasGoogle || $hasMs || $hasFacebook): ?>
<div class="social">
  <?php if ($hasGoogle): ?>
  <a class="btn btn-social" href="/auth/start.php?provider=google">
    <svg viewBox="0 0 48 48" width="20" height="20" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.6 5.4 2.7 13.3l7.9 6.1C12.5 13.6 17.8 9.5 24 9.5z"/><path fill="#4285F4" d="M46.1 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.4c-.5 2.9-2.2 5.3-4.6 6.9l7.4 5.7c4.3-4 6.9-9.9 6.9-17.1z"/><path fill="#FBBC05" d="M10.6 28.6c-.5-1.4-.8-3-.8-4.6s.3-3.2.8-4.6l-7.9-6.1C1 16.6 0 20.2 0 24s1 7.4 2.7 10.7l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.4-5.7c-2.1 1.4-4.8 2.3-8.5 2.3-6.2 0-11.5-4.1-13.4-9.8l-7.9 6.1C6.6 42.6 14.6 48 24 48z"/></svg>
    Continuar con Google
  </a>
  <?php endif; ?>
  <?php if ($hasFacebook): ?>
  <a class="btn btn-social" href="/auth/start.php?provider=facebook">
    <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="#1877F2" d="M24 12a12 12 0 1 0-13.88 11.85v-8.38H7.08V12h3.04V9.35c0-3 1.79-4.67 4.53-4.67 1.31 0 2.68.23 2.68.23v2.95h-1.51c-1.49 0-1.95.93-1.95 1.88V12h3.32l-.53 3.47h-2.79v8.38A12 12 0 0 0 24 12z"/></svg>
    Continuar con Facebook
  </a>
  <?php endif; ?>
  <?php /* Hotmail/Outlook aparece solo si se cargan MS_CLIENT_ID y MS_CLIENT_SECRET */ if ($hasMs): ?>
  <a class="btn btn-social" href="/auth/start.php?provider=microsoft">
    <svg viewBox="0 0 23 23" width="20" height="20" aria-hidden="true"><path fill="#F25022" d="M1 1h10v10H1z"/><path fill="#7FBA00" d="M12 1h10v10H12z"/><path fill="#00A4EF" d="M1 12h10v10H1z"/><path fill="#FFB900" d="M12 12h10v10H12z"/></svg>
    Continuar con Hotmail / Outlook
  </a>
  <?php endif; ?>
</div>
<p class="divider"><span>o con tu email</span></p>
<?php endif; ?>
