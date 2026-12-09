<section class="wrap page mt-live-access">
<p class="eyebrow">GESTIÓN DE LA ACADEMIA</p>
<h1>Saldo y consumo de OpenAI</h1>
<p>Controlá el crédito disponible para prestar el servicio de Emma.</p>
<?php require __DIR__.'/admin_nav.php'; ?>
<div class="mt-access-grid">
<article class="mt-access-card">
<p class="eyebrow">CRÉDITO REAL DEL PROVEEDOR</p>
<h2>Saldo disponible</h2>
<p>Consultá el importe actualizado en la sección oficial de facturación de OpenAI. La API pública de costos no proporciona el saldo prepago restante.</p>
<a class="btn" href="https://platform.openai.com/settings/organization/billing/overview" target="_blank" rel="noopener noreferrer">Ver saldo en OpenAI</a>
<p class="muted">Desde allí también podés recargar crédito. No se realiza ningún pago desde MyTeacher.</p>
</article>
<article class="mt-access-card">
<p class="eyebrow">CONSUMO DEL MES · USD</p>
<?php if($costs['state']==='ok'): ?>
<p class="mt-balance-number">USD <?= e(number_format($costs['total'],4,',','.')) ?></p>
<p>Consultado: <?= e($costs['checked']) ?>. Total de la organización, no necesariamente exclusivo de MyTeacher.</p>
<?php elseif($costs['state']==='missing'): ?>
<h2>Sin conexión de costos</h2><p>Para consultar automáticamente los gastos, configurá OPENAI_ADMIN_KEY en las variables privadas del servicio Railway. La clave de voz habitual no tiene esos permisos.</p>
<?php else: ?>
<h2>Consulta no disponible</h2><p>No se pudo verificar el gasto. Revisá la credencial administrativa de OpenAI. No se muestra un cero ficticio.</p>
<?php endif; ?>
<p><a href="/admin/openai.php">Actualizar consulta</a> · <a href="https://platform.openai.com/usage" target="_blank" rel="noopener noreferrer">Ver historial oficial</a></p>
</article></div>
</section>
