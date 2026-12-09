<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
require_once ROOT.'/src/voice_private_realtime.php';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
if(!private_voice_authenticated()){http_response_code(403);exit('Acceso privado requerido.');}
private_voice_db_guard();
$notice='';
if(is_post()){
    csrf_check();
    $id=$_POST['call_id']??'';
    if(($_POST['action']??'')==='reconcile'&&is_string($id)&&preg_match('/^[a-f0-9]{48}$/D',$id)&&($_POST['ack']??'')==='1'){
        $pdo=db();$pdo->beginTransaction();
        try{
            q_val('SELECT heartbeat FROM voice_private_watchdog WHERE id=1 FOR UPDATE');
            $row=q_one("SELECT id FROM voice_private_call WHERE id=? AND state='closure_review' AND deadline<=? FOR UPDATE",[$id,time()-120]);
            if(!$row){$pdo->rollBack();$notice='La sesión no cumple los requisitos de revisión.';}
            else{
                q("UPDATE voice_private_call SET state='manual_reviewed' WHERE id=? AND state='closure_review'",[$id]);
                $pdo->commit();
                error_log('Private voice: owner acknowledged unresolved HTTP 404 after deadline; closure not provider verified');
                $notice='Revisión manual registrada. El cierre no está confirmado por OpenAI. Los minutos se conservan.';
            }
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$notice='No se pudo registrar la revisión.';}
    }else{$notice='Confirmación inválida.';}
}
$review=q_all("SELECT id,created_at,deadline FROM voice_private_call WHERE state='closure_review' AND deadline<=? ORDER BY created_at",[time()-120]);
$rows=q_all('SELECT created_at,deadline,state FROM voice_private_call ORDER BY created_at DESC LIMIT 100');
$total=q_one('SELECT COUNT(*) AS sessions,COALESCE(SUM(deadline-created_at),0) AS reserved FROM voice_private_call');
$hb=(int)q_val('SELECT heartbeat FROM voice_private_watchdog WHERE id=1');
$unresolved=(int)q_val("SELECT COUNT(*) FROM voice_private_call WHERE state NOT IN ('hangup_accepted','manual_reviewed','expired_provider_limit')");
$used24=(int)q_val('SELECT COALESCE(SUM(deadline-created_at),0) FROM voice_private_call WHERE created_at>?',[time()-86400]);
$remaining=max(0,7200-$used24);
$accepted=(int)q_val("SELECT COUNT(*) FROM voice_private_call WHERE state='hangup_accepted'");
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Consumo privado | MyTeacher</title><style>body{font:16px/1.6 system-ui;background:#f5f6f8;color:#172534;margin:0}main{max-width:900px;margin:auto;padding:30px}section{background:white;border-radius:18px;padding:24px;margin:20px 0}table{width:100%;border-collapse:collapse;text-align:left}td,th{padding:10px;border-bottom:1px solid #ddd}a{color:#165694}</style></head><body><main><a href="/voice-test.php">Volver al aula</a><h1>Control de consumo · Testing</h1><?php if($notice): ?><p role="status"><?= e($notice) ?></p><?php endif; ?><?php foreach($review as $call): ?><section><h2>Revisión de sesión pendiente</h2><p>OpenAI devolvió HTTP 404 al solicitar el cierre. Inicio: <?= e(gmdate("Y-m-d H:i:s",(int)$call["created_at"])) ?> UTC. El tiempo autorizado y dos minutos de margen ya transcurrieron. Esto no garantiza que el proveedor haya cerrado la sesión.</p><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reconcile"><input type="hidden" name="call_id" value="<?= e($call["id"]) ?>"><label><input type="checkbox" name="ack" value="1" required> Cerré todas las pestañas anteriores, revisé el consumo y acepto el riesgo residual de una sesión no confirmada. Conservar los minutos reservados.</label><p><button type="submit">Registrar revisión manual</button></p></form></section><?php endforeach; ?><section><h2>Registro de sesiones</h2><p>Sesiones registradas: <?= (int)$total['sessions'] ?></p><p>Minutos autorizados acumulados: <?= number_format((int)$total['reserved']/60,2,',','.') ?></p><p>Cuota de testing (últimas 24 horas): <?= number_format($used24/60,2,',','.') ?> / 120 minutos reservados.</p><p>Minutos disponibles: <?= number_format($remaining/60,2,',','.') ?></p><p>Cierres aceptados por OpenAI: <?= $accepted ?></p><p>Las reservas no se reembolsan al finalizar antes; esta cuota no es un límite monetario del proveedor.</p><p>Sesiones pendientes de resolución: <?= $unresolved ?></p><p>Supervisor: <?= $hb>=time()-8?'Activo recientemente':'Sin señal reciente' ?></p><p>El tiempo autorizado no equivale al tiempo facturado.</p></section><section><h2>Facturación real de OpenAI</h2><p>Importe: no disponible. La aplicación todavía no recibe datos de facturación ni tokens verificados del proveedor.</p><p><a href="https://platform.openai.com/usage" rel="noopener noreferrer" target="_blank">Consultar consumo oficial en OpenAI</a></p><p>Seleccioná el proyecto correspondiente a la clave de testing. El consumo agregado del proyecto no necesariamente corresponde a una sola clase.</p></section><section><h2>Últimas 100 sesiones</h2><table><thead><tr><th>Inicio (UTC)</th><th>Minutos autorizados</th><th>Estado del servidor</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= e(gmdate('Y-m-d H:i:s',(int)$r['created_at'])) ?></td><td><?= number_format(((int)$r['deadline']-(int)$r['created_at'])/60,2,',','.') ?></td><td><?= e(match($r['state']){'hangup_accepted'=>'Cierre aceptado por proveedor; duración sin verificar','expired_provider_limit'=>'Vencida por límite máximo del proveedor; cierre no verificado','manual_reviewed'=>'Revisada por titular; cierre no verificado','closure_review'=>'HTTP 404; pendiente de revisión','uncertain'=>'Resultado incierto','creating'=>'Creando','active'=>'Activa','stop_requested'=>'Cierre solicitado',default=>'Sin confirmar'}) ?></td></tr><?php endforeach; ?></tbody></table></section></main></body></html>
