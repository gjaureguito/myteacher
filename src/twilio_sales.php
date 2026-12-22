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

    $catalog = myteacher_sales_catalog(myteacher_sales_dialogue_available());
    $system = "Sos el Asistente de Ventas de MyTeacher por WhatsApp. Hablá en español argentino, con claridad y calidez. Respondé a la consulta usando el historial y estos datos verificados. {$catalog} "
        . "Si la persona expresa interés, vinculá sus objetivos con la práctica disponible y ofrecé un próximo paso concreto. "
        . "Hacé como máximo una pregunta breve. No inventes precios, disponibilidad, descuentos, profesores humanos, garantías ni enlaces. "
        . "El producto es el profesor virtual Martín y sus clases guiadas. No promociones bibliotecas, autoestudio ni muestras. No compartas enlaces a library.php aunque aparezcan en el historial. "
        . "No pidas contraseñas, códigos ni datos de tarjeta. Si desconocés algo, indicá que no podés confirmarlo. Respondé en 1 a 4 frases breves.";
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
    if ($answer === '' || mb_strlen($answer, 'UTF-8') > 1200 || preg_match('/library\.php|biblioteca|autoestudio/iu', $answer)) return null;
    return $answer;
}

/** Incoming consultations only: no campaign sending or outbound API calls. */
function twilio_sales_reply(string $text, ?bool &$matched = null): string
{
    $choice = mb_strtolower(trim($text), 'UTF-8');
    $matched = true;
    if (in_array($choice, ['stop', 'salir', 'no me interesa'], true)) {
        return 'Entendido. El Asistente de Ventas solo responde cuando le escribís y no inicia promociones. Para volver a consultar, escribí MENÚ.';
    }
    $topics = ['1' => 'cómo empezar', '2' => 'precio', '3' => 'niveles', '4' => 'conversación con Martín', '5' => 'qué incluye la clase'];
    $text = $topics[$choice] ?? $text;
    if (in_array($choice, ['', 'hola', 'menu', 'menú', 'start'], true)) {
        return '¡Hola! Soy el Asistente de Ventas de MyTeacher. Te puedo orientar sobre las clases con Martín, los niveles y las recargas. ¿Para qué te gustaría mejorar tu inglés?';
    }
    return whatsapp_sales_reply($text, $matched);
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
        $matched = false;
        $reply = whatsapp_funnel_reply($threadId, $body, $matched);
        $usedAi = false;
        // Las consultas reconocidas conservan la respuesta verificada.
        $skipAi = $matched;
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
