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

    $ready = true;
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

/** Responde como asesor comercial: presenta el valor, despeja dudas y ofrece un próximo paso concreto. */
function whatsapp_sales_reply(string $message): string
{
    $text=trim(whatsapp_sales_normalize($message));
    $home=app_url();
    $register=app_url('register.php');
    $dashboard=app_url('dashboard.php');
    if(in_array($text,['stop','salir','no me interesa'],true))
        return 'Entendido. No iniciaremos promociones. Si querés consultar nuevamente, escribinos.';
    if(preg_match('/\b(contrasena|olvide|recuperar acceso|no puedo ingresar|clave)\b/u',$text))
        return 'Podés recuperar tu acceso aquí: '.app_url('forgot.php');
    if(preg_match('/\b(gratis|gratuita|gratuito|prueba|demo|regalo)\b/u',$text))
        return 'La nueva academia de conversación no ofrece minutos gratuitos. Las clases serán exclusivamente con crédito prepago. El servicio todavía está en preparación: '.$home;
    if(preg_match('/\b(precio|precios|cuesta|valor|pago|pagar|comprar|contratar|recargar|minutos|saldo|suscripcion|mensual)\b/u',$text))
        return "Tarifas previstas: 30 minutos por $7.500, 60 por $15.000 y 120 por $30.000 ARS. Sin suscripción obligatoria ni renovación automática. La compra de minutos aún no está habilitada. Más información: {$home}";
    if(preg_match('/\b(nivel|niveles|a1|a2|b1|b2|c1|principiante|intermedio|avanzado)\b/u',$text))
        return 'Estamos preparando clases orales con profesores IA, adaptadas a los niveles A1 a C1. ¿Qué nivel de inglés tenés actualmente?';
    if(preg_match('/\b(registro|registrar|registrarme|cuenta|inscribirme)\b/u',$text))
        return "Podés crear una cuenta en {$register} o consultar tu panel en {$dashboard}. Las nuevas clases de voz todavía no están disponibles.";
    if(preg_match('/\b(certificado|certificacion|certificar)\b/u',$text))
        return 'MyTeacher está preparando práctica oral guiada con IA; no ofrece una certificación oficial de inglés.';
    if(preg_match('/\b(trabajo|entrevista|negocios|informatica|mineria|tecnico|viaje|pronunciacion)\b/u',$text))
        return 'Estamos preparando cuatro perfiles de profesores IA: conversación cotidiana, fluidez y pronunciación, inglés profesional e inglés técnico. ¿Cuál te interesa más? Las llamadas aún no están habilitadas.';
    return "¡Hola! Soy el asistente virtual de MyTeacher. Estamos preparando una academia de clases individuales de inglés por voz con IA, a $15.000 ARS por hora y sin suscripción obligatoria. Todavía no se pueden comprar minutos ni iniciar llamadas. ¿Querés mejorar tu inglés para trabajar, viajar o conversar? {$home}";
}
