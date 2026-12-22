<?php
declare(strict_types=1);

/**
 * Respuestas comerciales de MyTeacher.
 * Usa información pública de la plataforma y reglas locales; no envía consultas a una IA externa.
 * Las conversaciones se guardan en la base propia para el panel privado de administración.
 */
function whatsapp_sales_storage(): void
{
    static $ready = false;
    if ($ready) return;

    $sqlite = db_is_sqlite();
    $pk = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
    $fk = $sqlite ? 'INTEGER NOT NULL' : 'INT UNSIGNED NOT NULL';
    $textType = $sqlite ? 'TEXT NOT NULL' : 'MEDIUMTEXT NOT NULL';
    $boolType = $sqlite ? 'INTEGER' : 'TINYINT(1)';
    $engine = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    db()->exec("CREATE TABLE IF NOT EXISTS whatsapp_threads (
        id $pk,
        wa_id VARCHAR(32) NOT NULL UNIQUE,
        created_at DATETIME NOT NULL,
        last_message_at DATETIME NOT NULL,
        spam_blocked $boolType NOT NULL DEFAULT 0,
        spam_reason VARCHAR(80) NULL
    )$engine");
    try { db()->exec("ALTER TABLE whatsapp_threads ADD COLUMN spam_blocked $boolType NOT NULL DEFAULT 0"); } catch (Throwable $e) { /* ya existe */ }
    try { db()->exec('ALTER TABLE whatsapp_threads ADD COLUMN spam_reason VARCHAR(80) NULL'); } catch (Throwable $e) { /* ya existe */ }
    db()->exec("CREATE TABLE IF NOT EXISTS whatsapp_messages (
        id $pk,
        thread_id $fk,
        direction VARCHAR(8) NOT NULL,
        body $textType,
        message_id VARCHAR(160) NULL UNIQUE,
        created_at DATETIME NOT NULL,
        FOREIGN KEY (thread_id) REFERENCES whatsapp_threads(id) ON DELETE CASCADE
    )$engine");
    try { db()->exec('CREATE INDEX idx_whatsapp_messages_thread ON whatsapp_messages (thread_id, id)'); } catch (Throwable $e) { /* ya existe */ }
    try { db()->exec('CREATE INDEX idx_whatsapp_threads_last ON whatsapp_threads (last_message_at)'); } catch (Throwable $e) { /* ya existe */ }
    db()->exec("CREATE TABLE IF NOT EXISTS whatsapp_sales_flow (
        thread_id $fk PRIMARY KEY,
        state_json VARCHAR(300) NOT NULL,
        FOREIGN KEY (thread_id) REFERENCES whatsapp_threads(id) ON DELETE CASCADE
    )$engine");

    $ready = true;
}

/** Conserva el paso del recorrido para que las respuestas numeradas tengan contexto. */
function whatsapp_funnel_reply(int $threadId, string $message, ?bool &$matched = null): string
{
    require_once ROOT . '/src/sales_funnel.php';
    whatsapp_sales_storage();
    $normalized = whatsapp_sales_normalize($message);
    if (preg_match('/\b(contrasena|clave|recuperar acceso|certificado|certificacion|cancelar|baja|suscripcion)\b/u', $normalized))
        return whatsapp_sales_reply($message, $matched);
    $row = q_one('SELECT state_json FROM whatsapp_sales_flow WHERE thread_id=?', [$threadId]);
    $state = $row ? json_decode($row['state_json'], true) : [];
    $reply = mt_funnel_reply(is_array($state) ? $state : [], $message, myteacher_sales_dialogue_available());
    if (($reply['matched'] ?? true) === false) return whatsapp_sales_reply($message, $matched);
    $json = json_encode($reply['state'], JSON_UNESCAPED_UNICODE);
    if ($row) q('UPDATE whatsapp_sales_flow SET state_json=? WHERE thread_id=?', [$json, $threadId]);
    else {
        try { q('INSERT INTO whatsapp_sales_flow (thread_id,state_json) VALUES (?,?)', [$threadId, $json]); }
        catch (PDOException $e) { q('UPDATE whatsapp_sales_flow SET state_json=? WHERE thread_id=?', [$json, $threadId]); }
    }
    $matched = true;
    return mt_funnel_whatsapp_text($reply);
}

/**
 * Guarda una entrada o salida y devuelve el id del hilo.
 * Si Meta reenvía un mensaje ya procesado, devuelve null para evitar responder dos veces.
 */
function whatsapp_store_message(string $waId, string $body, string $messageId, string $direction): ?int
{
    whatsapp_sales_storage();
    $waId = preg_replace('/[^0-9]/', '', $waId) ?? '';
    if ($waId === '' || !in_array($direction, ['in', 'out'], true)) return null;

    $thread = q_one('SELECT id FROM whatsapp_threads WHERE wa_id = ?', [$waId]);
    if (!$thread) {
        try {
            q('INSERT INTO whatsapp_threads (wa_id, created_at, last_message_at) VALUES (?, ?, ?)', [$waId, now_utc(), now_utc()]);
        } catch (PDOException $e) {
            // Otra entrega simultánea pudo crear el mismo hilo.
            $thread = q_one('SELECT id FROM whatsapp_threads WHERE wa_id = ?', [$waId]);
            if (!$thread) throw $e;
        }
        $thread = $thread ?: q_one('SELECT id FROM whatsapp_threads WHERE wa_id = ?', [$waId]);
    }
    if (!$thread) return null;

    $threadId = (int) $thread['id'];
    $messageId = trim($messageId);
    if ($messageId !== '' && q_val('SELECT id FROM whatsapp_messages WHERE message_id = ?', [$messageId]) !== null) return null;

    try {
        q('INSERT INTO whatsapp_messages (thread_id, direction, body, message_id, created_at) VALUES (?, ?, ?, ?, ?)',
            [$threadId, $direction, mb_substr($body, 0, 3500, 'UTF-8'), $messageId !== '' ? $messageId : null, now_utc()]);
    } catch (PDOException $e) {
        if ($messageId !== '' && q_val('SELECT id FROM whatsapp_messages WHERE message_id = ?', [$messageId]) !== null) return null;
        throw $e;
    }
    q('UPDATE whatsapp_threads SET last_message_at = ? WHERE id = ?', [now_utc(), $threadId]);
    return $threadId;
}

/** Normaliza texto para detectar intención sin depender de mayúsculas ni tildes. */
function whatsapp_sales_normalize(string $message): string
{
    $text = mb_strtolower(trim($message), 'UTF-8');
    $text = strtr($text, [
        'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n',
        '¿'=>' ','?'=>' ','¡'=>' ','!'=>' ',
    ]);
    $text = preg_replace('/[^a-z0-9\s]/u', ' ', $text) ?? $text;
    return preg_replace('/\s+/u', ' ', $text) ?? $text;
}


/** Marca un hilo para que el webhook deje de responder y evite cargos por mensajes salientes. */
function whatsapp_block_thread_as_spam(int $threadId, string $reason): void
{
    q('UPDATE whatsapp_threads SET spam_blocked = 1, spam_reason = ? WHERE id = ?', [mb_substr($reason, 0, 80, 'UTF-8'), $threadId]);
}

/** Un hilo bloqueado sigue guardando mensajes entrantes para revisión, pero no recibe respuestas del bot. */
function whatsapp_thread_spam_blocked(int $threadId): bool
{
    return (bool) q_val('SELECT spam_blocked FROM whatsapp_threads WHERE id = ?', [$threadId]);
}

/** Detecta solo señales de spam de alta confianza; el administrador puede rehabilitar un falso positivo. */
function whatsapp_sales_spam_reason(int $threadId, string $message): ?string
{
    $text = whatsapp_sales_normalize($message);
    $signals = [
        'promoción de cripto o apuestas' => '/\\b(bitcoin|crypto(?:currency)?|criptomoneda|forex|casino|apuestas|airdrop|inversion garantizada|ganancias garantizadas|gana dinero facil|dinero facil|duplicar (?:tu )?dinero|prestamo aprobado|premio ganador|reclama tu premio)\\b/u',
        'solicitud sospechosa de claves' => '/\\b(frase semilla|claves privadas|private key|wallet seed|ingresa tu codigo de verificacion|envia tu codigo de verificacion)\\b/u',
    ];
    foreach ($signals as $reason => $pattern) {
        if (preg_match($pattern, $text)) return $reason;
    }

    // Un mensaje repetido tres veces en diez minutos suele ser una ráfaga automática.
    $since = gmdate('Y-m-d H:i:s', time() - 600);
    $repeats = (int) q_val(
        "SELECT COUNT(*) FROM whatsapp_messages WHERE thread_id = ? AND direction = 'in' AND body = ? AND created_at >= ?",
        [$threadId, mb_substr(trim($message), 0, 3500, 'UTF-8'), $since]
    );
    return $repeats >= 3 ? 'mensaje repetido en ráfaga' : null;
}

/** La oferta de conversación depende de las condiciones del checkout. */
function myteacher_sales_dialogue_available(): bool
{
    try {
        require_once ROOT . '/src/mercadopago.php';
        require_once ROOT . '/src/contract.php';
        return dialogue_sales_enabled() && legal_provider_ready();
    } catch (Throwable $e) {
        return false;
    }
}

function myteacher_sales_catalog(bool $available): string
{
    require_once ROOT . '/src/dialogue_billing.php';
    $price = chr(36) . number_format(DIALOGUE_PACK_ARS, 0, ',', '.');
    $minutes = intdiv(DIALOGUE_PACK_SECONDS, 60);
    $offer = $available
        ? "La recarga ofrece {$minutes} minutos por {$price} ARS en un pago único, sin suscripción. Contratación: " . app_url('dialogue-checkout.php') . '.'
        : 'La venta de recargas todavía no está habilitada. Consultá la disponibilidad en ' . app_url('clases-ia.php') . '.';
    return 'El producto de MyTeacher es Martín, profesor virtual de inglés con IA. Enseña clase por clase y adapta la conversación al nivel del alumno. '
        . 'Cada clase trabaja un objetivo gramatical con explicación en inglés, ejemplos y práctica oral mediante preguntas. Puede ofrecer correcciones gramaticales validadas y una transcripción con traducción opcional. '
        . 'La clase depende de la disponibilidad del servicio y del saldo. No hay profesor humano ni certificación oficial del dominio del idioma. '
        . $offer . ' Información de las clases: ' . app_url('clases-ia.php') . '. Registro: ' . app_url('register.php') . '.';
}

/** Responde consultas frecuentes sobre el profesor virtual. */
function whatsapp_sales_reply(string $message, ?bool &$matched = null): string
{
    $text = trim(whatsapp_sales_normalize($message));
    $matched = true;
    $register = app_url('register.php');
    $class = app_url('clases-ia.php');
    $available = myteacher_sales_dialogue_available();
    require_once ROOT . '/src/dialogue_billing.php';
    $price = chr(36) . number_format(DIALOGUE_PACK_ARS, 0, ',', '.');
    $minutes = intdiv(DIALOGUE_PACK_SECONDS, 60);

    if (preg_match('/\b(contrasena|olvide|recuperar acceso|no puedo ingresar|no puedo entrar|clave)\b/u', $text)) {
        return 'Para recuperar el acceso, seguí las instrucciones de ' . app_url('forgot.php') . '. No compartas tu contraseña por WhatsApp.';
    }
    if (preg_match('/\b(certificado|certificacion|certificar|certificados)\b/u', $text)) {
        return 'Las clases con Martín te ayudan a practicar y mejorar tu inglés. La evaluación es orientativa y no equivale a una certificación oficial del idioma. Conocé las clases en ' . $class . '.';
    }
    if (preg_match('/\b(cancelar|darme de baja|baja|renovar|renovacion|mensual|suscripcion)\b/u', $text)) {
        return 'Las recargas de conversación se plantean como pagos únicos, sin renovación automática. '
            . ($available ? 'Podés revisar las condiciones antes de pagar.' : 'Actualmente la venta de recargas no está habilitada.');
    }
    if (preg_match('/\b(precio|precios|cuesta|cuestan|valor|pago|pagar|mercado pago|recarga|recargas|contratar|suscribirme)\b/u', $text)) {
        return $available
            ? "La recarga cuesta {$price} ARS por {$minutes} minutos de conversación con Martín, en un pago único. Podés distribuirlos entre clases. Revisá las condiciones en " . app_url('dialogue-checkout.php') . '.'
            : 'La venta de recargas todavía no está habilitada. Podés consultar la disponibilidad de las clases con Martín en ' . $class . '.';
    }
    if (preg_match('/\b(gratis|prueba|probar|demo|demostracion|biblioteca|library|muestra)\b/u', $text)) {
        return 'Podés conocer cómo funcionan las clases con Martín en ' . $class . '. El acceso a la conversación depende de la disponibilidad y del saldo de tu cuenta.';
    }
    if (preg_match('/\b(nivel|niveles|a1|a2|b1|b2|c1|c2|principiante|principiantes|intermedio|avanzado|test)\b/u', $text)) {
        return 'Martín adapta la conversación al nivel del alumno, desde contenidos básicos hasta más avanzados. La evaluación es orientativa. Conocé las clases en ' . $class . '.';
    }
    if (preg_match('/\b(empezar|comenzar|registrar|registrarme|registrarse|registro|crear cuenta|inscribirme|inscripcion|ingresar|entrar)\b/u', $text)) {
        return 'Para empezar, creá tu cuenta en ' . $register . '. Si ya tenés una, entrá al aula desde ' . $class . '.';
    }
    if (preg_match('/\b(clase|clases|profesor|profesora|particular|en vivo|tutoria|emma|martin|conversacion|hablar|voz|gramatica|correcciones|incluye|funciona|informacion|info|servicio|trabajo|viaje|viajar|ingles)\b/u', $text)) {
        return 'Martín es tu profesor virtual de inglés. En cada clase explica un tema gramatical, da ejemplos y te guía en una conversación por voz con preguntas y correcciones. La práctica se adapta a tu nivel. Conocé las clases en ' . $class . '. ¿Qué te gustaría mejorar?';
    }
    if (preg_match('/\b(no tengo tiempo|poco tiempo|falta de tiempo|cuando puedo|a mi ritmo|flexible)\b/u', $text)) {
        return 'Podés distribuir tus minutos de conversación entre distintas clases con Martín, si contás con saldo. Consultá cómo funciona en ' . $class . '.';
    }
    if (preg_match('/\b(hola|buenas|buen dia|buenas tardes|buenas noches|ayuda|menu|opciones)\b/u', $text)) {
        return '¡Hola! Soy el Asistente de Ventas de MyTeacher. Martín es un profesor virtual que te enseña inglés clase por clase mediante explicaciones y conversación por voz. ¿Qué te gustaría saber?';
    }
    $matched = false;
    return 'Puedo contarte cómo son las clases con Martín, cómo empezar o consultar las recargas. ¿Qué te gustaría saber?';
}
