<link rel="stylesheet" href="/assets/profesor.css?v=1">
<section class="wrap page professor-page mt-live-access mt-studio-home">
<style>
.mt-studio-home .mt-access-hero{padding:clamp(24px,4vw,48px);background:linear-gradient(120deg,#101e35,#203e67);border-radius:22px}
.mt-studio-home .mt-access-hero .eyebrow{color:#a9c9ff}
.mt-studio-home .mt-access-grid{display:grid;grid-template-columns:1.15fr 1fr;gap:22px;align-items:stretch}
.mt-studio-home .mt-access-card{display:flex;flex-direction:column;gap:10px;padding:clamp(20px,3vw,32px);border-radius:20px;box-shadow:0 8px 24px rgba(20,43,78,.06)}
.mt-studio-home .mt-access-card p,.mt-studio-home .mt-access-card h2{margin:0}
.mt-studio-home .mt-access-card .mt-pack-action{margin-top:auto;min-height:48px;display:flex;align-items:center;justify-content:center}
.mt-studio-home .mt-studio-badge{align-self:flex-start;background:#eaf2ff;color:#234b93;border-radius:99px;padding:6px 12px;font-size:.78rem;font-weight:700}
.mt-studio-home .mt-studio-links{display:flex;flex-wrap:wrap;gap:10px 18px;font-size:.88rem;margin-top:4px}
.mt-studio-home .mt-studio-links a{text-underline-offset:3px}
.mt-studio-home .mt-studio-secondary{background:#fff;color:#244ba8;border:1px solid #244ba8}
.mt-studio-home .mt-studio-secondary:hover{background:#edf3ff;color:#173c91}
.mt-studio-home .mt-studio-note{font-size:.84rem;color:#536276}
.mt-studio-home .mt-studio-amount{font-size:clamp(2.5rem,5vw,3.5rem);line-height:1.15}
@media(max-width:760px){.mt-studio-home .mt-access-grid{grid-template-columns:1fr}.mt-studio-home .mt-access-hero{margin-bottom:16px}}
</style>
<header class="mt-access-hero"><p class="eyebrow">MYTEACHER / ENGLISH STUDIO</p><h1>Tu próxima conversación</h1><p>Practicá inglés con Martín, tu profesor particular con inteligencia artificial.</p></header>
<div class="mt-access-grid">
<article class="mt-access-card mt-balance-card">
<span class="mt-studio-badge">MI ACADEMIA</span>
<h2>Tu tiempo disponible</h2>
<p class="mt-balance-number mt-studio-amount"><?= (int)floor($balance/60) ?> <small>min</small></p>
<?php if((int)($balance%60)>0): ?><p><?= (int)($balance%60) ?> segundos adicionales</p><?php endif; ?>
<p><?= $balance>0 ? 'Tu próxima clase te espera. Practicá a tu ritmo.' : 'Recargá minutos para comenzar a conversar.' ?></p>
<a class="btn mt-pack-action" href="/student-voice.php">Entrar al aula de Martín →</a>
<div class="mt-studio-links"><a href="/account.php">Administrar mi cuenta</a><a href="https://wa.me/5492646263385" target="_blank" rel="noopener noreferrer">Ayuda por WhatsApp</a></div>
</article>
<article class="mt-access-card mt-pack">
<span class="mt-studio-badge">RECARGA FLEXIBLE</span>
<h2>60 minutos de conversación</h2>
<p class="mt-pack-price mt-studio-amount">$15.000 <small>ARS</small></p>
<p>Pago único · Sin suscripción mensual.</p>
<div class="mt-pack-divider"></div>
<p>Conversaciones guiadas, correcciones y seguimiento de aprendizaje.</p>
<a class="btn mt-pack-action mt-studio-secondary" href="/dialogue-checkout.php"><?= dialogue_sales_enabled() ? 'Comprar 60 minutos' : 'Ver condiciones de la recarga' ?></a>
<?php if(!dialogue_sales_enabled()): ?><p class="mt-pack-notice">La contratación online todavía no está disponible. No se solicitarán datos de pago.</p><?php else: ?><p class="mt-studio-note">Pago con Mercado Pago. Los minutos se acreditan al confirmar la recarga.</p><?php endif; ?>
</article>
</div></section>
