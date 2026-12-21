</main>
<footer class="footer">
  <div class="wrap footer-in">
    <div>
      <span>© <?= date('Y') ?> <?= e(app_name()) ?> · Inglés para la vida real</span>
      <p><a href="https://www.facebook.com/profile.php?id=61595955180180" target="_blank" rel="noopener noreferrer" aria-label="Seguinos en Facebook (se abre en otra pestaña)">Seguinos en Facebook ↗</a></p>
    </div>
    <nav aria-label="Legales">
      <?php if ($waContactUrl): ?><a class="mt-footer-whatsapp" href="<?= e($waContactUrl) ?>" target="_blank" rel="noopener noreferrer">WhatsApp EE. UU. · <?= e($waContactDisplay) ?> ↗</a><?php endif; ?>
      <a href="/terms.php">Términos</a>
      <a href="/privacy.php">Privacidad</a>
      <?php if ($c = env('CONTACT_EMAIL')): ?><a href="mailto:<?= e($c) ?>">Contacto</a><?php endif; ?>
    </nav>
  </div>
<p><a href="/consumer-request.php">Botón de arrepentimiento</a> · <a href="/consumer-request.php">Botón de baja de servicio</a></p></footer>
<?php if (current_user()): $bp = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH); $cur = fn($p) => in_array($bp, (array) $p, true) ? ' aria-current="page"' : ''; ?>
<nav class="mtn-tabbar" aria-label="Accesos rápidos">
  <a href="/profesor.php"<?= $cur('/profesor.php') ?>><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10v2a7 7 0 0 0 14 0v-2M12 19v3M8 22h8"/></svg><span>Mis clases</span></a>
  <a href="/profesor.php#historial"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h5"/></svg><span>Historial</span></a>
  <a href="/account.php"<?= $cur('/account.php') ?>><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Cuenta</span></a>
</nav>
<?php endif; ?>
<script src="/assets/sidebar.js?v=4" defer></script>
<script src="/assets/nav.js?v=1" defer></script>
<script src="/assets/voice.js?v=5" defer></script>
<script src="/assets/app.js?v=14" defer></script>
<script src="/assets/learning.js?v=1" defer></script>
<script src="/assets/pro.js?v=22" defer></script>
<script src="/assets/scenes.js?v=1" defer></script>
<script src="/assets/modern.js?v=1" defer></script>
<script src="/assets/visual.js?v=1" defer></script>
<script src="/assets/study-lab.js?v=1" defer></script>
<?php if (current_user()): ?><script src="/assets/selection-glossary.js?v=2" defer></script><?php endif; ?>
</body>
</html>

