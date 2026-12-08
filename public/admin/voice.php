<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/src/bootstrap.php';
require_once ROOT.'/src/voice_academy.php';
require_admin();
header('Cache-Control: private, no-store');
function voice_admin_metric(string $sql,array $args=[]): ?int {
    try{return (int)q_val($sql,$args);}
    catch(Throwable $e){error_log('Voice admin metric unavailable');return null;}
}
function voice_admin_fmt(?int $n,float $factor=1,string $suffix=''):string{
    return $n===null?'Sin datos':number_format($n/$factor,$factor===1.0?0:2,',','.').$suffix;
}
$stats=[
 ['Alumnos registrados',voice_admin_metric("SELECT COUNT(*) FROM users WHERE role='student'"),1.0,''],
 ['Compradores de minutos',voice_admin_metric("SELECT COUNT(DISTINCT user_id) FROM voice_order WHERE state='credited'"),1.0,''],
 ['Ventas brutas acreditadas',voice_admin_metric("SELECT COALESCE(SUM(amount_cents),0) FROM voice_order WHERE state='credited' AND currency='ARS'"),100.0,' ARS'],
 ['Minutos vendidos',voice_admin_metric("SELECT COALESCE(SUM(seconds),0) FROM voice_order WHERE state='credited'"),60.0,' min'],
 ['Minutos consumidos',voice_admin_metric("SELECT COALESCE(SUM(used_seconds),0) FROM voice_session WHERE state='settled'"),60.0,' min'],
 ['Saldo disponible total',voice_admin_metric('SELECT COALESCE(SUM(seconds),0) FROM voice_wallet'),60.0,' min'],
 ['Reservas sin liquidar',voice_admin_metric("SELECT COUNT(*) FROM voice_session WHERE state='reserved'"),1.0,''],
 ['Reservas vencidas',voice_admin_metric("SELECT COUNT(*) FROM voice_session WHERE state='reserved' AND deadline<=?",[time()]),1.0,''],
 ['Consultas WhatsApp (hilos)',voice_admin_metric('SELECT COUNT(*) FROM whatsapp_threads'),1.0,''],
];
?>
<!doctype html><html lang="es-AR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Administración de voz | MyTeacher</title><style>
*{box-sizing:border-box}body{margin:0;background:#f5f6f8;color:#172534;font:16px/1.55 system-ui,sans-serif}header,main{max-width:1120px;margin:auto;padding:24px}a{color:inherit}h1{font-size:clamp(30px,5vw,46px);letter-spacing:-.05em;line-height:1.15}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px}.tile{background:white;border-radius:20px;padding:24px}.value{font-size:28px;font-weight:750;overflow-wrap:anywhere}.muted,small{color:#526171}.notice{padding:16px;background:#e9edf2;border-radius:12px}.section{margin:32px 0}dt{font-weight:650}dd{margin:0 0 16px}
</style></head><body><header><a href="/admin/">Administración general</a></header><main><h1>MyTeacher AI · Control comercial</h1><p class="notice">Servicio de voz deshabilitado. Panel de solo lectura. Los datos no disponibles no se presentan como cero.</p><section class="grid"><?php foreach($stats as [$label,$value,$factor,$suffix]):?><article class="tile"><small><?= e($label) ?></small><div class="value"><?= e(voice_admin_fmt($value,$factor,$suffix)) ?></div></article><?php endforeach;?></section><section class="section tile"><h2>Costos y rentabilidad</h2><dl><dt>OpenAI</dt><dd>No medido: integración de facturación pendiente.</dd><dt>Twilio</dt><dd>No medido: integración de registros de voz pendiente.</dd><dt>Comisiones y contracargos</dt><dd>No conciliados.</dd><dt>Ganancia neta</dt><dd>No calculable hasta disponer de costos y conciliación de pagos.</dd></dl><p class="muted">Las ventas brutas acreditadas no equivalen a ingresos devengados ni a utilidad. No incluyen ajustes posteriores.</p></section><section class="section tile"><h2>Política comercial</h2><p>Precio por hora: <?= e(money_ars(VOICE_ACADEMY_PRICE_ARS)) ?> ARS.</p><p>Minutos gratuitos: <?= VOICE_ACADEMY_TRIAL_SECONDS/60 ?>. Límite de reservas simultáneas previsto: <?= VOICE_ACADEMY_MAX_CONCURRENT ?>.</p><p>El límite monetario y la desconexión efectiva aún requieren implementación y pruebas.</p></section></main></body></html>
