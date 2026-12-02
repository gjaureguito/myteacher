# Bot de consultas de MyTeacher: Twilio + Railway

Twilio recibe el mensaje de WhatsApp y envía un POST firmado a
`https://myteacher.com.ar/webhook/twilio.php`. Railway genera una respuesta
TwiML con información de MyTeacher. No hay envío de campañas ni mensajes
iniciados por la plataforma; el bot responde a quien escribe.

## Configuración

1. En Railway, cargar `TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN` (Auth Token
   de la cuenta, no una API Key), `TWILIO_WHATSAPP_FROM` y `TWILIO_WEBHOOK_URL`.
2. `TWILIO_WHATSAPP_FROM` debe coincidir exactamente con el remitente de
   Twilio, con formato `whatsapp:+...`. Para pruebas usar el número del
   Sandbox de la cuenta; no asumir que es el número comercial.
3. En Twilio Sandbox o el remitente de WhatsApp, configurar **When a message
   comes in** como POST a la URL anterior, sin parámetros ni redirecciones.
4. Establecer `TWILIO_BOT_ENABLED=1` cuando las otras variables estén listas.
5. Desde un teléfono incorporado al Sandbox, escribir `hola`, `1`, `2`,
   `3`, `4` y `5`. La bienvenida resume el autoestudio; la opción 5 explica contenidos, niveles, práctica y prueba gratis. Verificar respuesta e historial en `/admin/whatsapp.php`.

No borrar ni desvincular el número actual de Meta para probar el Sandbox.
La migración del número comercial requiere comprobar su registro y seguir
el proceso de Twilio. Esta implementación no modifica esa vinculación.

## Comportamiento

- Menú: prueba de 7 días, precio vigente, niveles, demo de biblioteca y explicación comercial del servicio.
- La bienvenida resume que es una plataforma de estudio autónomo y aclara que no incluye clases en vivo ni profesor particular.
- Precio, prueba, niveles y contratación conservan respuestas verificadas. Para consultas abiertas, el bot usa IA con el historial reciente y una guía de venta consultiva: identifica el objetivo del alumno, responde objeciones con datos confirmados y propone un siguiente paso concreto. No se presenta como profesor ni promete conversiones.
- Firma validada mediante la biblioteca oficial `twilio/sdk`.
- Cuenta y remitente permitidos verificados antes de acceder a la base.
- Reintentos del mismo MessageSid devuelven la respuesta guardada sin
  duplicar los registros. El panel guarda una respuesta generada; esto no
  confirma entrega al teléfono (no se configuró callback de entrega).
- Número y chat almacenados en las tablas existentes, con aviso inicial
  y enlace a privacidad. No modifica usuarios ni pagos.
- El filtro de spam se ejecuta antes de responder por Twilio; los hilos bloqueados se guardan para revisión, pero no generan mensajes salientes ni llamadas de IA.
- La IA usa `OPENAI_API_KEY` ya configurada en Railway. Para desactivarla, establecer `WHATSAPP_SALES_AI_ENABLED=0`. El modelo opcional es `WHATSAPP_SALES_AI_MODEL` (por defecto `gpt-4o-mini`).
- Para limitar consumo, por defecto se permiten hasta 6 respuestas de IA por contacto y 40 por día en total. Se pueden ajustar con `WHATSAPP_SALES_AI_MAX_PER_THREAD` y `WHATSAPP_SALES_AI_DAILY_LIMIT`; cada respuesta tiene un máximo de 120 tokens. Las preguntas frecuentes y el pago siguen usando reglas locales.
- Desactivado por defecto. Sin credenciales responde 503; solicitudes sin
  firma válida responden 401. No hay bypass de firma para pruebas.

## Dependencias y pruebas

`composer install` instala la biblioteca oficial; Docker la instala desde
el archivo de versiones bloqueadas durante la construcción de Railway.
Ejecutar `php tests/twilio-sales.php` para validar firma, menú, privacidad,
reintentos y recuperación de una transacción fallida con SQLite temporal.

Documentación oficial:
- https://www.twilio.com/docs/usage/webhooks/webhooks-security
- https://www.twilio.com/docs/whatsapp/quickstart
