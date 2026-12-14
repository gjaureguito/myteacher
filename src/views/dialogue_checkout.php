<section class="wrap page mt-live-access">
<header class="mt-access-hero"><p class="eyebrow">MYTEACHER / ENGLISH STUDIO</p><h1>Recarga de conversación</h1><p>Revisá el servicio y el importe antes de contratar.</p></header>
<div class="mt-access-grid">
<article class="mt-access-card mt-pack"><p class="eyebrow">PAGO ÚNICO</p><h2>60 minutos</h2><p class="mt-pack-price">$15.000 <small>ARS</small></p><p>Sin suscripción ni renovación automática.</p>
<?php if(!$ready): ?><p class="mt-pack-notice"><?= e($unavailableReason) ?> No se realizará ningún cobro.</p><a class="btn mt-pack-action" href="/profesor.php">Volver a mi academia</a><?php endif; ?>
</article>
<article class="mt-access-card"><h2>Condiciones de contratación</h2><p>Consultá las condiciones completas antes de aceptar la recarga.</p><details id="contract-terms"><summary style="cursor:pointer;text-decoration:underline;font-weight:600;padding:8px 0">Ver condiciones completas</summary><p style="white-space:pre-line"><?= e($terms['text']) ?></p></details><p><a href="/privacy.php">Privacidad</a> · <a href="/consumer-request.php">Consultas y arrepentimiento</a></p></article>
</div>
<?php if($ready): ?>
<div class="panel" style="margin-top:20px;padding:24px">
<?php foreach($errors as $error): ?><p role="alert"><?= e($error) ?></p><?php endforeach; ?>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="nonce" value="<?= e($nonce) ?>">
<h2>Datos de facturación</h2>
<label>Condición frente al IVA<select name="billing_condition" required><?php foreach(billing_conditions() as $value=>$label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
<label>Nombre completo o razón social<input name="billing_name" value="<?= e($u['name']) ?>" required maxlength="190"></label>
<label>Tipo de documento<select name="billing_document_type"><option>DNI</option><option>CUIL</option><option>CUIT</option></select></label>
<label>Número de documento<input name="billing_document" inputmode="numeric" maxlength="15"></label>
<label>Domicilio de facturación<input name="billing_address" maxlength="250"></label>
<label class="check"><input type="checkbox" name="agreement" value="1" required><span>Acepto las <a href="#contract-terms" onclick="document.getElementById('contract-terms').open=true">condiciones de la recarga</a> por $15.000 ARS y la política de privacidad. Entiendo que es un pago único.</span></label>
<button class="btn">Continuar a Mercado Pago</button>
</form></div><?php endif; ?>
</section>