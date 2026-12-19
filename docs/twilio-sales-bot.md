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
   `3`, `4` y `5`. La bienvenida presenta al Asistente de Ventas; la opción 5 explica el programa y la conversación con Emma. Verificar respuesta e historial en `/admin/whatsapp.php`.

No borrar ni desvincular el número actual de Meta para probar el Sandbox.
La migración del número comercial requiere comprobar su registro y seguir
el proceso de Twilio. Esta implementación no modifica esa vinculación.

## Comportamiento

- El agente se presenta como Asistente de Ventas de MyTeacher.
- Explica el autoestudio, los niveles A1–C2 y las clases de conversación con Emma, una profesora de IA.
- Las respuestas sobre precios y contratación comprueban las mismas condiciones que el checkout de recargas. Si no está habilitado, informan que la venta está pendiente.
- Las consultas frecuentes conservan respuestas verificadas. La IA opcional responde consultas abiertas con el catálogo vigente.
- La firma de Twilio se valida con su SDK. Los reintentos del mismo MessageSid no duplican el historial.
- El panel privado permite revisar las conversaciones. Una respuesta guardada no confirma la entrega al teléfono.
- El nombre visible del remitente de WhatsApp se administra por separado en Twilio y puede requerir aprobación de Meta.
