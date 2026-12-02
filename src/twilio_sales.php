<?php
declare(strict_types=1);

/** Incoming consultations only: no campaign sending or outbound API calls. */
function twilio_sales_reply(string $text): string
{
    $choice = mb_strtolower(trim($text), 'UTF-8');
    if (in_array($choice, ['stop', 'salir', 'no me interesa'], true)) {
        return 'Entendido. Este asistente solo responde cuando le escribís; no inicia promociones. Si querés volver a consultar, escribí MENÚ.';
    }
    $topics = ['1' => 'prueba gratis', '2' => 'precio', '3' => 'niveles', '4' => 'demo', '5' => 'qué incluye MyTeacher'];
    $text = $topics[$choice] ?? $text;
    if (in_array(mb_strtolower(trim($text), 'UTF-8'), ['demo', 'demostracion', 'demostración'], true)) {
        return 'Conocé una clase real sin registrarte: ' . app_url('library.php') . '. Vas a encontrar lectura, audio y actividades. Si te gusta, creá tu cuenta y probá 7 días gratis: ' . app_url('register.php');
    }
    if (in_array($choice, ['', 'hola', 'menu', 'menú', 'start'], true)) {
        return "¡Hola! Soy el asistente automático de MyTeacher 👋 MyTeacher es una plataforma online de estudio autónomo: avanzás a tu ritmo con teoría en castellano, práctica en inglés y ejercicios con explicación, desde A1 hasta C2. No incluye clases en vivo ni profesor particular.\n\nElegí una opción o escribí tu consulta:\n1 · Prueba gratis de 7 días\n2 · Precio y cómo contratar\n3 · Niveles y contenidos\n4 · Ver una clase real\n5 · Qué incluye el servicio\n\n" . app_url();
    }
    return whatsapp_sales_reply($text);
}

/** Persist one logical response per signed MessageSid, including provider retries. */
function twilio_sales_process(string $from, string $sid, string $body): string
{
    whatsapp_sales_storage(); // DDL must run outside the transaction (MySQL implicit commit).
    $incomingId = 'twilio:in:' . $sid;
    $outgoingId = 'twilio:out:' . $sid;
    db()->beginTransaction();
    try {
        $threadId = whatsapp_store_message($from, $body, $incomingId, 'in');
        if ($threadId === null) {
            $saved = q_one('SELECT body FROM whatsapp_messages WHERE message_id=?', [$outgoingId]);
            if (!$saved) throw new RuntimeException('Incomplete Twilio response');
            db()->commit();
            return (string) $saved['body'];
        }
        $reply = twilio_sales_reply($body);
        $count = (int) q_val("SELECT COUNT(*) FROM whatsapp_messages WHERE thread_id=? AND direction='in'", [$threadId]);
        if ($count === 1) {
            $reply = 'MyTeacher guarda tu número y este chat para atender tu consulta. Privacidad: ' . app_url('privacy.php') . "\n\n" . $reply;
        }
        $reply = mb_substr($reply, 0, 1500, 'UTF-8');
        whatsapp_store_message($from, $reply, $outgoingId, 'out');
        db()->commit();
        return $reply;
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }
}
