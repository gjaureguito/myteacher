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
    $text = whatsapp_sales_normalize($message);
    $home = app_url();
    $register = app_url('register.php');
    $checkout = app_url('checkout.php?kind=subscription');
    $account = app_url('account.php');
    $reset = app_url('forgot.php');
    $price = money_ars(plan_price());

    // Una solicitud explícita de contratación debe llevar al recorrido real de pago.
    // El checkout pide iniciar sesión, muestra el contrato y deja que el cliente confirme en Mercado Pago.
    if (preg_match('/\b(quiero pagar|quiero contratar|quiero suscribirme|quiero el plan|como pago|como contratar|donde pago|llevarme a pagar|contratar ahora|pagar ahora|me anoto|me inscribo|ya quiero empezar|quiero empezar pagando)\b/u', $text)) {
        return "¡Buenísimo! MyTeacher Completo cuesta {$price} ARS por mes. Desde acá podés revisar el contrato y seguir a Mercado Pago: {$checkout} Si todavía no tenés cuenta, registrate; al terminar, volverás a esta contratación. Antes de cualquier cobro vas a ver las condiciones y confirmar el pago.";
    }

    if (preg_match('/\b(cancelar|darme de baja|baja|renovar|renovacion)\b/u', $text)) {
        return "Para gestionar tu suscripción, iniciá sesión y entrá en Mi cuenta: {$account} La prueba gratuita termina sin cobro automático. Si cancelás un período ya pagado, conservás el acceso hasta su vencimiento.";
    }

    if (preg_match('/\b(contrasena|olvide|recuperar acceso|no puedo ingresar|no puedo entrar|clave)\b/u', $text)) {
        return "Para recuperar el acceso, seguí las instrucciones de esta página: {$reset} Si todavía no tenés una cuenta, podés crearla acá: {$register}";
    }

    if (preg_match('/\b(precio|precios|cuesta|cuestan|valor|pago|pagar|mercado pago|suscripcion|mensual)\b/u', $text)) {
        return "MyTeacher Completo cuesta {$price} ARS por mes. Podés conocerlo gratis durante 7 días, sin tarjeta ni cobro automático. Si ya querés contratar, revisá las condiciones y seguí a Mercado Pago desde acá: {$checkout} También podés comenzar primero con la prueba gratuita: {$register}";
    }

    if (preg_match('/\b(gratis|prueba|probar|7 dias|siete dias|sin tarjeta)\b/u', $text)) {
        return "Probá MyTeacher gratis durante 7 días con acceso completo a los seis niveles A1–C2, ejercicios, situaciones con audio y seguimiento de tu avance. No necesitás tarjeta y no se inicia ningún cobro automático. Empezá creando tu cuenta: {$register} ¿Querés arrancar desde cero o ya estudiaste inglés antes?";
    }

    if (preg_match('/\b(empezar|comenzar|registr|crear cuenta|inscrib|ingresar|entrar)\b/u', $text)) {
        return "¡Demos el primer paso! Creá tu cuenta gratis en un minuto. Podés comenzar en A1 o hacer el test orientativo; los 7 días de acceso completo no requieren tarjeta: {$register} Si ya tenés cuenta, decime y te paso la contratación.";
    }

    if (preg_match('/\b(nivel|a1|a2|b1|b2|c1|c2|principiante|intermedio|avanzado|test)\b/u', $text)) {
        return "El programa organiza la práctica en seis niveles, de A1 a C2. Si estás empezando, A1 te da una base guiada; si ya tenés experiencia, el test orientativo te ayuda a elegir por dónde seguir: " . app_url('placement.php') . " El test orienta, no certifica el dominio del idioma. Podés probar todo gratis por 7 días: {$register}";
    }

    if (preg_match('/\b(clase|clases|profesor|profesora|particular|en vivo|tutoria)\b/u', $text)) {
        return "MyTeacher es para estudiar a tu ritmo, no ofrece clases en vivo ni profesor particular. Tenés explicaciones de gramática en castellano, práctica en inglés, actividades con audio, lectura y escritura, ejercicios con devolución explicada y progreso guardado. Mirá una clase real sin registrarte: " . app_url('library.php') . " ¿Querés probarla?";
    }

    if (preg_match('/\b(certificado|certificacion|certificar)\b/u', $text)) {
        return "Los niveles A1–C2 organizan el recorrido de práctica; MyTeacher no es una certificación oficial del dominio del idioma. Podés ver el programa completo acá: " . app_url('program.php') . " Si buscás fortalecer tu inglés con práctica guiada, podés probar la plataforma durante 7 días: {$register}";
    }

    if (preg_match('/\b(que es|en que consiste|como funciona|que incluye|que ofrece|informacion|info|me interesa|servicio|aprender ingles|estudiar ingles|vi el anuncio|publicidad)\b/u', $text)) {
        return "MyTeacher es una plataforma online para aprender inglés a tu ritmo, desde el celular o la computadora. Incluye seis niveles A1–C2, explicaciones de gramática en castellano, vocabulario, ejercicios autocorregibles con explicación, lectura y escritura, comprensión auditiva y pronunciación en navegadores compatibles, diálogos y situaciones con audio, libros de estudio, talleres y seguimiento de tu progreso. No son clases en vivo ni incluye profesor particular. Mirá una clase real sin registrarte: " . app_url('library.php') . "; o probá el acceso completo gratis por 7 días, sin tarjeta: {$register} ¿Qué te gustaría lograr con tu inglés?";
    }

    if (preg_match('/\b(incluye|contenido|unidades|ejercicios|audio|pronunciacion|situaciones|libros|talleres|funciona|celular|telefono|gramatica|lectura|escritura|progreso|trabajo|viaje|viajar)\b/u', $text)) {
        return "Vas a encontrar teoría gramatical en castellano, ejemplos, vocabulario, ejercicios con explicaciones, situaciones de la vida diaria, viajes y trabajo con diálogo y audio, lectura, escritura, pronunciación y seguimiento del progreso. Estudiás a tu ritmo desde el celular o la computadora: " . app_url('program.php') . " Podés probar el recorrido completo durante 7 días: {$register}";
    }

    if (preg_match('/\b(no tengo tiempo|poco tiempo|falta de tiempo|cuando puedo|a mi ritmo|flexible)\b/u', $text)) {
        return "Podés avanzar cuando tengas un momento: MyTeacher es de estudio autónomo y guarda tu progreso para que retomes después. Hay explicaciones claras, práctica breve y actividades para distintas situaciones. Probalo gratis durante 7 días, sin tarjeta: {$register} ¿Te gustaría empezar con una práctica corta?";
    }

    if (preg_match('/\b(hola|buenas|buen dia|buenas tardes|buenas noches|ayuda|menu|opciones)\b/u', $text)) {
        return "¡Hola! Soy el asistente comercial de MyTeacher 👋 Te cuento qué incluye el programa, te ayudo a elegir un nivel y te paso la prueba gratis, el precio o el enlace para contratar por Mercado Pago. MyTeacher tiene seis niveles A1–C2 y práctica con explicaciones, ejercicios, audio y seguimiento. ¿Qué querés lograr con tu inglés? Para ver la plataforma: {$home}";
    }

    return "Puedo ayudarte a elegir nivel, mostrarte una clase, explicarte el contenido, la prueba gratis de 7 días y el precio de {$price} ARS por mes. Si ya querés contratar, te llevo al checkout seguro de MyTeacher y Mercado Pago: {$checkout} ¿Qué te gustaría resolver con tu inglés?";
}
