# InglésPro — plataforma de inglés A1–C2

## Prueba gratuita de 7 días y testimonios

Las nuevas cuentas públicas (email, Google y Microsoft) reciben 7 días de acceso completo, sin tarjeta ni cobro al vencer. El vencimiento se calcula en UTC sumando 7 días desde el registro (`src/trial.php`, función `trial_end`). La migración 7 agrega fechas separadas del acceso pago, sin cambiar cuentas existentes. Volver a iniciar sesión o vincular un proveedor no reinicia la promoción. Al vencer queda la demo y se conserva el progreso. La contratación sigue siendo expresa mediante el checkout existente de Mercado Pago; pagar durante la prueba inicia el período pago inmediatamente, según el aviso previo.

`/admin/promotion.php` informa pruebas, uso, pagos únicos confirmados y suscripciones autorizadas por separado (autorización no equivale a cobro). La conversión mostrada corresponde a pagos únicos aprobados entre cuentas con prueba vencida; no incluye cobros recurrentes conciliados ni cuentas eliminadas.

Los alumnos envían opiniones desde `/opinion.php`, con consentimiento explícito. Solo se guarda y muestra el primer nombre para atribuir el testimonio, nunca el apellido ni email. Administración debe comprobar también que el texto no incluya datos personales. La portada muestra hasta 12 testimonios aprobados como selección editorial; no presenta reseñas ficticias ni un promedio de valoraciones. Editar retira la publicación hasta una nueva aprobación y el alumno puede retirarla. La revisión controla que el texto no haya cambiado mientras se aprobaba.

Validación aislada: `python tests/trial_reviews.py`; pagos existentes: `python tests/mercadopago.py`.

PHP 8.3 + MySQL, sin frameworks. Registro con email, Google o Microsoft (Hotmail/Outlook), demo gratuita (primera unidad de cada nivel + test de nivel) y suscripción mensual de $30.000 con Mercado Pago. Listo para Railway con Dockerfile.

## Qué incluye

- 6 niveles, 30 unidades (A1 completo con 10), 708 ejercicios en seis habilidades: Grammar, Vocabulary (con imágenes y unir pares), Listening (comprensión y dictado), Reading (30 textos con preguntas), Speaking (micrófono) y Writing (criterios automáticos y texto modelo). Teoría en castellano con tablas, ejemplos con audio y "errores típicos".
- Corrección en el servidor (las respuestas nunca viajan al navegador antes de responder), progreso por unidad y nivel, racha de días.
- Test de nivel de 24 preguntas que recomienda por dónde empezar.
- Audio con la voz en inglés del navegador (Web Speech API): sin costo ni archivos.
- Panel `/admin`: usuarios, acceso manual, ingresos estimados, avisos de Mercado Pago y editor de unidades.
- Seguridad: CSRF en todos los formularios, contraseñas con `password_hash`, bloqueo tras 5 intentos fallidos, cookies `HttpOnly`/`Secure`, validación de `state` y `nonce` en OAuth y firma de webhooks.

## Estructura

```
public/        raíz web (páginas, /api, /admin, /auth, /webhook, assets)
src/           lógica: db, auth, oauth, mercadopago, progreso, vistas
content/       contenido A1–C2 (a1.php … c2.php) y test de nivel
docker/        start.sh (puerto de Railway) y php.ini
```

Las tablas se crean y el contenido se carga solo en el primer request.

## Probar en tu PC

```bash
cp .env.example .env        # dejá DB_DRIVER=sqlite y APP_URL=http://localhost:8000
php -S localhost:8000 -t public
```

## Deploy en Railway

1. **Subí el código a GitHub**
   ```bash
   git init && git add . && git commit -m "InglésPro inicial"
   git remote add origin https://github.com/gjaureguito/ingles-pro.git
   git push -u origin main
   ```
2. En Railway: **New Project → Deploy from GitHub repo** y elegí el repo. Detecta el `Dockerfile` solo.
3. En el mismo proyecto: **+ New → Database → MySQL**.
4. En el servicio web → **Variables**, cargá las de `.env.example`. Para la base: `MYSQL_URL = ${{MySQL.MYSQL_URL}}`.
5. **Settings → Networking → Generate Domain** para tener una URL `*.up.railway.app` y probar.

Con la CLI de Railway:
```bash
npm i -g @railway/cli
railway login
railway link            # elegí el proyecto
railway variables --set "APP_URL=https://www.tudominio.com"
railway up              # deploy desde tu carpeta
railway logs            # ver errores
```

## Dominio propio

1. Railway → servicio web → **Settings → Networking → Custom Domain** → escribí `www.tudominio.com`. Railway te muestra un registro **CNAME** (y un TXT de verificación si lo pide).
2. En el panel de DNS de tu dominio (por ejemplo Hostinger → Dominios → DNS / Nameservers) creá ese CNAME: nombre `www`, destino el que indica Railway.
3. Para el dominio sin `www`: en Hostinger configurá una redirección de `tudominio.com` a `https://www.tudominio.com`, o usá Cloudflare con CNAME flattening.
4. Esperá a que Railway marque el certificado como activo y actualizá `APP_URL` con el dominio final.

Verificación: `nslookup www.tudominio.com` debe responder con el host de Railway.

## Mercado Pago

1. [Tus integraciones](https://www.mercadopago.com.ar/developers/panel/app) → creá una aplicación (producto: Suscripciones).
2. Copiá el **Access Token de producción** en `MP_ACCESS_TOKEN`.
3. **Webhooks → Configurar notificaciones**: URL `https://www.tudominio.com/webhook/mercadopago.php`, eventos **Planes y suscripciones**. Copiá la clave secreta en `MP_WEBHOOK_SECRET`.
4. Para probar sin plata real: usá credenciales de prueba y creá **dos usuarios de prueba** (vendedor y comprador). El email del comprador en Mercado Pago tiene que ser el mismo que el de la cuenta en la plataforma, porque la suscripción se crea con `payer_email`.

Cómo funciona: al suscribirse se crea un `preapproval` en estado `pending` y el usuario paga en Mercado Pago. El webhook (o la vuelta a `/subscription_return.php`) consulta la API y, si está `authorized`, habilita el acceso hasta el próximo cobro + 3 días de gracia. Si cancela, mantiene el acceso hasta el fin del período pago.

### Conectar con un botón (OAuth)

Alternativa a pegar el Access Token: en la misma aplicación de Mercado Pago, cargá **MP_CLIENT_ID** y **MP_CLIENT_SECRET** (Credenciales de producción) en las variables del servicio y registrá como URL de redirección `https://tudominio.com/admin/mp_callback.php`. Después, en Admin → Mercado Pago, tocá **Conectar Mercado Pago**. El token se guarda cifrado y se renueva solo.

## Google

[console.cloud.google.com](https://console.cloud.google.com) → APIs y servicios → **Pantalla de consentimiento** (externa, con links a `/privacy.php` y `/terms.php`) → **Credenciales → Crear ID de cliente OAuth → Aplicación web**.
URI de redirección autorizado: `https://www.tudominio.com/auth/callback.php?provider=google`

## Microsoft (Hotmail / Outlook)

[entra.microsoft.com](https://entra.microsoft.com) → **Registros de aplicaciones → Nuevo registro**.
Tipos de cuenta: *cuentas de cualquier directorio organizativo y cuentas personales de Microsoft*.
URI de redirección (Web): `https://www.tudominio.com/auth/callback.php?provider=microsoft`
Después: **Certificados y secretos → Nuevo secreto** → copiá el *Valor* en `MS_CLIENT_SECRET` y el *Id. de aplicación* en `MS_CLIENT_ID`.

Los botones de Google, Microsoft y Facebook aparecen solo cuando las credenciales del proveedor están configuradas; Facebook además requiere registrar la URL de retorno en Meta for Developers.

## Facebook

En [Meta for Developers](https://developers.facebook.com/) abrí la app de MyTeacher (o creá una) y agregá el producto **Facebook Login** para web. En Facebook Login → Settings, agregá como *Valid OAuth Redirect URI* la URL exacta de `APP_URL` más `/auth/callback.php?provider=facebook` (por ejemplo, `https://myteacher.com.ar/auth/callback.php?provider=facebook`). Cargá `FB_CLIENT_ID` y `FB_CLIENT_SECRET` en las variables privadas de Railway; si es la misma app de WhatsApp, puede reutilizarse `META_APP_SECRET` como secreto. El flujo solicita `public_profile` y `email`; si Facebook no devuelve un email válido, el registro no se completa. Las cuentas existentes no se vinculan automáticamente con Facebook.

## Agregar contenido

- Rápido: `/admin/units.php` → editar o crear unidades desde el navegador.
- Versionado: agregá unidades en `content/xx.php` con el mismo formato, hacé deploy y tocá **Agregar unidades nuevas** en el admin.

La unidad en posición 1 de cada nivel es la que entra en la demo.

## Biblioteca y talleres de aplicación

La experiencia incluye 24 talleres originales con lecturas, comprensión explicada y escritura guiada. Las muestras abiertas están en `/library.php`; el programa, en `/program.php`. Cada unidad de la plataforma incorpora una pestaña Taller de aplicación. Los talleres se versionan en `content/labs/` y no requieren sincronizar ni reemplazar ejercicios de la base. El inventario editorial de consulta está en `/admin/learning.php`.

Ver [diseño y contrato editorial](docs/EXPERIENCIA-ACADEMICA.md). Ejecutar `python tests/curriculum.py` y `python tests/smoke.py` para verificar contenido y flujos con una base temporal.

## Experiencia "Pro" (interfaz)

`public/assets/pro.css` y `public/assets/pro.js` se cargan después de los estilos originales y no tocan la lógica del servidor:

- Modo claro/oscuro (respeta el del sistema y se recuerda), topbar de vidrio, animaciones de entrada y navegación inferior en móvil.
- Efectos de sonido sintetizados con Web Audio (acierto, error, combo, unidad completada), con botón para silenciar. Sin archivos de audio.
- Confeti, XP y combos en la práctica, barra de progreso fija, atajos de teclado (1–4, L, N, Enter) y control de velocidad de la voz.
- Práctica de pronunciación con micrófono ("Decilo vos") en ejemplos y vocabulario (Chrome/Edge, Web Speech Recognition).
- Ilustraciones SVG originales por nivel en `public/assets/images/levels/`.

## Contenido por unidad y estadísticas

- `content/units/<slug>.php` amplía una unidad existente (vocabulario, lecturas, ejercicios nuevos al final) o define una unidad completa nueva. Formato de cada tipo de ejercicio: ver el encabezado de `src/seed.php`.
- Al hacer deploy, el contenido se sincroniza solo y sin borrar progreso: los ejercicios se actualizan por posición y las unidades editadas desde `/admin` no se pisan.
- Validación sin base de datos: `php tests/content_check.php` (índices, textos, que cada texto modelo cumpla sus propios criterios).
- `/stats.php`: avance y precisión por habilidad, minutos de práctica, actividad de 12 semanas, avance por nivel y unidades a reforzar.
- `/review.php`: cuaderno de errores para rehacer lo pendiente y reforzar lo que costó.


## Libros de estudio por nivel

`/book.php?code=a1` (hasta `c2`) presenta una guía de estudio, índice de capítulos publicados y proyecto integrador. Cada capítulo reutiliza la teoría vigente de la unidad y agrega contenido original de `content/books/chapters.json`: explicación ampliada, contraste, ejemplo analizado, cuatro actividades con soluciones razonadas, tarea escrita, modelo breve y propuesta oral. La teoría de cada unidad también muestra el desarrollo adicional. El enlace a la práctica interactiva conserva el sistema de ejercicios y progreso.

Se respetan autenticación, publicación y acceso de cada unidad. El primer capítulo publicado en posición 1 de cada nivel es accesible en demo; los demás requieren acceso vigente. No hay migración de tablas ni sustitución de ejercicios. Las actividades del libro son de autoestudio en cuaderno, sin puntuación ni guardado automático. Los libros desarrollan las 30 unidades actuales; no se presentan como cobertura exhaustiva ni certificación del MCER.

Validación: `python tests/study_book.py`, `php tests/content_check.php` y `python tests/smoke.py`.


## Interfaz suave y laboratorios didácticos

`pastel.css` aplica una paleta lavanda, menta, durazno y azul suave al modo claro; se conserva el modo oscuro. `content/books/visual.json` suma un fundamento conceptual específico para las 30 unidades, tres modelos comentados por capítulo y un error con corrección explicada.

Cada capítulo, tanto en el libro como en la teoría de su unidad, ofrece construcción de oraciones, corrección escrita y asociación de forma con función: 30 laboratorios con 90 actividades interactivas. Los seis índices de nivel incorporan un taller de lectura de imágenes, con dificultad y explicación adaptadas al nivel. Los modelos cambian por acción explícita y con animación breve, respetando movimiento reducido y el control del pie.

Estas prácticas comparan con modelos locales, sin calificación docente ni guardado automático; no sustituyen los ejercicios del servidor ni alteran el progreso existente. Se verifican contenido, renderizado, permisos y publicación en `tests/study_book.py`, junto a los flujos generales de `tests/smoke.py`. Las interacciones también se probaron en navegador: construcción, devolución/reinicio, corrección, tres asociaciones, cambio de etapa e interpretación de imagen; vista móvil de 390 px sin desbordes ni imágenes rotas.


## Dirección visual de academia

`academy.css` reemplaza la carga de `pastel.css` con blanco/celeste, tipografía azul, textos oscuros y acciones naranjas. La portada presenta foto, mensaje y tarjeta de acceso; la demo se mantiene debajo en una sección propia. La referencia de composición fue https://www.openenglish.com/, conservando identidad, imágenes y contenido propios. No se copian promociones, testimonios, cifras comerciales ni promesas de profesores o clases en vivo. La franja de bienvenida comunica solo el acceso demo gratuito real de MyTeacher.

### Cuadernos de gramática

`/grammar.php` reúne explicación, ejemplos y ejercicios con corrección y progreso compartidos con la unidad. Práctica abierta con respuestas comentadas de autoestudio, sin puntuación ni guardado de borradores. Respeta acceso por suscripción y demo. Contenido propio.


## Google Cloud Translation (diccionario y diálogos)
1. En Google Cloud creá o seleccioná un proyecto con facturación habilitada.
2. Habilitá **Cloud Translation API** y creá una clave API. Restringila a Cloud Translation API. Guardala solo en variables privadas del servidor.
3. En Railway, servicio web de MyTeacher → **Variables**, agregá `GOOGLE_TRANSLATE_API_KEY` con el valor de la clave. No la incluyas en GitHub ni en JavaScript.
4. Volvé a desplegar. Toda la traducción del sitio (selección de texto, diccionario, glosario y diálogos) usa únicamente Google Cloud Translation. En modo automático Google detecta si el texto está en español o en inglés. Sin `GOOGLE_TRANSLATE_API_KEY`, o si Google no responde, se muestra un aviso: no hay otro proveedor de respaldo.
5. En `/life-dialogues.php`, el navegador solicita al backend traducciones de todas las frases de la situación elegida; se cachean en `dialogue_translation_cache` según el texto en inglés. Una traducción no disponible se muestra como error, no se reemplaza por una traducción genérica.
6. Configurá presupuestos y alertas de facturación en Google Cloud. El caché reduce solicitudes, pero las traducciones nuevas consumen cuota. Revisá traducciones didácticas antes de considerarlas definitivas: ninguna traducción automática es infalible.

Nota: esto no traduce automáticamente textos de teoría, libros o ejercicios almacenados en el repositorio. Esos contenidos requieren auditoría editorial y un proceso de traducción/revisión aparte.


## Ruta de aprendizaje y certificados

`/learning-path.php` muestra los conceptos de cada unidad publicada y su avance real, con enlaces para continuar o repasar. Un concepto se marca como aprendido cuando todos los ejercicios de su unidad están resueltos. La emisión requiere completar todas las unidades publicadas del nivel, con al menos un ejercicio en cada una; no usa porcentajes redondeados.

La migración 6 agrega `certificates`. Al responder correctamente o visitar el panel/ruta, se registran automáticamente los niveles completados, incluidos los anteriores a esta función. Se conserva una única constancia por alumno y nivel, con nombre, fecha UTC de emisión, código aleatorio, cantidad de ejercicios y conceptos del programa. Reiniciar ejercicios, cambiar de nombre o agregar contenido no altera constancias emitidas. La descarga `/certificate.php?level=a1` exige sesión y solo entrega certificados propios, incluso sin suscripción vigente. PDF horizontal de una página, con tipografía estándar Windows-1252 (acentos españoles; otros alfabetos se transliteran). No es una firma digital criptográfica ni una acreditación oficial del MCER.

Validación: `python tests/certificates.py` usa una base temporal y cubre emisión, idempotencia, conservación, acceso por alumno y descarga PDF. Si está instalado PyMuPDF, también analiza y renderiza el archivo.

## Profesor de conversación con IA · piloto

Nueva página `/profesor.php`, separada del diccionario existente en `/tutor.php`. Administración en `/admin/tutor.php`: presupuesto USD, límites, precio final ARS con impuestos incluidos (pendiente), comprobantes y saldos registrados. Publicación sin activar IA, venta ni consumo pago. Ver [configuración y límites](docs/PILOTO-IA.md).
