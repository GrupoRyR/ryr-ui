# Investigación ronda 3: páginas para terceros, carga de archivos y correos HTML

Fecha: 2026-12-04. Alcance: estándar front end de apps internas (Laravel 13 + Livewire 4, estilo vidrio, dos marcas, tema claro/oscuro, almacenamiento en Cloudflare R2).
Convención: cada regla lleva su fuente. `[criterio]` = recomendación propia derivada de las fuentes, sin fuente directa. `[no verificado]` = no se pudo confirmar en fuente primaria.

---

## 1. Páginas compartidas con terceros por enlace

### 1.1 Reglas

1. **Vista pública de solo lectura, mínima.** Mostrar solo estado, fecha del último cambio, número de solicitud, valor y el siguiente paso esperado del tercero. Ocultar: nombres y correos de aprobadores internos, comentarios internos, centros de costo, cuentas bancarias completas (mostrar solo los últimos 4 dígitos), historial completo y menú de la app. `[criterio]`
2. **Marca: la de la empresa emisora, no neutra.** El proveedor debe reconocer quién le escribe (logo y color de SGX o SDC según la solicitud), pero sin la navegación interna ni el selector de empresa. Pie con razón social y un contacto oficial. Reduce la sospecha de phishing. `[criterio]`
3. **Enlace firmado con vencimiento.** Usar `URL::temporarySignedRoute('pagos.publico', now()->plus(days: 7), ['token' => ...])` y el middleware `signed`; si la firma no es válida Laravel responde 403. La firma cubre solo ruta y query string: leer los valores firmados con `$request->query()`, nunca con `input()`. https://laravel.com/docs/13.x/urls#signed-urls
4. **Revocación: la firma de Laravel no se puede revocar.** Un enlace firmado vale hasta que vence. Para poder revocar, firmar un identificador opaco de una tabla `enlaces_compartidos` (token aleatorio, `expira_en`, `revocado_en`, `ultimo_acceso`) y validar esa fila además de la firma. `[criterio, basado en el comportamiento descrito en la doc de Laravel]` https://laravel.com/docs/13.x/urls#signed-urls
5. **Página de enlace vencido o sin permiso propia, no el 403 genérico.** Laravel permite renderizar una vista para `InvalidSignatureException` en `bootstrap/app.php` (`response()->view('errors.link-expired', status: 403)`). https://laravel.com/docs/13.x/urls#responding-to-invalid-signed-routes
6. **Texto de esa página.** Decir qué pasó en lenguaje simple ("Este enlace venció el 12 de diciembre"), sin culpar y con una salida concreta: botón "Pedir un enlace nuevo" (envía aviso al responsable interno) y el contacto. NN/g: explicar el problema, dar consejo constructivo, no culpar, evitar "inválido". https://www.nngroup.com/articles/error-message-guidelines/
7. **Distinguir tres casos** con mensajes distintos: vencido (ofrecer pedir uno nuevo), revocado (contactar al emisor) y solicitud cerrada (mostrar el estado final si la política lo permite). `[criterio]`
8. **Nada personal en la URL.** Ni cédula, NIT, correo ni nombre en ruta o query string: termina en historial, logs, Referer y herramientas de monitoreo; HTTPS no lo evita. Usar un token opaco. https://owasp.org/www-community/vulnerabilities/Information_exposure_through_query_strings_in_url · https://cwe.mitre.org/data/definitions/598.html
9. **`Referrer-Policy: no-referrer` en las rutas públicas con token** (o `<meta name="referrer" content="no-referrer">`), para que el token no viaje a terceros al cargar recursos o seguir enlaces. El valor por defecto del navegador es `strict-origin-when-cross-origin`, que ya recorta a origen en peticiones cruzadas, pero `no-referrer` elimina incluso eso. https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Referrer-Policy
10. **Limitar peticiones** a la ruta pública (`RateLimiter::for('enlaces-publicos', fn ($r) => Limit::perMinute(30)->by($r->ip()))` y `throttle:enlaces-publicos`). Responde 429. https://laravel.com/docs/13.x/routing#rate-limiting
11. **No indexar.** `X-Robots-Tag: noindex, nofollow` en la respuesta (sirve también para PDF) o `<meta name="robots" content="noindex">`. No bloquear esas rutas en robots.txt: si el rastreador no puede entrar, no ve el noindex. https://developers.google.com/search/docs/crawling-indexing/block-indexing
12. **Vista previa del enlace (Open Graph) genérica, sin datos de la solicitud.** WhatsApp, Teams y Outlook descargan la página desde sus servidores para armar la tarjeta; si `og:title` lleva valor o nombre del proveedor, ese dato sale hacia Meta o Microsoft. Usar título fijo ("Estado de su solicitud de pago · Segurex"), descripción fija e imagen de marca. `[criterio]`
13. **Etiquetas mínimas:** `og:title`, `og:type`, `og:image` (URL absoluta), `og:url`, más `og:description`, `og:site_name`, `og:locale=es_CO`, `og:image:width`, `og:image:height`, `og:image:alt`. https://ogp.me/
14. **Requisitos de WhatsApp:** `og:title` y `og:description` no vacíos dentro de `<head>`; `og:image` absoluta, menor a 600 KB, mínimo 300 px de ancho, relación ancho/alto de 4:1 o menos; el `<head>` debe estar dentro de los primeros 300 KB del HTML; `og:url` sin variables de sesión ni parámetros que identifiquen al usuario. Meta advierte que la vista previa no está garantizada. https://developers.facebook.com/documentation/business-messaging/whatsapp/link-previews/
15. **Teams:** en móvil solo despliega vista previa de enlaces que no exigen autenticación; las etiquetas deben venir en el HTML inicial, no inyectadas por JS. No hay especificación oficial de tamaño de `og:image` para sitios. https://learn.microsoft.com/en-za/MicrosoftTeams/platform/messaging-extensions/how-to/link-unfurling `[tamaño no verificado]`
16. **Imprimir y PDF.** Hoja `@media print` que: quita fondo animado, `backdrop-filter`, sombras y transparencias (`backdrop-filter: none; background: #fff`); oculta navegación, botones y pie interactivo; fuerza texto negro sobre blanco; muestra URLs de enlaces importantes. `[criterio]` El navegador puede eliminar fondos al imprimir (`print-color-adjust: economy` por defecto); usar `print-color-adjust: exact` solo donde el color tenga significado (chip de estado). https://developer.mozilla.org/en-US/docs/Web/CSS/print-color-adjust
17. **`@page`** para tamaño y márgenes: `@page { size: letter; margin: 18mm 16mm; }` (Baseline 2024). https://developer.mozilla.org/en-US/docs/Web/CSS/@page
18. **Encabezado y pie por página** con cajas de margen (`@bottom-right { content: "Página " counter(page) " de " counter(pages); }`): Chrome 131+; soporte en Firefox y Safari no confirmado. https://developer.chrome.com/blog/print-margins `[Firefox/Safari no verificado]`
19. **PDF en servidor:** spatie/laravel-pdf v2 tiene controladores Browsershot (Chromium + Node), Gotenberg, Cloudflare (API Browser Run, sin Chrome local), WeasyPrint, DOMPDF (solo CSS 2.1 y algo de CSS3) y Chrome. En hosting compartido sin Node/Chrome, DOMPDF o Cloudflare; DOMPDF no renderiza vidrio ni flex/grid modernos, así que la plantilla PDF debe ser plana. https://spatie.be/docs/laravel-pdf/v2/introduction

### 1.2 Valores por defecto recomendados
- Vigencia del enlace: 7 días para estado de pago; máximo 30. `[criterio]`
- Límite: 30 peticiones/min por IP en rutas públicas. `[criterio]`
- Imagen OG: 1200 × 630 px, JPEG o PNG, menor a 300 KB (holgura sobre el límite oficial de 600 KB de WhatsApp). `[1200×630 es convención, no requisito oficial]`
- `og:description` ≤ 80 caracteres (WhatsApp muestra 1–2 líneas). https://developers.facebook.com/documentation/business-messaging/whatsapp/link-previews/
- Página: carta (Colombia usa carta en oficina), márgenes 16–20 mm. `[criterio]`

### 1.3 Errores frecuentes
- Usar enlaces de **un solo uso**: Microsoft Defender Safe Links abre el enlace para analizarlo y lo "consume" antes que el destinatario (reportes de comunidad, sin documento oficial que lo trate). Preferir enlaces reutilizables hasta su vencimiento. https://techcommunity.microsoft.com/discussions/microsoftdefenderforoffice365/possible-major-problem-with-ms-defender-scanningclicking-links/3874918 · https://learn.microsoft.com/en-us/defender-office-365/safe-links-about
- Poner `noindex` y además bloquear en robots.txt (el noindex no se lee).
- Mostrar el 403 genérico de Laravel a un proveedor.
- Imprimir con `backdrop-filter` activo: el resultado varía por motor; los navegadores ya difieren en cómo pintan el desenfoque en pantalla. https://web.dev/articles/backdrop-filter `[comportamiento exacto en impresión no verificado]`

---

## 2. Experiencia de carga de archivos

### 2.1 Reglas

1. **Tres vías de entrada:** zona de arrastre visible, botón "Elegir archivos" y, en móvil, botón "Tomar foto". El arrastre nunca es la única vía; el botón es la alternativa de teclado. https://www.nngroup.com/articles/drag-drop/ · https://design-system.service.gov.uk/components/file-upload/
2. **Zona de arrastre grande, siempre visible y que reaccione** al pasar un archivo por encima (resaltado, borde). GOV.UK la adoptó en su componente mejorado (marzo 2025) y añadió `multiple` en octubre 2025. https://design-system.service.gov.uk/components/file-upload/
3. **`accept` restringe el selector:** `accept="image/jpeg,image/png,image/webp,image/heic,application/pdf"`. Es solo una ayuda; validar igual en servidor. `[criterio]`
4. **`capture="environment"` solo en el botón "Tomar foto"**, nunca en el de "Elegir archivos": en Android, `capture` lleva directo a la cámara y quita la opción de elegir una foto existente. En iOS el selector sigue ofreciendo cámara y galería. https://web.dev/articles/media-capturing-images · https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Attributes/capture `[comportamiento por versión de Android no verificado: probar en equipos reales]`
5. **iOS con cámara y `multiple`:** reportan que cada foto nueva reemplaza la anterior en vez de sumarse. Acumular en el componente (array) en lugar de depender de la selección del input. https://developer.apple.com/forums/thread/826732 `[reporte de foro]`
6. **Lista por archivo** con miniatura, nombre, tamaño, barra de progreso, estado (en cola, subiendo, listo, error) y acciones Cancelar, Reintentar y Quitar. `[criterio]`
7. **Livewire 4:** trait `WithFileUploads` + `wire:model`; `multiple` con propiedad array y validación `'fotos.*' => ...`. Eventos en el input: `livewire-upload-start`, `livewire-upload-progress` (`event.detail.progress` 1–100), `livewire-upload-finish`, `livewire-upload-error`, `livewire-upload-cancel`. Cancelar con `$cancelUpload('foto')`. API JS: `uploadMultiple()`, `removeUpload()`. https://livewire.laravel.com/docs/4.x/uploads
8. **Livewire: carga temporal.** Regla global por defecto `file|max:12288` (12 MB), directorio `livewire-tmp`, middleware con throttle; se cambia en `config/livewire.php` → `temporary_file_upload`. Vista previa con `temporaryUrl()` solo para imágenes. La doc no trae arrastre nativo: se arma con Alpine sobre el input. https://livewire.laravel.com/docs/4.x/uploads
9. **Carga directa a R2 con Livewire:** `LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK=<disco s3 apuntando a R2>`; el archivo va del navegador al bucket (URL firmada) sin pasar por el servidor. Configurar limpieza de `livewire-tmp/` a 24 h: el comando `livewire:configure-s3-upload-cleanup` está pensado para S3; en R2 crear la regla de ciclo de vida a mano. https://livewire.laravel.com/docs/4.x/uploads `[compatibilidad del comando con R2 no verificada]`
10. **URL prefirmada de R2:** solo GET, HEAD, PUT y DELETE (POST de formulario no); vigencia de 1 s a 7 días; debe usar el dominio de la API S3 (`<ACCOUNT_ID>.r2.cloudflarestorage.com`), no un dominio propio; si se firma `Content-Type`, el navegador debe enviar exactamente el mismo o hay 403 `SignatureDoesNotMatch`. Tratar la URL como credencial. https://developers.cloudflare.com/r2/api/s3/presigned-urls/
11. **CORS en el bucket** para subir desde el navegador: `AllowedOrigins` con el origen exacto de la app, `AllowedMethods: ["PUT"]` (más `GET` si se previsualiza desde R2), `AllowedHeaders: ["Content-Type"]` y todo encabezado que se envíe, `ExposeHeaders: ["ETag"]`, `MaxAgeSeconds: 3600`. Un comodín por origen; puertos sin comodín; cambios tardan hasta 30 s. Una URL vencida devuelve 403 `ExpiredRequest` **sin encabezados CORS**: en el navegador parece un error de CORS. https://developers.cloudflare.com/r2/buckets/cors/
12. **Límites R2:** PUT de una parte hasta 5 GiB; objeto hasta ~5 TiB; multiparte con partes de 5 MiB mínimo (salvo la última) a 5 GiB, todas iguales salvo la última, máximo 10 000 partes; cargas multiparte incompletas se abortan a los 7 días por defecto; clave de objeto hasta 1024 bytes; metadatos 8192 bytes. Para fotos de recibo (< 1 MB tras comprimir) basta PUT simple. https://developers.cloudflare.com/r2/platform/limits/ · https://developers.cloudflare.com/r2/objects/multipart-objects/
13. **Compresión en el navegador antes de subir (fotos de recibos):** `createImageBitmap(file)` respeta la orientación EXIF por defecto (`imageOrientation: "from-image"`) y es Baseline desde 2021; dibujar en canvas reducido y exportar con `toBlob('image/jpeg', 0.8)`. `OffscreenCanvas.convertToBlob({type, quality})` permite hacerlo en un Worker (Baseline desde marzo 2023). https://developer.mozilla.org/en-US/docs/Web/API/Window/createImageBitmap · https://developer.mozilla.org/en-US/docs/Web/API/OffscreenCanvas/convertToBlob
14. **Exportar en JPEG, no en WebP.** Safari (macOS e iOS) no codifica WebP desde canvas y `toBlob` cae en silencio a PNG, que pesa más que el original. Si se pide WebP, revisar `blob.type`. https://caniuse.com/mdn-api_htmlcanvaselement_toblob_type_parameter_webp · https://developer.mozilla.org/en-US/docs/Web/API/HTMLCanvasElement/toBlob
15. **No comprimir PDF ni imágenes ya pequeñas** (menos de ~500 KB o lado mayor ≤ 2000 px): subirlas tal cual. Conservar el original si la política contable exige el archivo fuente. `[criterio]`
16. **HEIC de iPhone:** el selector de iOS suele entregar JPEG al navegador, pero no siempre. Aceptar HEIC en servidor o convertirlo; si el navegador no lo puede decodificar, subir sin comprimir. `[no verificado]`
17. **Mensajes de error específicos por caso** (plantillas GOV.UK, en español): "Seleccione un archivo", "El archivo debe ser JPG, PNG o PDF", "El archivo debe pesar menos de 10 MB", "El archivo está vacío", "El archivo está protegido con contraseña", "No se pudo subir el archivo. Inténtelo de nuevo", "Puede subir hasta 10 archivos a la vez". Mostrar el error junto al archivo, no en un aviso global. https://design-system.service.gov.uk/components/file-upload/ · https://www.nngroup.com/articles/error-message-guidelines/
18. **Anunciar los límites antes**, debajo de la zona: tipos, tamaño máximo y cantidad. `[criterio]`
19. **Vista previa:** imágenes con `URL.createObjectURL(file)` en el cliente (revocar al quitar); PDF con ícono, nombre y número de páginas, o `<iframe>`/`<embed>` del objeto solo en la vista de detalle. Livewire `temporaryUrl()` solo previsualiza imágenes. https://livewire.laravel.com/docs/4.x/uploads
20. **Accesibilidad:** la zona de arrastre envuelve un `<input type="file">` real con `<label>`; foco visible; los atributos `accept`, `capture`, `multiple` y `name` se quedan en el input. No usar `required` (los lectores no lo anuncian en el componente mejorado de GOV.UK). https://design-system.service.gov.uk/components/file-upload/
21. **Progreso anunciado con moderación:** una región `aria-live="polite"` (o `role="status"`) que ya exista en el DOM y anuncie hitos ("Subiendo 3 de 5", "Recibo 2 subido", "Error en recibo 4"), no cada 1 %. `assertive` solo para errores que bloquean. La barra visual usa `<progress>` o `role="progressbar"` con `aria-valuenow`. https://developer.mozilla.org/en-US/docs/Web/Accessibility/ARIA/Reference/Attributes/aria-live
22. **Botones de la lista (Cancelar, Quitar, Reintentar) de al menos 24 × 24 px** (WCAG 2.2 AA 2.5.8); 44 × 44 px en móvil para acciones principales (2.5.5). https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html

### 2.2 Valores por defecto recomendados (SGX Gastos y similares)
- Lado mayor: 1600 px (2000 px si los recibos son largos o de letra pequeña). `[criterio]`
- JPEG calidad 0.8. `[criterio]`
- Tamaño máximo aceptado en origen: 20 MB por foto, 10 MB por PDF; máximo 10 archivos por carga. `[criterio]`
- Regla Livewire: `file|mimes:jpg,jpeg,png,webp,heic,pdf|max:10240`.
- Subidas en paralelo: 3. `[criterio]`
- URL prefirmada de PUT: 10–15 min. `[criterio]`
- Ahorro esperado: una foto de 12 MP (3–5 MB) reducida a 1600 px en JPEG 0.8 suele quedar entre 200 y 500 KB. `[no verificado: no se encontró medición publicada; medir con 50 recibos reales]`. Con ~1800 fotos/mes, eso son ~0,5–0,9 GB/mes en vez de ~5–9 GB. `[estimado]`

### 2.3 Errores frecuentes
- `capture` en el único input: en Android el usuario no puede adjuntar una foto que ya tomó.
- Pedir WebP en Safari y subir PNG sin darse cuenta.
- Firmar `Content-Type` y que el navegador mande otro (403).
- Confundir URL vencida con fallo de CORS.
- Validar solo en cliente; `accept` no es control de seguridad.
- Anunciar cada porcentaje en `aria-live`: satura al lector de pantalla.
- Olvidar la limpieza de `livewire-tmp/` en el bucket: crece sin fin.

---

## 3. Plantillas de correo HTML

### 3.1 Reglas

1. **Diseño con tablas, 600 px, híbrido/fluido.** Contenedor con `width:100%; max-width:600px`; para Outlook de escritorio (motor Word, ignora `max-width`) envolver en "ghost tables" de ancho fijo dentro de comentarios `<!--[if mso]>`. Una columna basta para correos transaccionales. https://www.litmus.com/blog/understanding-responsive-and-hybrid-email-design/ · https://www.emailonacid.com/blog/article/email-development/using-ghost-columns-to-fix-alignment-problems-in-outlook/
2. **Estilos en línea**, con un `<style>` en `<head>` solo para mejoras (modo oscuro, móvil). Las Markdown mailables de Laravel ya convierten el CSS del tema a estilos en línea. https://laravel.com/docs/13.x/mail#customizing-the-components
3. **¿Sigue haciendo falta el código para Outlook clásico?** Sí, al menos hasta 2027. Office 2016/2019 (incluido Outlook) perdieron soporte el 14 de octubre de 2025, pero Outlook clásico de Microsoft 365 sigue soportado al menos hasta 2029 y usa el motor de Word; el Outlook nuevo usa motor web. https://techcommunity.microsoft.com/blog/officeeos/office-20162019-support-ends-today-prepare-for-office-ltsc-2021-end-of-support/4461272 · https://reallygoodemails.com/school/blog/classic-vs-new-outlook-rendering-changes
4. **Botón:** técnica de padding en la celda + enlace con borde/padding, con relleno condicional para Outlook (la que usa Litmus): todo el botón es clicable y no exige VML; en Outlook las esquinas salen rectas. VML solo si las esquinas redondeadas en Outlook son obligatorias (más mantenimiento y algunos ESP no rastrean el enlace VML). Nunca botón como imagen. https://www.litmus.com/blog/a-guide-to-bulletproof-buttons-in-email-design
5. **Tamaño del botón:** mínimo 44 px de alto y ancho completo en móvil para la acción principal; nunca menos de 24 × 24 px (WCAG 2.5.8). https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html
6. **Modo oscuro, tres comportamientos** (Litmus, febrero 2025): sin cambio (Apple Mail si no se declara soporte, Gmail web), inversión parcial (Outlook.com, Outlook iOS/Android, Gmail Android: aclara lo claro y deja lo oscuro) e inversión total (Gmail iOS, Outlook Windows de Office 365/2021, Windows Mail). https://www.litmus.com/blog/the-ultimate-guide-to-dark-mode-for-email-marketers
7. **Declarar soporte:** `<meta name="color-scheme" content="light dark">` y `<meta name="supported-color-schemes" content="light dark">` más `:root { color-scheme: light dark; }`. Apple Mail las necesita para aplicar `@media (prefers-color-scheme: dark)`. https://www.litmus.com/blog/the-ultimate-guide-to-dark-mode-for-email-marketers · https://www.caniemail.com/features/html-meta-color-scheme/
8. **`@media (prefers-color-scheme: dark)`** funciona en Apple Mail (macOS, iOS) y parcialmente en Outlook para Mac; **no** en Gmail (ninguna versión) ni en Outlook Windows clásico. https://www.litmus.com/blog/the-ultimate-guide-to-dark-mode-for-email-marketers · https://www.caniemail.com/features/css-at-media-prefers-color-scheme/ (caniemail probado por última vez en marzo 2023)
9. **Outlook.com y apps de Outlook:** al pasar a oscuro añaden `data-ogsc`, `data-ogac`, `data-ogsb`, `data-ogab`; duplicar las reglas oscuras con el prefijo `[data-ogsc]` / `[data-ogsb]` sirve, por ejemplo, para cambiar el logo. El Outlook nuevo de Windows usa motor web, pero su soporte de `prefers-color-scheme` no está documentado. https://www.caniemail.com/features/css-at-media-prefers-color-scheme/ `[Outlook nuevo no verificado]`
10. **Gmail no se controla:** diseñar para que sobreviva a la inversión. Colores de marca medios (ni muy claros ni muy oscuros), evitar blanco puro sobre negro puro, contraste AA como mínimo. Naranja #C6531C y azul #0B5FA5 son tonos medios: probar el contraste en ambos fondos. https://www.litmus.com/blog/the-ultimate-guide-to-dark-mode-for-email-marketers
11. **Logo:** PNG transparente con contorno o halo sutil para que se lea sobre fondo claro y oscuro; o dos logos (`.logo-claro` / `.logo-oscuro`) intercambiados con `prefers-color-scheme` y `[data-ogsc]`; o el logo sobre una "placa" de color propio con padding. La placa es lo más robusto en Gmail. https://www.litmus.com/blog/the-ultimate-guide-to-dark-mode-for-email-marketers
12. **Outlook Office 365 en oscuro** invierte el fondo de la celda pero no el `fill` VML: si se usa VML, el botón puede quedar mal; Litmus sugiere fondo RGBA en el enlace. https://www.litmus.com/blog/a-guide-to-bulletproof-buttons-in-email-design
13. **Parte de texto plano siempre.** Laravel: `new Content(view: 'mail.x', text: 'mail.x-text')`; las Markdown mailables generan la parte de texto automáticamente. https://laravel.com/docs/13.x/mail#plain-text-emails
14. **Preheader** (texto de vista previa) de menos de 90 caracteres, con lo esencial al inicio; en un `<div>` oculto justo después de `<body>`. Rellenar con espacios invisibles (`&zwnj;&nbsp;` repetidos) para que no se cuele el texto del cuerpo. https://www.litmus.com/blog/the-ultimate-guide-to-preview-text-support `[el relleno &zwnj;&nbsp; no está en esa página: práctica común, no verificada]`
15. **Accesibilidad:** `<html lang="es">` (y `dir="ltr"`); `<title>` con el asunto; `role="presentation"` en **todas** las tablas de maquetación, también las anidadas; tablas de datos sin ese rol y con `<th>`; `alt` en toda imagen (`alt=""` en decorativas); encabezados reales (`<h1>`, `<h2>`); enlaces con texto que diga a dónde llevan. Según el Email Markup Consortium (2025), 86 % de las tablas de maquetación no tienen `role="presentation"` y ~97 % de los correos no tienen `lang`. https://stripo.email/blog/master-accessible-email-code-key-elements-that-make-emails-usable-for-all/ · https://email.digital.nsw.gov.au/
16. **Tipografía:** cuerpo 16 px, mínimo 14 px para texto secundario, interlineado 1.5, Arial/Helvetica (la marca ya usa Helvetica/Arial). `[criterio: convención del sector, sin fuente primaria encontrada]`
17. **Peso total del HTML < 102 KB:** Gmail corta el mensaje ("Mensaje recortado") y oculta lo que sigue. https://shkspr.mobi/blog/2019/05/102kb-ought-to-be-enough-for-any-email/ · https://help.activecampaign.com/hc/en-us/articles/115001060524
18. **Laravel Markdown mailable vs Blade propio:** Markdown da componentes (`button` con colores `primary|success|error`, `panel`, `table`), tema CSS en `resources/views/vendor/mail/html/themes`, `$theme` por mailable, texto plano automático; pero no trae modo oscuro ni VML. Para dos marcas basta publicar los componentes (`vendor:publish --tag=laravel-mail`) y crear dos temas (`sgx.css`, `sdc.css`) con `$theme` según la empresa. Escapar Markdown de datos del usuario con `Markdown::withSecuredEncoding()`. Vista previa devolviendo la mailable desde una ruta. https://laravel.com/docs/13.x/mail#markdown-mailables `[criterio para la decisión]`
19. **MJML o Maizzle** solo si se requieren plantillas complejas: MJML compila `<mj-section>`/`<mj-column>` a HTML responsivo de 600 px, pero su `mj-button` no es clicable completo en todos los clientes. Maizzle 6 (Vue + Tailwind, plugin de Vite, compatible con Laravel) inyecta estilos en línea y respaldos de Outlook. Ambos añaden paso de compilación con Node. https://documentation.mjml.io/ · https://maizzle.com/docs/introduction
20. **Enviar en cola y en español:** `ShouldQueue`, `->afterCommit()` para no notificar algo que se revierte, `->locale('es')`. https://laravel.com/docs/13.x/mail#queueing-mail

### 3.2 Estructura de los correos transaccionales `[criterio]`
Todos: preheader → logo de la empresa (SGX o SDC) → título que dice el estado → resumen en tabla de datos (n.º, proveedor, valor, fecha) → una sola acción principal → texto de ayuda → pie con razón social y por qué recibe el correo. Asunto con el n.º de solicitud y el estado.

| Correo | Asunto (ejemplo) | Título | Acción principal |
|---|---|---|---|
| Pendiente de aprobación | "Solicitud de pago SP-1042 pendiente de su aprobación" | "Tiene una solicitud por aprobar" | "Revisar y aprobar" (abre la app, exige sesión) |
| Aprobada | "Solicitud SP-1042 aprobada" | "Su solicitud fue aprobada" + quién y cuándo | "Ver solicitud" |
| Devuelta con motivo | "Solicitud SP-1042 devuelta: falta soporte" | "Su solicitud fue devuelta" + motivo citado en un panel | "Corregir solicitud" |
| Enlace para tercero | "Segurex: estado de su solicitud de pago" | "Consulte el estado de su pago" | "Ver estado" (enlace firmado) + "Este enlace vence el 11 de diciembre de 2026" |

- El correo al tercero no lleva montos ni datos bancarios en el cuerpo: solo el enlace y la fecha de vencimiento. `[criterio]`
- Los botones de aprobar no aprueban con un clic directo desde el correo: llevan a la app, porque Safe Links y otros escáneres abren los enlaces (ver 1.3). `[criterio]`

### 3.3 Valores por defecto recomendados
- Ancho 600 px; padding lateral 24 px (16 px en móvil). `[criterio]`
- Botón: 44–48 px de alto, padding 12 × 24 px, radio 8 px (recto en Outlook clásico). `[criterio]`
- Preheader < 90 caracteres. https://www.litmus.com/blog/the-ultimate-guide-to-preview-text-support
- HTML < 102 KB.
- Logo PNG a 2× (por ejemplo 320 × 80 mostrado a 160 × 40) con `width` y `height` en atributos. `[criterio]`

### 3.4 Errores frecuentes
- Confiar en `prefers-color-scheme` para Gmail: no lo soporta.
- Logo negro transparente: desaparece en Gmail iOS invertido.
- Botones como imagen: se pierden con imágenes bloqueadas y no los leen los lectores de pantalla.
- Olvidar la parte de texto plano en Blade propio.
- Sangrías en plantillas Markdown de Laravel: se renderizan como bloque de código. https://laravel.com/docs/13.x/mail#markdown-mailables
- Copiar el estilo de vidrio al correo: `backdrop-filter` y transparencias no tienen soporte útil en correo; usar colores sólidos. `[criterio]`

---

## Pendientes de verificar
1. Ahorro real de la compresión con fotos de recibos de SGX (medir con muestra real).
2. Soporte de `prefers-color-scheme` y `[data-ogsc]` en Outlook nuevo de Windows (probar en Litmus o Email on Acid).
3. Si `livewire:configure-s3-upload-cleanup` funciona contra R2 o hay que crear la regla de ciclo de vida a mano.
4. Comportamiento de `capture` en Android 14/15 con Chrome actual.
5. Tamaño de `og:image` que acepta Teams para sitios (no hay documento oficial).
6. Cajas de margen `@page` en Firefox y Safari.
