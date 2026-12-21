<?php
$u = current_user();
$flashes = take_flashes();
$title = ($pageTitle ? $pageTitle . ' — ' : '') . app_name();
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
// Contacto público de WhatsApp en EE. UU. (formato internacional sin signos).
$waContactNumber = preg_replace('/\D+/', '', (string) env('WHATSAPP_CONTACT_US', '13312830468'));
$waContactUrl = preg_match('/^1\d{10}$/', $waContactNumber)
    ? 'https://wa.me/' . $waContactNumber . '?text=' . rawurlencode('Hola, quiero consultar sobre las clases de inglés de MyTeacher.')
    : '';
$waContactDisplay = $waContactUrl ? '+1 ' . substr($waContactNumber, 1, 3) . '-' . substr($waContactNumber, 4, 3) . '-' . substr($waContactNumber, 7) : '';
$publicPage = in_array($path, ['/', '/index.php', '/terms.php', '/privacy.php', '/program.php', '/library.php', '/reading.php', '/situations.php', '/clases-ia.php'], true);
if (http_response_code() >= 400) $publicPage = false;
$canonical = app_url($path === '/index.php' ? '/' : $path);
if ($path === '/reading.php') $canonical .= '?slug=' . rawurlencode((string) ($_GET['slug'] ?? ''));
$description = match ($path) {
    '/clases-ia.php' => 'Aprendé inglés clase por clase con Martín, profesor virtual de MyTeacher. Gramática, ejemplos y conversación guiada por voz.',
    '/library.php' => 'Lecturas originales en inglés, con audio, comprensión, explicaciones y escritura guiada. Explorá muestras A1–C2 sin registrarte.',
    '/program.php' => 'Explorá el programa de InglésPro: objetivos de uso, unidades publicadas y talleres de lectura y escritura de A1 a C2.',
    '/reading.php' => $lab['goal'] ?? 'Leé, escuchá, comprendé y escribí en inglés con un taller de práctica autónoma.',
    default => 'Clases particulares de inglés con inteligencia artificial. Conversaciones guiadas, correcciones y seguimiento personal en MyTeacher.',
};
$socialImage = $path === '/clases-ia.php' ? '/assets/images/myteacher-profesor-preview-v5.png' : '/assets/images/og-myteacher-1200x630.png';
?><!doctype html>
<html lang="es-AR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($description) ?>">
<?php if ($publicPage): ?>
<link rel="sitemap" type="application/xml" href="/sitemap.php">
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:image" content="<?= e(app_url($socialImage)) ?>">
<meta property="og:image:secure_url" content="<?= e(app_url($socialImage)) ?>">
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="<?= $path === '/clases-ia.php' ? '1254' : '1200' ?>">
<meta property="og:image:height" content="<?= $path === '/clases-ia.php' ? '1254' : '630' ?>">
<meta property="og:image:alt" content="<?= e($path === '/clases-ia.php' ? 'MyTeacher: Martín, profesor virtual de inglés' : 'MyTeacher, escuela digital de inglés') ?>">
<meta property="og:site_name" content="MyTeacher">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:image" content="<?= e(app_url($socialImage)) ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:locale" content="es_AR">
<?php else: ?>
<meta name="robots" content="noindex, nofollow">
<?php endif; ?>
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;650;700;750;800&family=Atkinson+Hyperlegible:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/app.css?v=1">
<link rel="stylesheet" href="/assets/redesign.css?v=6">
<link rel="stylesheet" href="/assets/pro.css?v=14">
<link rel="stylesheet" href="/assets/scenes.css?v=3">
<link rel="stylesheet" href="/assets/modern.css?v=1">
<link rel="stylesheet" href="/assets/visual.css?v=1">
<link rel="stylesheet" href="/assets/study-lab.css?v=1">
<link rel="stylesheet" href="/assets/academy.css?v=7">
<link rel="stylesheet" href="/assets/premium-foundation.css?v=1">
<?php if ($path === '/' || $path === '/index.php'): ?><link rel="stylesheet" href="/assets/home.css?v=4"><?php endif; ?>
<meta name="theme-color" content="#edf7ff">
<script>(function(){try{if(localStorage.getItem('mt_motion')==='off')document.documentElement.dataset.motion='off';var t=localStorage.getItem('ip_theme');if(!t)t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.dataset.theme=t;}catch(e){}})();</script>
<link rel="icon" type="image/png" href="/assets/images/myteacher-icon-v3.png">
<style>.mt-selection-menu{position:fixed;z-index:9999;display:grid;gap:4px;min-width:235px;padding:7px;background:var(--surface,#fff);color:inherit;border:1px solid #a9baca;border-radius:12px;box-shadow:0 12px 32px #0003}.mt-selection-menu[hidden]{display:none}.mt-selection-menu button{background:transparent;color:inherit;text-align:left;border:0;border-radius:7px;padding:9px;cursor:pointer}.mt-selection-menu button:hover{background:rgba(80,130,190,.15)}.dictionary-result{margin-top:18px;padding:17px;border:1px solid #bdcede;border-radius:14px}.dictionary-definition{white-space:pre-wrap;line-height:1.7}.dictionary-result label{display:block;margin-top:12px;font-weight:600}.dictionary-result input,.dictionary-result textarea,.dictionary-result select{display:block;width:100%;box-sizing:border-box;background:var(--surface,#fff);color:inherit;border:1px solid #9db6ca;border-radius:9px;padding:10px}</style><link rel="stylesheet" href="/assets/sidebar.css?v=7">
<link rel="stylesheet" href="/assets/nav.css?v=5">
<?php if ($u): ?><link rel="stylesheet" href="/assets/profesor-entry.css?v=2"><?php endif; ?>
<link rel="stylesheet" href="/assets/app-shell.css?v=1">
<link rel="stylesheet" href="/assets/myteacher-live.css?v=5">
</head>
<body class="site-modern mt-live<?= $u ? ' has-bottom-nav mt-student-page' : '' ?><?= in_array($path, ['/login.php', '/register.php', '/forgot.php', '/reset.php'], true) ? ' mt-auth-page' : '' ?>">
<a class="skip" href="#main">Saltar al contenido</a>
<?php
$initials = '';
if ($u) {
    foreach (preg_split('/\s+/', trim((string) $u['name'])) ?: [] as $part) {
        if ($part !== '' && mb_strlen($initials) < 2) $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    if ($initials === '') $initials = mb_strtoupper(mb_substr((string) $u['email'], 0, 1));
    $firstName = explode(' ', trim((string) $u['name']))[0] ?: 'Mi cuenta';
    $fullAccess = has_full_access($u);
}
$navCur = fn(string $p) => $path === $p ? ' aria-current="page"' : '';
?>
<header class="mtn-header<?= $u ? ' is-app' : '' ?>">
  <div class="mtn-bar">
<?php if ($u): ?>
    <button type="button" class="mt-sidebar-toggle mtn-icon-btn" aria-label="Mostrar u ocultar el menú" aria-controls="mt-sidebar" aria-expanded="true"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
<?php endif; ?>
    <a class="mtn-brand" href="<?= $u ? '/dashboard.php' : '/' ?>"><img class="mtn-brand-teacher" src="/assets/images/myteacher-icon-v3.png" width="48" height="48" alt="" decoding="async"><span><?= e(app_name()) ?></span></a>
<?php if (!$u): ?>
    <nav class="mtn-nav" id="mtn-nav" aria-label="Principal">
      <a href="/#como-funciona">Cómo funciona</a>
      <span class="mtn-nav-sep" aria-hidden="true"></span>
      <a class="mtn-login" href="/login.php"<?= $navCur('/login.php') ?>>Ingresar</a>
    </nav>
<?php endif; ?>
    <div class="mtn-end">
      <span class="tools mtn-tools">
        <button type="button" class="tool-btn mtn-icon-btn mtn-sound" id="tool-sound" aria-pressed="true" aria-label="Efectos de sonido" title="Efectos de sonido">
          <svg class="on" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9H4z"/><path d="M16.5 8.5a5 5 0 0 1 0 7M19 6a8.5 8.5 0 0 1 0 12"/></svg>
          <svg class="off" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9H4z"/><path d="m17 9 5 6M22 9l-5 6"/></svg>
        </button>
        <button type="button" class="tool-btn mtn-icon-btn" id="tool-theme" aria-pressed="false" aria-label="Modo oscuro" title="Modo claro / oscuro">
          <svg class="off" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg>
          <svg class="on" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
        </button>
      </span>
<?php if ($u): ?>
      <a class="mtn-user" href="/account.php" aria-label="Mi cuenta: <?= e($u['name']) ?>"<?= $navCur('/account.php') ?>>
        <span class="mtn-avatar" aria-hidden="true"><?= e($initials) ?></span>
        <span class="mtn-user-text"><b><?= e($firstName) ?></b><small><?= $fullAccess ? (is_admin($u) ? 'Administrador' : 'Cuenta activa') : 'Cuenta registrada' ?></small></span>
      </a>
<?php else: ?>
      <a class="mtn-cta" href="/register.php">Crear cuenta</a>
      <button type="button" class="mtn-icon-btn mtn-menu-btn" aria-label="Abrir menú" aria-controls="mtn-nav" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
<?php endif; ?>
    </div>
  </div>
</header>
<?php if ($u): ?>
<div class="mt-sidebar-backdrop" data-sidebar-close hidden></div>
<aside id="mt-sidebar" class="mt-sidebar mtn-sidebar" aria-label="Navegación de estudiante">
  <a class="mtn-side-user" href="/account.php">
    <span class="mtn-avatar" aria-hidden="true"><?= e($initials) ?></span>
    <span><b><?= e($u['name']) ?></b><small><?= e($u['email']) ?></small></span>
  </a>
  <nav class="mt-sidebar-links" aria-label="Secciones de MyTeacher">
    <p class="mt-sidebar-heading">CLASES PARTICULARES</p>
    <a class="mt-professor-nav" href="/profesor.php"<?= $navCur('/profesor.php') ?>><span><strong>Mi profesor IA</strong><small><?= tutor_dialog_access($u) ? 'Iniciar o continuar clases' : 'Contratación y saldo' ?></small></span></a>
    <?php if (tutor_dialog_access($u)): ?><a href="/profesor.php#historial"><span>Historial y devoluciones</span></a><?php endif; ?>
    <p class="mt-sidebar-heading">CUENTA</p>
    <a href="/account.php"<?= $navCur('/account.php') ?>><svg class="mt-side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Mi cuenta</span></a>
    <?php if (is_admin($u)): ?><a href="/admin/"><svg class="mt-side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 9h10M7 13h7"/></svg><span>Administración</span></a><?php endif; ?>
    <form method="post" action="/logout.php"><?= csrf_field() ?><button type="submit"><svg class="mt-side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg><span>Cerrar sesión</span></button></form>
  </nav>
<?php if (!$fullAccess): ?>
  <div class="mtn-upsell">
    <b>Mi cuenta</b>
    <a href="/account.php">Consultar estado del servicio →</a>
  </div>
<?php endif; ?>
</aside>
<?php endif; ?>
<main id="main">
<style>
.mt-us-contact{display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:8px max(16px,calc((100% - 1200px)/2));border-bottom:1px solid #bfdccc;background:#eaf8f0;color:#175b3d;font-size:.85rem}
.mt-us-contact a,.mt-footer-whatsapp{display:inline-flex;align-items:center;gap:7px;font-weight:700;text-decoration:none}
.mt-us-contact a{background:#087b50;color:#fff;padding:7px 12px;border-radius:20px}
.mt-us-contact a:hover{background:#06633f;color:#fff}
.mt-us-contact svg,.mt-footer-whatsapp svg{width:18px;height:18px;flex:none}
.mt-footer-whatsapp{color:inherit;text-decoration:underline;text-underline-offset:3px}
@media(max-width:560px){.mt-us-contact{justify-content:center;flex-wrap:wrap;gap:5px;padding:7px 10px}}
</style>
<?php if ($publicPage && $waContactUrl): ?>
<div class="mt-us-contact" aria-label="Contacto de Estados Unidos">
  <span>¿Tenés consultas?</span>
  <a href="<?= e($waContactUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Contactar por WhatsApp de Estados Unidos, <?= e($waContactDisplay) ?> (nueva pestaña)">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.5 11.6a8.5 8.5 0 0 1-12.7 7.3L3 20l1.2-4.6A8.5 8.5 0 1 1 20.5 11.6Z"/><path d="m8.1 7.5 1.7-.3 1.3 2.5-1.1 1.2a7 7 0 0 0 3.4 3.1l1.2-1.1 2.5 1.2-.3 1.6c-3.6 1.1-8.7-3.7-8.7-6.7Z"/></svg>
    WhatsApp EE. UU.
  </a>
</div>
<?php endif; ?>
<style>.mt-return-dialogue{display:flex;align-items:center;flex-wrap:wrap;gap:8px;margin:12px 0 22px;padding:12px 16px;border:1px solid #cbd9e7;border-radius:12px}.mt-return-dialogue a{font-weight:650;text-underline-offset:4px}</style>
<?php if (!$u && in_array($path, ['/', '/index.php'], true)): ?><div class="mtn-facebook-strip" aria-label="MyTeacher en Facebook">
  <span>¡Seguinos en Facebook!</span>
  <a class="mtn-facebook-button" href="https://www.facebook.com/profile.php?id=61595955180180" target="_blank" rel="noopener noreferrer" aria-label="Visitar MyTeacher en Facebook (se abre en otra pestaña)"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M24 12a12 12 0 1 0-13.875 11.855v-8.386H7.078V12h3.047V9.356c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953h-1.513c-1.49 0-1.956.925-1.956 1.874V12h3.328l-.532 3.469h-2.796v8.386A12.003 12.003 0 0 0 24 12Z"/></svg>Ir a Facebook <span aria-hidden="true">↗</span></a>
</div><?php endif; ?>
<?php if ($flashes): ?>
  <div class="wrap flashes">
    <?php foreach ($flashes as $f): ?>
      <div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

