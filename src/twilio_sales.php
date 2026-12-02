<?php
declare(strict_types=1);

/**
 * IA comercial opcional para consultas abiertas. Las preguntas frecuentes y las
 * solicitudes de precio/pago siguen usando respuestas determinísticas verificadas.
 * El límite de uso se cuenta con respuestas IA persistidas en el historial.
 */
function twilio_sales_ai_reply(int $threadId, string $text): ?string
{
    $apiKey = trim((string) getenv('OPENAI_API_KEY'));
    if ($apiKey === '' || getenv('WHATSAPP_SALES_AI_ENABLED') === '0') return null;

    $perThreadLimit = max(1, min(12, (int) (getenv('WHATSAPP_SALES_AI_MAX_PER_THREAD') ?: 6)));
    $dailyLimit = max(1, min(200, (int) (getenv('WHATSAPP_SALES_AI_DAILY_LIMIT') ?: 40)));
    $threadUsage = (int) q_val(
        "SELECT COUNT(*) FROM whatsapp_messages WHERE thread_id=? AND message_id LIKE 'twilio:ai:out:%'",
        [$threadId]
    );
    if ($threadUsage >= $perThreadLimit) return null;

    $dayStart = gmdate('Y-m-d 00:00:00');
    $dailyUsage = (int) q_val(
        "SELECT COUNT(*) FROM whatsapp_messages WHERE direction='out' AND message_id LIKE 'twilio:ai:out:%' AND created_at>=?",
        [$dayStart]
    );
    if ($dailyUsage >= $dailyLimit) return null;

    $rows = q_all(
        'SELECT direction, body FROM whatsapp_messages WHERE thread_id=? ORDER BY id DESC LIMIT 8',
        [$threadId]
    );
    $history = [];
    foreach (array_reverse($rows ?: []) as $row) {
        $content = trim(mb_substr((string) ($row['body'] ?? ''), 0, 700, 'UTF-8'));
        if ($content === '') continue;
        $history[] = [
            'role' => ($row['direction'] ?? '') === 'in' ? 'user' : 'assistant',
            'content' => $content,
        ];
    }
    if (!$history) return null;

    $price = money_ars(plan_price());
    $register = app_url('register.php');
    $checkout = app_url('checkout.php?kind=subscription');
    $system = "Sos el asistente comercial de MyTeacher por WhatsApp. Hablá en español argentino natural, cálido y ágil, como un buen vendedor consultivo: escuchá, respondé a lo que la persona acaba de decir y evitá sonar a menú, formulario o respuesta enlatada. No afirmes ser una persona; si preguntan, aclarás con naturalidad que sos el asistente virtual. Tu embudo: primero entendé para qué quiere aprender inglés (trabajo, viaje, estudio, conversación u otro); luego, con una sola pregunta breve por mensaje, averiguá su nivel o principal dificultad; vinculá lo que ofrece MyTeacher con esa necesidad; resolvé dudas u objeciones con honestidad; y proponé un paso concreto, normalmente ver una clase o iniciar la prueba gratis. Si muestra intención de compra, compartí el checkout y dejá claro que allí revisa y confirma las condiciones antes del pago. No repitas preguntas ya contestadas: usá el historial reciente para avanzar la conversación. No presiones ni inventes urgencia. Información verificada: MyTeacher es autoestudio online desde celular o computadora, niveles A1–C2, gramática en castellano, práctica, ejercicios explicados, lectura, escritura, audio y seguimiento. La prueba dura 7 días, es gratis, no pide tarjeta ni genera cobro automático. El precio vigente es {$price} ARS por mes. No incluye clases en vivo, profesor particular ni certificación oficial. Registro: {$register} Pago/contratación: {$checkout}. No inventes prestaciones, descuentos, garantías ni URLs; usa únicamente estos datos y enlaces exactos. Nunca pidas contraseñas, códigos ni datos de tarjeta. Contestá en 1 a 4 frases breves, hasta 600 caracteres.";
    $model = trim((string) (getenv('WHATSAPP_SALES_AI_MODEL') ?: 'gpt-4o-mini'));
    if (!preg_match('/^[A-Za-z0-9._-]{1,80}$/D', $model)) $model = 'gpt-4o-mini';
    $payload = [
        'model' => $model,
        'messages' => array_merge([['role' => 'system', 'content' => $system]], $history),
        'temperature' => 0.4,
        'max_tokens' => 120,
    ];
    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
    $response = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if (!is_string($response) || $status < 200 || $status >= 300) {
        error_log('MyTeacher Twilio sales AI unavailable; using local reply');
        return null;
    }
    $decoded = json_decode($response, true);
    $answer = trim((string) ($decoded['choices'][0]['message']['content'] ?? ''));
    if ($answer === '' || mb_strlen($answer, 'UTF-8') > 1200) return null;
    return $answer;
}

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
        return "¡Hola! Soy el asistente comercial virtual de MyTeacher. Contame, ¿para qué te gustaría mejorar tu inglés: trabajo, viaje, estudio o algo distinto? Así te recomiendo por dónde empezar.";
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
        $aiOutgoingId = 'twilio:ai:out:' . $sid;
        $blockedId = 'twilio:blocked:out:' . $sid;
        if ($threadId === null) {
            $saved = q_one('SELECT body FROM whatsapp_messages WHERE message_id IN (?,?,?) ORDER BY id DESC LIMIT 1', [$outgoingId, $aiOutgoingId, $blockedId]);
            if (!$saved) throw new RuntimeException('Incomplete Twilio response');
            db()->commit();
            return (string) $saved['body'];
        }
        // El filtro se ejecuta antes de cualquier llamada a IA o respuesta de pago.
        if (whatsapp_thread_spam_blocked($threadId)) {
            whatsapp_store_message($from, '', $blockedId, 'out');
            db()->commit();
            return '';
        }
        $spamReason = whatsapp_sales_spam_reason($threadId, $body);
        if ($spamReason !== null) {
            whatsapp_block_thread_as_spam($threadId, $spamReason);
            whatsapp_store_message($from, '', $blockedId, 'out');
            db()->commit();
            return '';
        }
        $reply = twilio_sales_reply($body);
        $usedAi = false;
        $normalizedInput = mb_strtolower(trim($body), 'UTF-8');
        // STOP y las selecciones numéricas del menú anterior conservan respuestas verificadas.
        $skipAi = in_array($normalizedInput, ['stop', 'salir', 'no me interesa', '1', '2', '3', '4', '5'], true);
        if (!$skipAi) {
            $aiReply = twilio_sales_ai_reply($threadId, $body);
            if ($aiReply !== null) {
                $reply = $aiReply;
                $usedAi = true;
            }
        }
        $count = (int) q_val("SELECT COUNT(*) FROM whatsapp_messages WHERE thread_id=? AND direction='in'", [$threadId]);
        if ($count === 1) {
            $reply = 'MyTeacher guarda tu número y este chat para atender tu consulta. Privacidad: ' . app_url('privacy.php') . "\n\n" . $reply;
        }
        $reply = mb_substr($reply, 0, 1500, 'UTF-8');
        whatsapp_store_message($from, $reply, $usedAi ? $aiOutgoingId : $outgoingId, 'out');
        db()->commit();
        return $reply;
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }
}
