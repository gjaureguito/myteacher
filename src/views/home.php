<?php
$user = current_user();
if (!$user) marketing_visit();
$startUrl = $user ? '/profesor.php' : '/register.php';
?>
<div class="mh">
<section class="mh-hero" id="inicio">
<div class="wrap mh-hero-grid">
<div class="mh-hero-copy">
<p class="mh-eyebrow">MYTEACHER · CLASES PARTICULARES CON IA</p>
<h1>Tu profesor de inglés.<br><span class="mh-hl">Una clase a la vez.</span></h1>
<p class="mh-lead">Aprendé conversando con un profesor virtual que guía tu clase, explica tus errores y te ayuda a avanzar. Desde principiante hasta avanzado.</p>
<div class="mh-actions"><a class="mh-btn mh-btn-primary" href="<?= e($startUrl) ?>"><?= $user ? 'Ir a mis clases' : 'Crear mi cuenta' ?> →</a></div>
<p><strong>$15.000 ARS por 60 minutos de diálogo</strong> · Sin suscripción mensual. Recargas próximamente disponibles.</p><p class="mh-note">Clases guiadas con IA para cuentas habilitadas. No son clases con docentes humanos.</p>
</div>
<div class="mt-private-demo"><p class="mh-eyebrow">EJEMPLO DE UNA CLASE</p><div class="mt-private-msg" lang="en">Hi! What did you do yesterday?</div><div class="mt-private-msg student" lang="en">I go to the supermarket.</div><div class="mt-private-msg" lang="en">Great! You went to the supermarket. What did you buy?</div><small>Tu profesor te ayuda a corregir y seguir hablando.</small></div>
</div>
</section>
<section class="mh-band" id="como-funciona"><div class="wrap"><div class="mh-head"><p class="mh-eyebrow">UN SOLO MÉTODO</p><h2>Conversá. Aprendé. Volvé a conversar.</h2></div><ol class="mh-steps"><li><span class="mh-step-n">01</span><h3>Tu clase particular</h3><p>El profesor guía un diálogo adaptado al nivel elegido.</p></li><li><span class="mh-step-n">02</span><h3>Tu devolución</h3><p>Recibí correcciones, observaciones y una recomendación para seguir.</p></li><li><span class="mh-step-n">03</span><h3>Tu próxima clase</h3><p>Continuá practicando con el profesor y consultá tu historial.</p></li></ol></div></section>
<section class="mh-closing"><div class="wrap mh-closing-in"><h2>Tu próxima conversación empieza acá.</h2><a class="mh-btn mh-btn-primary" href="<?= e($startUrl) ?>">Ir a MyTeacher →</a><p><a href="https://wa.me/5492646263385" target="_blank" rel="noopener noreferrer">Consultar disponibilidad y condiciones por WhatsApp</a></p></div></section>
</div>
<style>.mt-private-demo{background:#102b43;color:white;padding:clamp(22px,4vw,40px);border-radius:24px;display:grid;gap:16px}.mt-private-demo .mh-eyebrow{color:#c3e6df}.mt-private-msg{background:#31546c;padding:14px 18px;border-radius:14px;max-width:90%;line-height:1.5}.mt-private-msg.student{background:#d9f0e9;color:#183b36;justify-self:end}.mt-private-demo small{color:#dce9f2}</style>
