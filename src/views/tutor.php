<link rel="stylesheet" href="/assets/profesor.css?v=1">
<section class="wrap page professor-page mt-live-access">
<header class="mt-access-hero"><p class="eyebrow">MYTEACHER / ENGLISH STUDIO</p><h1>Tu próxima conversación</h1><p>Aprendé inglés con un profesor particular con inteligencia artificial.</p></header>
<div class="mt-access-grid">
<article class="mt-access-card mt-pack"><p class="eyebrow">RECARGA DE CONVERSACIÓN</p><h2>60 minutos</h2><p class="mt-pack-price">$15.000 <small>ARS</small></p><p>Pago único · Sin suscripción mensual.</p><div class="mt-pack-divider"></div><p>Incluye conversaciones guiadas, correcciones y seguimiento de aprendizaje.</p>
<a class="btn mt-pack-action" href="/dialogue-checkout.php"><?= dialogue_sales_enabled() ? 'Comprar 60 minutos' : 'Ver condiciones de la recarga' ?></a>
<?php if(!dialogue_sales_enabled()): ?><p class="mt-pack-notice">La contratación online todavía no está disponible. No se solicitarán datos de pago.</p><?php endif; ?>
</article>
<article class="mt-access-card mt-balance-card"><p class="eyebrow">TU CUENTA</p><h2>Saldo de conversación</h2><p class="mt-balance-number"><?= (int)floor($balance/60) ?> <small>min</small></p><p><?= (int)($balance%60) ?> segundos adicionales</p><p class="mt-pack-notice">El saldo solo se acredita cuando Mercado Pago confirma una recarga válida.</p><p><a class="btn mt-pack-action" href="/student-voice.php">Mi aula de Emma</a></p><a href="/account.php">Administrar mi cuenta</a><p><a href="https://wa.me/5492646263385" target="_blank" rel="noopener noreferrer">Consultar por WhatsApp</a></p></article>
</div></section>