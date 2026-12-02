# Asistente comercial de MyTeacher por WhatsApp

El endpoint `/webhook/whatsapp.php` recibe mensajes de WhatsApp Cloud API, valida la firma de Meta y responde consultas frecuentes con información pública de MyTeacher. Su tono es cercano y orientado a ayudar a decidir: explica beneficios y límites reales, responde dudas y propone un siguiente paso concreto.

## Qué ofrece y cómo guía la conversación

- Explica la prueba gratuita de 7 días, sin tarjeta ni cobro automático.
- Presenta el precio vigente del plan y lleva a la pantalla de contratación de Mercado Pago cuando la persona pregunta por el pago o quiere contratar.
- Si la persona aún no tiene cuenta, el checkout la lleva al registro o inicio de sesión; el registro nuevo vuelve a la revisión de contratación.
- Describe los niveles A1–C2, el test orientativo, la gramática en castellano, vocabulario, ejercicios con devolución explicada, lectura y escritura, audio, pronunciación compatible, situaciones, libros, talleres y seguimiento del progreso.
- Informa con claridad que es estudio autónomo y que no ofrece clases en vivo, profesor particular ni certificación formal.
- Orienta sobre acceso, recuperación de contraseña y cancelación desde Mi cuenta.

El agente usa reglas locales y datos del sitio, no envía consultas a un modelo externo, no deriva las conversaciones a otra persona y no procesa pagos por WhatsApp. Mercado Pago y MyTeacher muestran el contrato y las condiciones antes de que el cliente confirme la contratación.

## Registro de contactos y conversaciones

- El teléfono y los mensajes de texto entrantes y salientes se guardan en la base MySQL/SQLite de MyTeacher para el historial de `/admin/whatsapp.php`.
- El panel es exclusivo para administradores. Permite filtrar por teléfono y fechas, revisar conversaciones completas y ver métricas de conversaciones y mensajes.
- Los hilos se conservan hasta que un administrador los elimina.
- La primera respuesta informa sobre el registro del chat y enlaza la política de privacidad.
- El agente nunca pide contraseñas, códigos de verificación ni datos de tarjeta.
- Los mensajes con señales claras de promociones de cripto/apuestas o pedidos sospechosos de claves se guardan como spam y no reciben respuesta automática.
- Tres mensajes de texto idénticos en diez minutos también bloquean las respuestas automáticas de ese hilo.
- Los mensajes que lleguen después de un bloqueo siguen guardándose, pero no disparan respuestas; el administrador puede revisar el chat y reactivar respuestas si fue un falso positivo.
- El bloqueo afecta al asistente de MyTeacher: no bloquea el número en WhatsApp ni impide que el contacto vuelva a escribir.

## Variables de entorno en Railway

Configurar en el servicio web. No guardar estos valores en GitHub:

- `META_WHATSAPP_VERIFY_TOKEN`: valor secreto elegido para verificar el webhook.
- `META_APP_SECRET`: secreto de la aplicación de Meta para validar `X-Hub-Signature-256`.
- `META_WHATSAPP_ACCESS_TOKEN`: token de acceso de Meta con permisos de WhatsApp.
- `META_WHATSAPP_PHONE_NUMBER_ID`: identificador del número de MyTeacher en WhatsApp Manager.
- `META_GRAPH_API_VERSION`: opcional; si se omite, el código usa `v27.0`.

## Activación en Meta

El número `+54 9 264 626-3385` ya está conectado en Meta. Cuando esta versión esté desplegada:

1. Cargar las variables secretas anteriores en Railway.
2. En la aplicación de Meta, configurar el callback `https://www.myteacher.com.ar/webhook/whatsapp.php`.
3. Ingresar en Meta el mismo valor configurado en `META_WHATSAPP_VERIFY_TOKEN`.
4. Suscribir la aplicación al campo `messages` de WhatsApp.
5. Enviar un mensaje desde otro teléfono y confirmar que llega una respuesta y aparece en el panel administrativo.

El callback necesita HTTPS válido y acceso público. Nunca compartir ni publicar el token de acceso o el secreto de la aplicación.
