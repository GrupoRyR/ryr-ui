# Front end definitivo: investigación y galería

Fecha: 2026-12-04. La lleva Arquitectura e integración. Es la decisión D2 de `decisiones/20261203-stack-estandar.md`.

Pedido del usuario: «Quiero que busques en la web habilidades y consejos de front end, experiencia de ususario y todo lo relacionado y creemos una definitiva. Creame varios componentes, pantallas etc, para revisar. y escoger la mejor. Importante, liquid glass, efecto vidrio o ventana y todo eso bien moderno. animaciónes etc.»

## La galería

Abre `index.html` en Chrome o Edge. La refracción real de la dirección B solo se ve en navegadores Chromium.

La barra de arriba cambia, sin recargar:
- la dirección: A, B o C;
- la empresa: Segurex, SDC o Neutral;
- el tema: claro u oscuro;
- el movimiento;
- la transparencia;
- «Multiempresa», que muestra u oculta el selector de empresa de la app.

Las nueve pantallas son las mismas en las tres direcciones:

| Pantalla | Qué muestra |
|---|---|
| Tablero | Indicadores que cuentan al entrar, gráfico de barras con detalle al pasar el puntero y vista en tabla, lista de lo que vence hoy |
| Solicitudes | Tabla con encabezado fijo, filtros, búsqueda, selección por fila, barra flotante de acciones y estado vacío. El detalle de la fila tiene «Compartir enlace» |
| Nueva solicitud | Formulario que valida al enviar, con resumen de errores arriba y error junto al campo, subida de soportes y ruta de aprobación |
| Componentes | Botones, campos, interruptor, control segmentado, filtros, estados con ícono y palabra, avisos, progreso, diálogo, menú, avisos flotantes, paleta de comandos (Ctrl K), subida de archivos, carga y estado vacío |
| Terceros | Página pública de solo lectura que abre un proveedor desde un enlace, con sus cuatro estados, impresión, vista previa del enlace y diálogo para compartirlo |
| Correos | Cuatro correos transaccionales en HTML apto para correo, con el estilo de la página (membrete con foto, marco y tarjeta), vista clara, oscura e invertida, ancho de escritorio y de celular, y texto plano |
| Cartera | Componentes para Gestor de Cartera (sexta ronda): soportes con visor, compromiso de pago con campo de pesos y progreso del envío de cobro |
| Contabilidad | Componentes para Gestor de Contabilidad (séptima ronda): bandeja de aprobación cuyas filas abren el panel lateral con el detalle, el soporte y la línea de tiempo |
| Inicio de sesión | Con la foto, el velo, el logo y el botón de la empresa elegida, y un pie con razón social, ayuda y versión. Neutral solo para portales que comparten las dos empresas |

En el celular, Terceros, Correos, Cartera y Contabilidad se abren desde la hoja «Ajustes», como «Inicio de sesión».

| Dirección | De dónde sale | Idea |
|---|---|---|
| A · Ventana | Pedidos (borrador `glass-segurex` 2.0) | Contenedores de vidrio claro. El texto va siempre sobre un respaldo esmerilado. Un solo naranja plano por pantalla. |
| B · Líquido | Propuesta nueva, basada en Liquid Glass de Apple (WWDC 2025) | El contenido va en paneles esmerilados densos. Solo los controles que flotan son vidrio líquido: refracción con lente SVG, borde especular fijo, brillo breve donde se toca, indicador con resorte y pulsación que se comprime un 3 %. |
| C · Cristal | SDC (`sydc-marca` 1.0) | Vidrio oscuro tintado en los dos temas, con aro blanco fino. |

## Ajustes pedidos por el usuario

- 2026-12-04, «en derivados cuando se pone oscuro deberia tomar el azul»: en el tema oscuro, SDC lleva velo azul marino y vidrio tintado de azul en las tres direcciones. Cristal lo lleva siempre.
- 2026-12-04, «en segurex ponerle mate al velo», corregido con «solo dejalo en el velo, y haz lo mismo con derivados, pero en modo claro»:
  - El mate va solo en el velo: grano fino y un lavado suave, con la foto apenas menos saturada.
  - La foto ya no se desenfoca, así que el vidrio de los componentes sigue mostrando el fondo con detalle.
  - Segurex lo lleva en los dos temas; SDC solo en el tema claro.

- 2026-12-04, «escojo liquido, pero me gusta algo de ventana que le sale alrededor del componente ejemplo en el formulario»: la B lleva ahora el **marco de Ventana**, que se prende y apaga con el interruptor «Marco».
  - El marco es el único vidrio del componente: tinte claro, lente en Chromium y borde especular.
  - Adentro, el contenido va en una superficie densa sin filtro propio. Nunca hay vidrio sobre vidrio, y cada componente sigue con una sola capa de desenfoque.
  - En el marco no va texto.
  - Las esquinas son concéntricas: el marco 22 px y el interior 14 px.
  - Con la transparencia reducida, el marco se vuelve sólido con una línea.
  - Está en los paneles (formulario, indicadores, gráfico, tabla, componentes, inicio de sesión), el diálogo y la paleta de comandos. Los controles flotantes (barras, botones, avisos) siguen siendo vidrio líquido sin marco.

- 2026-12-04, «si me gusta, y ponle mas colores de las empresas, por ejemplo cuando se elige el modulo que sea naranja o azul depende de la empresa»:
  - En la B, la opción elegida del menú y de todos los controles segmentados es una píldora del color de la empresa con texto blanco: naranja de botón `#C6531C` (4,51:1) o azul `#0B5FA5` (6,57:1).
  - El marco de vidrio queda sin tinte de empresa. El usuario lo probó y lo descartó: «solo te pedi a los componentes el color como al seleccionador de modulos y eso no a los marcos, segurex se ve muy naranjoso ya».
  - Corrección encontrada al medir: el brillo que aclaraba la parte de arriba de los botones principales dejaba el blanco sobre naranja en 3,6:1. Ahora el degradado solo oscurece hacia abajo, y el brillo va en la línea del borde.
- 2026-12-04, «bajale un poquito al brillo en modo claro solo al velo, osea el fondo que es la foto se ve muy brillante para los ojos»: en el tema claro de la B, el velo pasó de un lavado casi blanco a un gris medio (`rgb(120 120 118 / .30)` → `rgb(110 110 108 / .42)`) y el lavado mate se oscureció. Los componentes no cambian.

## Lo que dice la investigación (resumen)

Fuentes principales:
- Apple, WWDC 2025 sesión 219 «Meet Liquid Glass»: https://developer.apple.com/videos/play/wwdc2025/219/
- web.dev: View Transitions en Baseline, https://web.dev/blog/same-document-view-transitions-are-now-baseline-newly-available
- Chrome: animar entrada y salida, https://developer.chrome.com/blog/entry-exit-animations
- Chrome: costo del blur animado, https://developer.chrome.com/blog/animated-blur
- Livewire 4, `wire:transition`: https://livewire.laravel.com/docs/4.x/wire-transition
- NN/g, tablas de datos: https://www.nngroup.com/articles/data-tables/
- NN/g, pantallas de esqueleto: https://www.nngroup.com/articles/skeleton-screens/
- GOV.UK, validación de formularios: https://design-system.service.gov.uk/patterns/validation/
- IBM Carbon, movimiento: https://carbondesignsystem.com/elements/motion/overview/
- Material, tokens de movimiento: https://github.com/material-components/material-components-android/blob/master/docs/theming/Motion.md
- caniuse: `prefers-reduced-transparency` y `@starting-style`

1. **El vidrio va solo en la capa de navegación y en lo que flota** (barra superior, barras de herramientas, menús, diálogos). Tablas, formularios e indicadores van sobre una superficie densa. Nunca se pone vidrio sobre vidrio. Esta es la diferencia de Liquid Glass con el glassmorphism de 2020, y es lo que hace la dirección B.
2. **La refracción** (`backdrop-filter: url(#filtro)` con `feDisplacementMap`) solo se pinta en Chromium. Safari acepta la regla pero no pinta nada, así que `@supports` no sirve para detectarla. Se activa con una clase que pone JavaScript, y en los demás navegadores queda el blur normal.
3. **Accesibilidad.** Apple recibió críticas porque Liquid Glass bajaba el contraste. Hace falta:
   - texto de 4,5:1 medido en el peor píxel;
   - 3:1 en bordes y foco;
   - respaldo sólido sin `backdrop-filter`;
   - `prefers-contrast: more` y `forced-colors`.

   `prefers-reduced-transparency` solo existe en Chrome y Edge, por eso la galería trae un **interruptor propio de transparencia**.
4. **Rendimiento.**
   - El costo del blur crece con el radio y el área.
   - Nunca se anima el blur.
   - Máximo 3 capas con vidrio visibles a la vez.
   - Hay que probar en un Android de gama media.
5. **Movimiento.**
   - Duraciones: micro de 100 a 150 ms, menús y avisos de 200 a 250 ms, diálogos y cambio de vista de 300 a 400 ms, nada de trabajo por encima de 500 ms.
   - Curvas Material: estándar `cubic-bezier(.2,0,0,1)`, entrada `(.05,.7,.1,1)`, salida `(.3,0,.8,.15)`.
   - El resorte con `linear()` solo va en piezas pequeñas (indicador, interruptor).
6. **Herramientas que ya son estándar y sirven con Livewire 4.**
   - View Transitions: `wire:transition` y `wire:transition.navigate` las usan de forma nativa.
   - `@starting-style` con `allow-discrete` para diálogos y menús emergentes.
   - Animaciones ligadas al scroll: solo como adorno.
7. **UX de aplicaciones internas.**
   - Tablas: encabezado fijo, 1 o 2 acciones por fila más un menú, selección con barra de acciones masivas y filtros visibles.
   - Formularios: validar al enviar, con resumen arriba y error junto al campo.
   - Carga: esqueleto solo entre 2 y 10 segundos.
   - Avisos flotantes: `role="status"`, se pausan con el puntero o el foco.
   - Navegación: con muchas secciones, NN/g recomienda un menú lateral.

Lo que no se pudo verificar: el texto literal de la guía «Materials» de Apple y la equivalencia exacta con «M3 Expressive».

## Lo que falta antes de la skill definitiva

- Medir con `medir-vidrio.js` de `sydc-marca` el contraste a través del filtro real, en la dirección que elija el usuario, en las 3 empresas y los 2 temas. La galería usa valores de partida: los de Ventana y Cristal ya estaban medidos, pero los de B no.
- **Hecho el 2026-12-04:** medición en el peor píxel de B con marco (3 empresas, 2 temas, 1280 y 375 px) y ajuste de 6 variables. Las 12 combinaciones pasan. Detalle en [medicion-contraste.md](medicion-contraste.md).
- Probar en un Android de gama media y pasar Lighthouse móvil.
- Escribir la skill: `marca-ryr` 2.0, que reemplace a `glass-segurex`, `sydc-marca` y `liquid-glass-ryr`.

## Diferencias con las reglas de marca-ryr 1.9 que el usuario debe aprobar si elige B

- La pulsación de los botones se aprieta (`scale .96`). Hoy la regla 1.9 prohíbe que un botón se mueva.
- El brillo especular sigue al puntero: es movimiento detrás de la lente, pero solo responde a la mano.

**Resuelto el 2026-12-04.** El usuario delegó el criterio («las que creas necesarias, si puedes buscar nuevas y mejores en la web mejor»). Con `investigacion-skill-2.md`:
- **Pulsación:** queda, como compresión de máximo 3 %: `scale .97` en botones con texto, `.96` solo en botones de ícono de 40 px o más; entra en 80 ms y suelta en 150 ms. Nunca en la barra de vidrio, solo en los botones de adentro. Con movimiento reducido cambia el color en vez de la escala. Regla nueva: un botón nunca cambia de posición.
- **Brillo que sigue al puntero:** se reemplaza. Apple no lo hace (el vidrio se ilumina desde donde se toca) y repintar el vidrio en cada movimiento cuesta en Android de gama media. Queda el borde especular fijo y un brillo de 300 ms, solo de opacidad, donde se pulsa; también funciona en pantallas táctiles.
- La lente SVG es una mejora solo para Chromium.

## Segunda ronda: celular y escritorio

Lo que se agregó a la galería, sobre la dirección B «Líquido» con el marco de Ventana. Las direcciones A y C reciben las funciones sin estilo propio.

**Celular (menos de 700 px o pantalla táctil)**

- Sin desplazamiento horizontal a 375 px en ninguna pantalla ni dirección.
- La barra de la galería queda en una fila: título y botón «Ajustes», que abre una hoja inferior con todos los controles y con «Inicio de sesión».
- Barra de pestañas flotante abajo (Inicio, Solicitudes, Nueva, Componentes), de vidrio líquido, con la opción activa en la píldora de la empresa. Respeta la zona segura (`viewport-fit=cover` y `env(safe-area-inset-bottom)`).
- Objetivos táctiles de 44 px, campos de 16 px (sin zoom en iOS), respuesta visible al tocar en vez del resaltado gris.
- Vidrio más liviano en pantallas táctiles: unos 35 % menos de desenfoque y sin la lente SVG. Falta medirlo con INP en un Android de gama media.
- La tabla de solicitudes pasa a tarjetas cuando su propio ancho baja de 600 px (consulta de contenedor), con los roles ARIA de tabla explícitos.
- El detalle de una fila abre en una hoja inferior con «Cerrar», «Aprobar» y «Devolver»; se cierra con Esc, con el botón atrás de Android y tocando fuera.
- Formulario con `inputmode`, `enterkeyhint` y `autocomplete`, y la barra de enviar fija sobre la barra de pestañas.
- Vibración corta al confirmar en Android, siempre junto al aviso.

**Escritorio**

- Detalle de la fila en un panel lateral no modal de 420 px, con transición del nombre del proveedor al título del panel; el foco entra al panel y vuelve a la fila.
- Flechas, Inicio y Fin dentro de cada grupo de botones y de los filtros (una sola parada con Tab).
- Mayús + clic elige un rango de filas; «Seleccionar todo» muestra el estado parcial.
- Densidad de filas (Compacta, Normal, Cómoda: 32, 40 y 48 px) y menú «Columnas» para ocultar Concepto y Vence, los dos guardados.
- Atajos: `/` busca en Solicitudes, `N` abre una solicitud nueva y `?` muestra la lista. Los atajos de una tecla se pueden apagar y nunca actúan mientras se escribe. La paleta muestra los atajos y usa Ctrl o ⌘ según el equipo.

**En los dos**

- «Aprobar» cambia el estado al momento y el aviso ofrece «Deshacer»; esos avisos no se cierran solos. La confirmación queda solo para anular un pago, que no se puede deshacer.
- Botón de enviar con «Enviando…», indicador de carga, `aria-disabled` y un mensaje para lectores de pantalla, y luego una marca de enviado.
- Duraciones: cambio de pantalla de 300 ms, interruptores de 150 ms, hojas y panel de 280 ms. Con movimiento reducido, todo pasa a un fundido corto.
- `content-visibility: auto` en las filas, para listas largas.

Fuentes principales:

- nngroup.com/articles/bottom-sheet
- nngroup.com/articles/mobile-tables
- developer.apple.com/design/human-interface-guidelines/tab-bars
- w3.org/WAI/ARIA/apg/patterns/toolbar
- w3.org/WAI/WCAG22/Understanding/target-size-minimum
- w3.org/WAI/WCAG21/Understanding/character-key-shortcuts
- developer.chrome.com/docs/css-ui/edge-to-edge
- web.dev/articles/inp
- livewire.laravel.com/docs/4.x/wire-transition

Lo que no se verificó: un iPhone o Android real (se probó en Chrome con la vista de 375 px), el botón atrás de Android, la vibración y el rendimiento del vidrio liviano.

## Tercera ronda: terceros, subida de archivos y correos

Lo que se agregó a la galería, sobre la dirección B «Líquido» con el marco de Ventana. Las reglas, valores por defecto y fuentes están en `ronda3-investigacion.md`. El color de la empresa sigue solo en la opción elegida y en los botones principales.

**Página para terceros (pantalla «Terceros»)**

- Página pública de solo lectura, sin el menú de la app: logo de la empresa emisora (Segurex sobre la franja gris, SDC sobre blanco, Neutral con One), número de solicitud, estado con ícono y palabra, valor, fecha del último cambio, próximo paso del proveedor y solo los últimos 4 dígitos de la cuenta. Pie con razón social y un contacto oficial.
- No muestra aprobadores, centros de costo ni comentarios internos.
- Cuatro estados con su propio mensaje, sin culpar y sin «inválido»: vigente; vencido, con «Pedir un enlace nuevo» y el contacto; revocado, con el contacto del emisor; y cerrada, con el estado final.
- «Descargar PDF o imprimir» abre la impresión del navegador. La hoja de impresión quita el vidrio, la foto, el velo y los controles; deja fondo blanco y texto negro, tamaño carta con márgenes de 18 y 16 mm, y conserva el color solo en el logo y en el estado.
- Vista previa del enlace como sale en WhatsApp o Teams: título y descripción fijos e imagen de 1200 × 630, sin valores ni nombres. Debajo, las etiquetas `<meta>` recomendadas (`og:*`, `twitter:card`, `robots noindex`, `referrer no-referrer`).
- Diálogo «Compartir enlace», desde el detalle de una solicitud o desde la pantalla: vence en 24 h, 7 días o 30 días (7 por defecto), «Copiar enlace» con aviso y «Revocar enlace» que se deshace desde el aviso. El enlace lleva un identificador opaco y la firma de Laravel, sin datos personales.

**Subida de archivos (Nueva solicitud y Componentes)**

- Zona para arrastrar que es un `<input type="file">` real dentro de su etiqueta: se usa con teclado y funciona sin JavaScript. Botón «Elegir archivos» (varios) y, en el celular, «Tomar foto» aparte; solo ese lleva `capture`.
- Tipos, tamaño y cantidad se dicen antes de elegir: PDF, JPG o PNG, hasta 10 MB cada uno y máximo 10 archivos.
- Cada archivo muestra miniatura (o ícono de PDF con vista previa al pulsar «Ver»), nombre, tamaño antes y después de reducir, barra de progreso y las acciones Cancelar, Reintentar y Quitar.
- Las fotos se reducen en el navegador: `createImageBitmap` respeta la orientación EXIF, lado mayor de 1600 px y JPEG al 0,8. No se reducen si ya son livianas, y nunca se exporta WebP.
- Errores con las plantillas de GOV.UK junto al archivo y en el resumen del formulario al enviar: tipo, tamaño, archivo vacío, cantidad, falla al subir y falta de archivo.
- La subida es simulada con temporizadores. En Componentes, «Agregar archivos de ejemplo» trae un caso de cada error y el interruptor «Simular error de red» muestra «Reintentar».
- Un lector de pantalla oye los hitos (agregado, reducido, subido, error), no cada porcentaje. Botones de 44 px en pantallas táctiles.
- Un comentario en el código explica cómo se pasa a Livewire 4 con `WithFileUploads`, los eventos `livewire-upload-*` y el disco temporal en R2 con URL prefirmada.

**Correos (pantalla «Correos»)**

- Cuatro correos desde una sola plantilla: «Por aprobar», «Aprobada», «Devuelta» (con el motivo citado) y «Para terceros» (sin valores ni datos bancarios).
- HTML apto para correo dentro de un `<iframe srcdoc>`, para que el estilo de la galería no se cuele: tablas con `role="presentation"`, estilos en línea, 600 px fluido con tabla fantasma para Outlook, botón de relleno de 50 px de alto, texto de vista previa de menos de 90 caracteres, `lang="es"`, Arial a 16 px y reglas de modo oscuro con `prefers-color-scheme` y `[data-ogsc]`.
- Membrete según la marca: Segurex con la franja gris y el logo blanco; SDC con su logo sobre blanco; Neutral con una franja gris clara y el logo de One. El botón de Segurex usa el naranja de botón `#C6531C`, porque el blanco sobre `#F26522` no llega a 4,5:1.
- Controles: qué correo, vista clara, oscura (Apple Mail) u oscura invertida (Gmail en el celular), ancho de 600 o 375 px, y la pestaña «Texto plano».
- La vista invertida muestra por qué el logo necesita una placa dentro del PNG: el de Segurex y el de One se pierden; el de SDC, que trae fondo blanco, se sigue leyendo.
- Los logos usan rutas relativas `img/...` para que la galería funcione desde el disco; en un correo real van con URL absoluta HTTPS.

Lo que no se verificó:

- El ahorro real de la compresión con fotos de recibos de SGX (hace falta una muestra real).
- El soporte de `prefers-color-scheme` y `[data-ogsc]` en el Outlook nuevo de Windows.
- Si `livewire:configure-s3-upload-cleanup` funciona con R2 o la regla de ciclo de vida se crea a mano.
- El comportamiento de `capture` en Android 14 y 15 con Chrome actual.
- El tamaño de `og:image` que acepta Teams para sitios.
- Las cajas de margen de `@page` en Firefox y Safari.
- Los correos no se probaron en clientes reales ni en Litmus o Email on Acid.
- La impresión no se probó en papel; solo se revisó la vista de impresión de Chromium.
- La vista previa del PDF dentro de la fila no se probó en Safari ni en celulares.

## Cuarta ronda: inicio de sesión por empresa, selector de empresa y correos

Pedidos del usuario del 2026-12-04, sobre la dirección B «Líquido» con el marco de Ventana. El color de la empresa sigue solo en la opción elegida y en los botones principales, nunca en los marcos.

**Inicio de sesión por empresa** («el inicio de la pagina que no sea neutral, hazla a cada empresa la idea es tener el estilo completo de las dos de una vez»)

- La pantalla sigue a la empresa elegida, como las demás: foto, velo y botón principal de la empresa. Ya no se fuerza el neutral.
- Logo: Segurex en color en el tema claro y blanco en el oscuro. SDC en color; en el oscuro va sobre una cápsula blanca, como en el Panel, porque no tiene versión blanca.
- Neutral queda como estaba (logo de One, botón tinta) y se usa solo en portales que comparten las dos empresas. Esto cambia la regla de marca-ryr 1.9, que pedía el inicio de sesión siempre neutral.
- El logo, el título, una línea de valor («Radica, aprueba y sigue los pagos a proveedores en un solo lugar.»), el botón «Entrar con Microsoft» y la ayuda van en la superficie densa dentro del marco. En el marco no va texto.
- Pie en una franja flotante de vidrio líquido: «© 2026» con la razón social (Segurex LATAM S.A.S., Soluciones y Derivados de Colombia S.A.S. o Grupo RYR), los enlaces «Soporte TI», «Aviso de privacidad» y «Estado del servicio», y «Solicitudes de pago · v2.0.0». A 375 px se apila en tres líneas.
- Contraste del pie medido en el peor píxel a través del vidrio real, en las 3 empresas, los 2 temas, a 1280 y 375 px: mínimo 4,74:1 (Neutral claro, versión en `#303237`).

**Selector de empresa en la barra de la app** («Si el aplicativo tiene varias empresas que salga el logo de cada una en el seleccionador de empresa como en el del panel»)

- Control segmentado en la barra superior de la app, no en la de la galería. Cada opción lleva la marca de la empresa (la «E» de Segurex o el rombo de SDC, copiados del Panel) y el nombre. La opción activa usa la píldora del color de la empresa.
- Cada marca va sobre un disco blanco pequeño, para que la «E» naranja y el rombo azul se vean sobre la píldora naranja o azul y en el tema oscuro. La marca es decoración (`aria-hidden`); el nombre es la etiqueta.
- Es el mismo estado que «Empresa» de la barra de la galería: cambiar uno cambia el otro.
- Se muestra solo si la persona tiene 2 empresas o más (interruptor «Multiempresa» de la galería, prendido por defecto). No aparece en el inicio de sesión ni en la página para terceros.
- Con hasta 3 empresas son botones; desde 4, un botón con la empresa activa que abre la lista. En una app real cada opción envía un POST con el token CSRF y recarga la sesión; en la galería solo cambia `data-brand`.
- Flechas, Inicio y Fin dentro del grupo, como los demás controles segmentados. La etiqueta «Empresa» queda solo para lectores de pantalla.
- En el celular quedan solo las marcas, en botones de 44 px; el nombre sigue siendo el nombre accesible. No hay desplazamiento horizontal a 375 px.

**Correos con el estilo de la página** («Los correos se ven simples, me gustaria que tuvieran el estilo de la pagina»)

- Límite verificado en caniemail.com: `backdrop-filter` solo funciona en Apple Mail (cerca del 27 %); un `background-image` con `url()` en CSS hace que Gmail web borre todo el estilo; Outlook clásico necesita VML para fondos e ignora `border-radius`. Por eso el vidrio se imita con recursos aptos para correo.
- Membrete: una imagen JPG por empresa y tema (`img/correo-<empresa>.jpg` y `-oscuro.jpg`, 1200 × 360 para pantallas 2x, mostrada a 582 px) con la foto, el velo y una placa esmerilada con el logo. Se generó con Pillow: solo la placa lleva desenfoque. Pesan entre 36 y 55 KB. Detrás va una celda de color sólido con el texto alternativo en blanco, por si las imágenes están bloqueadas.
- Marco: fondo de página con el tinte del velo de la empresa, una celda de color claro sólido con radio de 22 px y borde de 1 px, y adentro la tarjeta blanca con radio de 14 px. Outlook clásico muestra las esquinas rectas.
- Píldora de estado con signo y palabra, botón principal en forma de píldora del color de botón de la empresa (50 px de alto) y botón secundario con borde. Resumen con etiquetas en gris y valores en negrita, con cifras tabulares.
- Pie con la razón social, por qué llega el correo y los contactos.
- Modo oscuro con `prefers-color-scheme` y `[data-ogsc]` / `[data-ogsb]`: cambia fondos, textos y el membrete por su versión oscura. En la vista invertida de Gmail el membrete no se invierte y el logo se sigue leyendo sobre su placa.
- Contraste de los colores del correo (colores sólidos): todos de 4,5:1 o más; el menor es el blanco sobre el naranja de botón `#C6531C` (4,51:1). La lista está en un comentario de `index.html`.
- Cada correo pesa entre 12 y 14 KB de HTML, lejos del límite de 102 KB de Gmail. En un correo real las imágenes van con URL absoluta HTTPS.

Lo que no se verificó:

- Los correos nuevos no se probaron en clientes reales ni en Litmus o Email on Acid, en especial Outlook clásico y el Outlook nuevo de Windows.
- El cambio de membrete en modo oscuro de Outlook.com.
- El selector de empresa con 4 empresas o más (solo hay dos).

## Quinta ronda: carrusel de fondo en el inicio de sesión

Pedidos del usuario del 2026-12-04: «investiga en la web para añadir un carrusel de imagenes en el inició de secion que vayan cambiando que es la imagen que esta al fondo» y «Recuerda que todo debe estar bien optimizado pa tiempos de carga, en celular etc». La investigación está en [investigacion-carrusel-rendimiento.md](investigacion-carrusel-rendimiento.md) (especificación en §1.5).

**Cómo funciona**

- La foto de fondo ya no es una imagen de CSS. Son dos `<img>` apilados dentro de `<picture>`, detrás del velo, con `object-fit: cover`, `alt=""` y el contenedor con `aria-hidden="true"`.
- La primera foto está escrita en el HTML con `fetchpriority="high"` y sin `lazy`. Las demás se piden después del evento `load` y de un momento libre (`requestIdleCallback`, con `setTimeout` de respaldo), y se decodifican (`img.decode()`) antes de mostrarse.
- Cada foto dura 8 s. El cambio es un fundido de 800 ms, solo de opacidad: la foto nueva aparece encima de la anterior, así que el fondo no se aclara a mitad del cambio. `will-change` va solo en la foto que entra y solo mientras entra. El desenfoque nunca se anima.
- Solo rota en el inicio de sesión. Las demás pantallas muestran la primera foto de la empresa, quieta. Al cambiar de empresa se pasa a la primera foto de la nueva.
- Botón «Pausar fondo» / «Reanudar fondo» (WCAG 2.2.2), dentro de la franja del pie: es un botón normal del teclado, de 44 px en pantallas táctiles, y la etiqueta dice la acción. La pausa se guarda.
- La rotación también se detiene cuando la pestaña está oculta y mientras el foco está en la tarjeta (patrón de carrusel de APG).
- El fondo queda quieto en la primera foto, y no se descarga ninguna otra, con:
  - movimiento reducido, del sistema o del interruptor «Movimiento»;
  - ahorro de datos (`navigator.connection.saveData` o `prefers-reduced-data`);
  - conexión 2G o 3G;
  - pantalla táctil con 4 GB de memoria o menos, o 4 núcleos o menos.

  Las tres últimas señales solo existen en Chromium; en Safari y Firefox el fondo rota. En esos casos el botón de pausa se oculta.
- La barra de la galería dice por qué el fondo está quieto (por ejemplo «Fondo quieto: ahorro de datos.»). Ese texto es de la galería, no de la app.
- Debajo de la tarjeta sigue habiendo una sola capa de vidrio: la tarjeta y la franja del pie son el vidrio, con desenfoque de 6 px y 3 px, y sin la lente SVG en pantallas táctiles.

**Fotos**

| Empresa | Fotos | De dónde salen | Anchos |
|---|---|---|---|
| Segurex | 2 | `segurex-stand` de marca-ryr y `fondo-segurex.jpg` del Panel, recortada a 16:9 como la primera | 640, 1280 y 1600 px |
| SDC | 3 | `derivados-planta-1`, `-2` y `-3` de marca-ryr | 640 y 1024 px |
| Neutral | 1 | `neutral` de marca-ryr | 640 y 1024 px |

- Neutral queda con una sola foto y sin carrusel: es el fondo de los portales que comparten las dos empresas, y mezclar fotos de una sola empresa ahí daría a entender que el portal es de esa empresa.
- No se generó ningún ancho mayor que la foto original, así que no hay 1920 ni 2560 px. Las fotos más grandes que hay miden 1600 px (Segurex) y 1024 px (SDC y Neutral). En una pantalla de 1920 px el navegador amplía la de 1600 px. Detrás del velo casi no se nota, pero sí en la foto de SDC de 1024 px.
- **Para producción hacen falta unas 4 fotos aprobadas por empresa, de 2560 px de ancho o más y todas con la misma proporción.**
- Formatos: AVIF primero y WebP de respaldo, con `srcset` y `sizes="100vw"`. Se generaron con Pillow 12.3 (AVIF calidad 50, WebP calidad 72). Si un archivo pasaba del tope, se bajó la calidad hasta entrar: 40 KB a 640 px, 80 KB a 1024 y 1280 px y 120 KB a 1600 px en AVIF; el WebP tiene un tope 1,6 veces mayor.
- Nombres: `img/fondo-<empresa>-<n>-<ancho>.<avif|webp>`.

Pesos (KB, AVIF / WebP):

| Foto | 640 px | 1024 px | 1280 px | 1600 px |
|---|---|---|---|---|
| Segurex 1 (stand) | 20 / 31 | no aplica | 62 / 92 | 91 / 139 |
| Segurex 2 (stand, Panel) | 18 / 28 | no aplica | 51 / 75 | 74 / 104 |
| SDC 1 | 32 / 52 | 75 / 124 | no aplica | no aplica |
| SDC 2 | 38 / 62 | 76 / 125 | no aplica | no aplica |
| SDC 3 | 34 / 54 | 75 / 123 | no aplica | no aplica |
| Neutral 1 | 37 / 62 | 77 / 124 | no aplica | no aplica |

Todos los AVIF quedan dentro de la meta (unos 80 KB entre 960 y 1280 px, 180 KB o menos en el ancho mayor). Las fotos aéreas de SDC y la neutral tienen mucho detalle: para llegar a 80 KB a 1024 px bajaron a calidad 39-46 en AVIF, y el WebP de respaldo de SDC 2 quedó en calidad 21. Los 28 archivos suman 2,0 MB en disco; cada visita descarga solo los de un ancho.

**Contraste.** Se midió de nuevo en el peor píxel el texto de la tarjeta y del pie sobre cada foto de cada empresa, en los 2 temas, a 1280 y 375 px. Todo pasa: mínimo 5,30:1 en la tarjeta y 4,76:1 en el pie (versión, Neutral claro). El ícono de pausa va en `--ink`, con 6,54:1 o más. No hubo que tocar el velo. Detalle en [medicion-contraste.md](medicion-contraste.md).

**Error encontrado y corregido al medir.** Sin filtro en la foto (SDC oscuro y Neutral), la capa de la foto subía por encima del velo y el pie bajaba a 3,16:1. Ahora el contenedor de las fotos tiene su propio contexto de apilamiento (`z-index: 0`).

**Otros cambios**

- La franja del pie pasó de 1000 a 1120 px de ancho. Con el botón «Pausar fondo», la razón social de SDC ya no cabía en una fila a 1280 px.

## Rendimiento

**Presupuesto por página** (comprimido, de la investigación §2.1):

| Qué | Meta |
|---|---|
| Primera visita, todo | unos 500 KB |
| CSS | 50 KB o menos (el crítico en línea, 14 KB o menos) |
| JS propio | 30 KB o menos, sin contar Livewire y Alpine |
| LCP | 2,5 s o menos |
| INP | 200 ms o menos |
| CLS | 0,1 o menos |

Medidos en el percentil 75, por separado en celular y escritorio. Meta de Lighthouse móvil: 90 o más en el inicio de sesión y en la página principal.

**Las 10 optimizaciones para las apps en Laravel 13 + Livewire 4**, ordenadas por impacto y esfuerzo (§3 de la investigación):

1. Foto de fondo como `<img>`/`<picture>` AVIF con `srcset`, `fetchpriority="high"` y sin `lazy`. Se escribe en el Blade del layout con la empresa de la sesión.
2. Pre-generar los anchos en AVIF, WebP y JPEG en el despliegue, subirlos a R2 con el hash en el nombre y servirlos con `Cache-Control: public, max-age=31536000, immutable`.
3. Brotli o gzip activos: el middleware `compress` de Traefik en Coolify, o `mod_brotli` en cPanel.
4. `php artisan optimize` en cada despliegue, y OPcache con `opcache.validate_timestamps=0`, reiniciando PHP-FPM.
5. `wire:navigate` en el menú (precarga al presionar el botón del ratón; `.hover` solo en los enlaces más usados).
6. Limitar el vidrio: 3 capas como máximo, desenfoque de 12 px o menos en pantallas táctiles, lente SVG solo en escritorio, y nunca animar el desenfoque.
7. El carrusel del inicio de sesión con esta especificación, con la foto quieta en celulares de gama baja, con ahorro de datos y con movimiento reducido.
8. Quitar las consultas N+1 (`Model::preventLazyLoading()` y `with()`), y `#[Lazy]` o `#[Defer]` en los widgets pesados.
9. `wire:poll` con `.visible` e intervalos de 10 a 30 s o más; `.keep-alive` solo con un motivo.
10. Medir en campo con `web-vitals` (`onLCP`, `onINP`, `onCLS`, enviados con `sendBeacon` a una ruta propia) y correr Lighthouse móvil en CI.

Descartados por ahora: Octane (poco tráfico), Speculation Rules (choca con `wire:navigate`), View Transitions entre documentos (cuestan en celular) y Early Hints (solo sirven si Cloudflare hace de proxy del HTML).

**Lo que se aplicó a la galería**

- Foto de fondo como `<picture>` en todas las pantallas (antes era `background-image`, que el navegador no descubre hasta tener el CSS y que no admite `srcset` ni `fetchpriority`).
- Los logos que no se ven al cargar (la versión del otro tema, los de las otras empresas, los de Terceros y los de la vista previa del enlace) llevan `loading="lazy"`: el navegador no descarga imágenes diferidas que están ocultas. Todos los logos ya tenían `width` y `height`, así que no hay saltos de diseño. Todos llevan `decoding="async"`.
- `content-visibility: auto` con `contain-intrinsic-size` en los paneles de Componentes que quedan bajo el pliegue, además de las filas de la tabla (ya estaba). El panel «Botones» queda fuera, porque la contención recortaría su tooltip. Las pantallas que no se ven están en `display: none`.
- Los correos solo se arman cuando se abre su pantalla (se verificó: `pintarCorreo()` sale si la pantalla no es Correos).
- Ningún recurso externo.

**Lo que mide la galería** (servida con `python -m http.server`, sin compresión, el 2026-12-04):

| Archivo | Sin comprimir | gzip |
|---|---|---|
| `index.html` completo | 227 KB | 65 KB |
| CSS en línea | 76 KB | 19 KB |
| JS en línea | 90 KB | 30 KB |

La galería es un solo archivo con 7 pantallas, así que no cumple el tope de 30 KB de HTML. En una app real, el CSS y el JS van en archivos aparte con hash y quedan en caché.

Inicio de sesión, primera visita (Playwright con Edge, KB transferidos 1,5 s después de `load`, incluida la segunda foto ya precargada):

| Empresa | 375 px (2x) | 1280 px (1x) | Fotos que pide |
|---|---|---|---|
| Segurex | 379 | 379 | 1280 px: 62 + 51 KB |
| SDC | 424 (500 a los 10 s) | 487 (562 a los 10 s) | 1024 px: 75 + 76 KB, y la tercera en la siguiente vuelta |
| Neutral | 324 | 387 | 1024 px: 78 KB |

- De esos totales, 227 KB son el HTML sin comprimir. Con gzip se ahorran unos 160 KB por visita.
- A 1280 px, SDC y Neutral bajan además la primera foto de Segurex (62 KB). Es un costo solo de la galería: el HTML trae Segurex, y la empresa guardada se cambia después. En Laravel el servidor escribe la foto de la empresa de la sesión.

Lighthouse 12, celular simulado (Moto G Power, 4G lenta, CPU 4x), inicio de sesión de Segurex, 3 corridas cada uno (mediana):

| | Puntaje | LCP | TBT | CLS | Bytes |
|---|---|---|---|---|---|
| Antes (`d5dbb60`) | 83 (80, 83, 89) | 3,5 s (3,5; 3,5; 2,3) | 330 ms | 0,006 | 550 KB |
| Después | 87 (87, 89, 86) | 2,7 s (2,7; 2,6; 2,8) | 340 ms | 0,006 | 336 KB |

- Los bytes bajaron un 39 %. Antes, la foto (WebP de 1600 px) pesaba 169 KB y se descargaban 4 logos ocultos (unos 120 KB). Ahora el AVIF de 1280 px pesa 64 KB y los logos ocultos no se piden.
- Lighthouse marca como LCP el texto de ayuda de la tarjeta, no la foto, antes y después. El LCP depende sobre todo del trabajo del hilo principal: el HTML de 227 KB y su JS en línea.
- El TBT de unos 300 ms tampoco cambió: es el estilo y el diseño de una página con 7 pantallas y mucho vidrio. Una app real carga una sola pantalla.

**Lo que no se verificó**

- Un Android de gama media real con datos móviles (se probó en Edge sin interfaz, con 375 px y pantalla táctil emulada).
- Safari y Firefox, que no tienen `navigator.connection` ni `deviceMemory`: ahí el fondo rota siempre, salvo con movimiento reducido.
- Lighthouse con Brotli o gzip activo.
- INP medido en campo.

## Componentes para Gestor de Cartera (pedido 004)

Fecha: 2026-12-09. Pedido: `buzon/integracion/20261209-gestor-cartera-004.md`. El usuario aceptó los componentes 1, 2 y 3; el 4 (correo de cobro) no entra, porque Gestor de Cartera usa la plantilla de correo que ya existe. Los tres están en la dirección B con marco y **esperan el sí del usuario** antes de entrar a `ryr/ui` 2.1.0.

Dónde verlos:

- Pantalla nueva **Cartera**, en la barra de arriba y, en el celular, en la hoja «Ajustes» (no hay pestaña nueva abajo). Muestra los tres en contexto: soportes por revisar, un compromiso de pago y el cobro semanal.
- En **Componentes**, una sección nueva «Para Gestor de Cartera» con cada uno suelto.
- La paleta de comandos tiene «Ver Cartera».

Los datos son de ejemplo y anónimos: «Ferretería El Ejemplo S.A.S.» con las facturas FV-10482, FV-10577 y FV-10690 (total $ 7.599.750), y otros clientes inventados («Distribuidora Ficticia S.A.S.», «Cliente de prueba 017 S.A.S.»). Las fotos y el PDF se generan en el navegador al abrir el visor: no hay archivos de ejemplo en `img/`.

### 1. Visor de soporte

Qué hace:

- Va en el panel de detalle (escritorio, lateral y no modal, 600 px) o en la hoja inferior (celular). Arriba quedan el cliente, el valor, la fecha de pago, las facturas y el estado; abajo, «Rechazar» y «Aplicar». En el celular los dos botones quedan fijos al pie de la hoja.
- Archivo anterior y siguiente, nombre del archivo y «1 de 3». Cada archivo tiene nombre accesible (el `alt` de la foto, el `aria-label` del PDF) y el cambio se anuncia con un aviso cortés.
- Fotos: acercar, alejar, ver completo, ajustar al ancho y rotar 90°, con botones, con Ctrl + rueda, pellizcando y arrastrando. Doble clic acerca o vuelve a la vista completa. Cada archivo recuerda su giro y su zoom.
- PDF dentro de la página con el visor del navegador (`<object>`), con sus páginas y su zoom. Si el navegador no lo muestra, ofrece descargarlo.
- «Descargar original» y «Pantalla completa». La pantalla completa es un `<dialog>` nativo: el foco queda adentro, Esc lo cierra y el foco vuelve al botón. El mismo visor se mueve al diálogo y vuelve, así que el giro y el zoom se conservan.
- «Posible duplicado de #1036»: «Comparar con #1036» abre el otro soporte al lado (el panel se ensancha a 1120 px) o, en el celular, un control para cambiar entre los dos.
- Teclado, solo con el foco dentro del visor: ← → archivos, + − zoom, 0 completo, W ancho, R rotar, Mayús + flechas mover la imagen ampliada. Esc cierra la pantalla completa y luego el panel.
- Rendimiento: los archivos se piden solo al abrir el visor y los vecinos se precargan en tiempo libre. Las fotos usan `decoding="async"`. El zoom, el giro y el desplazamiento cambian solo `transform`.

API propuesta:

```blade
<x-ryr::viewer
    :files="$soporte->archivos"            {{-- [['url' => …, 'name' => 'recibo.jpg', 'type' => 'image'|'pdf', 'label' => 'Foto del comprobante…', 'download' => …]] --}}
    label="Archivos del soporte #1041"
    summary="Ferretería El Ejemplo S.A.S. · $ 7.599.750 · pagado el 4 dic 2026"  {{-- subtítulo en pantalla completa --}}
    :fullscreen="true"
/>
```

- Las URL las firma la app: `Storage::disk('r2')->temporaryUrl()` de unos 5 minutos, con `Content-Disposition: inline` para ver y `attachment` para «Descargar original». La CSP debe permitir el dominio de R2 en `img-src` y en `object-src` o `frame-src`.
- JS: `data-module="ryr-viewer"`. El elemento expone `el.ryrViewer.go(i)` y emite `ryr-viewer-change` con `{ index, name }`.
- Para comparar, la app pone dos `<x-ryr::viewer>` dentro de `<x-ryr::sheet>`. La comparación es del patrón del panel, no del visor.

### 2. Campo de pesos

Igual que el `x-ui.money-input` de Gestor de Cartera:

- Puntos de miles mientras se escribe, coma decimal y sin decimales por defecto.
- Al pegar «1.215.500» o «1215500» queda 1215500. Una cifra de Excel o SAP con punto decimal («1234567.50») se lee en su notación.
- El cursor queda después del mismo dígito al formatear.
- `inputmode="numeric"`, o `decimal` con centavos.

Lo nuevo:

- El número limpio viaja en un `<input type="hidden">`. Cuando el script arranca, el campo visible pierde su `name`, así que sin JS los dígitos llegan igual al servidor.
- El signo menos se rechaza con el mensaje «Escribe el valor sin signo menos: no se aceptan valores negativos.»
- Con `max` (saldo abierto), al pasarse sale un aviso junto al campo: «Supera el saldo abierto ($ 7.599.750).». Es un aviso en `--warn` con ícono, no un error, y no bloquea el envío.
- El «$» va fuera del texto que se edita.
- Los errores siguen el patrón de campo de siempre: resumen arriba, error junto al campo, `aria-invalid` y prefijo oculto «Error:».

En Cartera está en el formulario «Nuevo compromiso de pago»: el máximo sale de las facturas marcadas. En Componentes se ve vacío, con aviso de saldo, con centavos y con error.

API propuesta:

```blade
<x-ryr::money-input name="valor" label="Valor prometido" hint="Saldo abierto: $ 7.599.750." :max="$saldo" />
<x-ryr::money-input name="abono" label="Abono" :decimals="2" :value="1215500.5" />
```

- Props: `name`, `label`, `hint`, `value` (número limpio), `decimals` (0 a 2), `max` (aviso, no regla), `max-message` (texto del aviso), `prefix` («$»), `error`, `id`.
- JS: `data-module="ryr-money-input"`, con `data-decimals` y `data-max`. Las funciones de lectura son las mismas de Cartera (`cleanMoney`, `formatTyped`, `formatClean`, `normalizePasted`) y pasan a `ryr-ui/resources/js/money.js`.
- La validación del servidor no cambia (`PesosInput` de Cartera). El tope del saldo, si se quiere, es una regla aparte.

### 3. Progreso de envío masivo

Qué hace:

- Siete contadores con ícono y palabra y cifras tabulares: pendientes, enviando, enviados, rebotados, fallidos, sin correo y excluidos.
- Una barra neutra (`--ink-2`, sin color de empresa) con «84 de 104 correos procesados» y «Faltan 20». No da una hora estimada; solo dice «a 25 por minuto». Los excluidos y los sin correo no cuentan en la barra.
- La lista de fallidos y rebotados con el correo y el motivo. «Reintentar fallidos (3)» solo vuelve a enviar los fallidos. La pantalla explica que los rebotados y los sin correo se corrigen en la ficha del cliente.
- Se actualiza sin recargar. La región viva anuncia solo los hitos: empezó, 25, 50 y 75 %, el primer fallo, el reintento y el final. Una vista que no se ve no anuncia.
- Con movimiento reducido la barra no se anima. La barra cambia con `transform: scaleX()`.
- «Ver como otra persona» (solo galería) tira la vista y la vuelve a pintar desde el estado del envío, como tras recargar o al abrirlo otra persona. Sale un aviso: «Laura Gómez empezó este envío a las 5:00 p. m. Lo ves en vivo: se actualiza sin recargar.», o la hora en que terminó.

La simulación tiene 136 clientes: 18 excluidos, 14 sin correo y 104 por enviar, de los que 3 rebotan y 3 fallan. Tiene dos velocidades: «Rápida» y «Real, 25 por minuto» (unos 4 minutos). La vista de Componentes y la de Cartera leen el mismo envío.

API propuesta:

```blade
<x-ryr::bulk-progress :run="$envio" :per-minute="config('cobro.send_per_minute')" retry="reintentarFallidos" />
```

- `run` trae `title`, `started_at`, `finished_at`, `started_by`, `status` (`scheduled`, `sending` o `finished`), los conteos por estado y los fallidos y rebotados con `client`, `email` y `reason`.
- Livewire: `wire:poll.5s.visible` mientras `status` no es `finished`. `retry` es el método que vuelve a poner los fallidos en cola.
- Los textos de los hitos salen del componente. La app no anuncia por fila.

### Pendiente de aprobación (decide el usuario)

1. Los tres diseños: si van así a `ryr/ui` 2.1.0.
2. Visor: el panel lateral de 600 px (el detalle de Solicitudes mide 420) y el ancho de 1120 px al comparar.
3. Visor en el celular: la pantalla completa se abre encima de la hoja. Es un modal sobre otro, y la regla de «un modal a la vez» se rompería solo aquí.
4. Rechazar sin pedir motivo: hoy se deshace desde el aviso. Si Cartera necesita el motivo para el cliente, hace falta un diálogo con un campo.
5. Campo de pesos: el `.` tecleado sin decimales se ignora, como en Cartera. ¿Está bien así o debe avisar?

### Verificación (2026-12-09)

Edge sin interfaz (Playwright), servido con `python -m http.server`:

- 3 empresas × 2 temas × 1280 y 375 px: sin desplazamiento horizontal en Cartera, con el panel abierto comparando y en Componentes. Sin errores de consola.
- Campo de pesos:
  - escribir 1215500 da «1.215.500» y el cursor queda en su lugar;
  - pegar «1.215.500» o «1215500» da 1215500;
  - «-5» se rechaza;
  - el oculto lleva el número limpio;
  - el aviso de saldo aparece y no bloquea;
  - el resumen de errores toma el foco.
- Visor:
  - acercar, alejar, rotar, ajustar al ancho, arrastrar y Ctrl + rueda;
  - ← → + − R 0 con el teclado;
  - el PDF dentro de la página;
  - pantalla completa modal con el foco atrapado;
  - Esc devuelve el foco al botón y luego a la fila;
  - al comparar: dos columnas en escritorio y control en el celular.
- Envío: llega a 98 enviados, 3 rebotados, 3 fallidos, 14 sin correo y 18 excluidos.
  - La región viva dice 6 hitos y la vista oculta ninguno.
  - El reintento solo reenvía los 3 fallidos y queda en 101 enviados.
  - «Ver como otra persona» repinta desde el estado.
- En Edge sin interfaz, el evento `close` del diálogo a veces llega más de 400 ms después de Esc (3 veces en 50). El foco vuelve igual cuando llega.
- axe-core sin fallas graves ni críticas en Cartera, en el panel abierto y en la sección de Componentes, en los dos temas.
- Contraste de lo nuevo, medido en el peor píxel a través del vidrio real: mínimo 5,73:1 en texto y 5,53:1 en íconos. La tabla está en [medicion-contraste.md](medicion-contraste.md), sección «Sexta ronda».
- Se corrigió de paso un error de la galería. En Componentes, `contain-intrinsic-size: auto 420px` les daba a los paneles fuera de pantalla 420 px de ancho mínimo, y a 375 px la página se desplazaba de lado. Ahora es `none auto 420px`: solo la altura.

Lo que no se verificó:

- Android real: Chrome para Android no muestra PDF dentro de `<object>`, así que ahí sale el enlace de descarga.
- Pellizcar con dos dedos reales; se probaron el arrastre con el ratón y Ctrl + rueda.
- Safari y Firefox.
- Lectores de pantalla reales (NVDA, VoiceOver).

Nota de la galería: con «Multiempresa» prendido, a 1280 px la barra de pantallas ya no cabe con la pestaña «Cartera» y se desplaza dentro de sí misma («Inicio de sesión» queda cortada). La página no se desplaza de lado.

## Componentes para Gestor de Contabilidad (pedido 037)

Fecha: 2026-12-11. Pedido: `buzon/integracion/20261211-gestor-contabilidad-037.md`. Son dos componentes: la línea de tiempo y el panel lateral. Están en la dirección B con marco y **esperan el sí del usuario** antes de entrar a `ryr/ui` 2.2.0.

Dónde verlos:

- Pantalla nueva **Contabilidad**, en la barra de arriba y, en el celular, en la hoja «Ajustes» (no hay pestaña nueva abajo). Es una bandeja de aprobación: cada fila abre el panel con el detalle del ítem, su soporte en el visor de la sexta ronda y la línea de tiempo.
- En **Componentes**, la sección «Para Gestor de Contabilidad (pedido 037, por aprobar)»: la línea de tiempo con 3 rondas y con 1 ronda, y el panel solo, con «Abrir el panel de ejemplo».
- La paleta de comandos tiene «Ver Contabilidad: bandeja, detalle y línea de tiempo».
- Enlace directo de ejemplo: `index.html?item=AP-1042#contabilidad`. También está en la franja «Solo galería» de la pantalla.

Los datos son de ejemplo y anónimos: 22 ítems (AP-1036 a AP-1067) de tres orígenes, Tesorería, Compras y SGX Gastos. Los proveedores y las personas son inventados («Taller Industrial Ejemplo S.A.S.», «Andrea Ríos», «Carlos Méndez»). Las facturas en PDF y las fotos se generan en el navegador al abrir el panel; no hay archivos de ejemplo en `img/`.

| Ítem | Qué muestra |
|---|---|
| AP-1042 | 3 rondas: devuelto en la revisión contable, reenviado, aprobado por una persona en reemplazo de otra, devuelto en la aprobación de monto con un motivo largo, aviso al origen con un reintento, reenviado otra vez y esperando la aprobación de monto |
| AP-1051 | 1 ronda: recién llegado de Compras |
| AP-1039 | Rechazado; el aviso a Compras falló después de 5 intentos |
| AP-1047 | Retirado por el origen |
| AP-1036 | Aprobado en los dos pasos y entregado |
| AP-1044 | Devuelto, esperando que lo reenvíen |

### 1. Línea de tiempo

Qué hace:

- Muestra en orden lo que le pasó a un ítem, dentro del mismo detalle.
- Agrupa los eventos por ronda («Ronda 1», «Ronda 2»…). La ronda más reciente está abierta; las anteriores se abren al tocarlas. Es un `<details>` nativo: funciona sin JavaScript.
- El resumen de cada ronda dice cuántos eventos tiene, sus fechas y su resultado con ícono y palabra. La ronda que espera una decisión dice «En curso».
- Dentro de cada ronda, los eventos van del más antiguo al más reciente.
- Cada evento muestra la acción, el estado con ícono y palabra, la persona y la fecha y hora en hora de Bogotá («11 dic 2026, 3:42 p. m.»). Si aplican, también muestra el motivo, «en reemplazo de <persona>», una nota del aviso al origen y la regla con su versión.
- Los motivos largos se parten donde haga falta y nunca se cortan. La fecha y la hora no se separan.

| Evento | Estado | Tono |
|---|---|---|
| Recibido del origen, con su versión | Recibido | neutro |
| Reenviado después de una devolución (empieza una ronda nueva) | Reenviado | neutro |
| Empezó un paso: revisión contable o aprobación de monto | Iniciado | neutro |
| Aprobado | Aprobado | `ok` |
| Devuelto (motivo obligatorio) | Devuelto | `warn` |
| Rechazado (motivo obligatorio) | Rechazado | `crit` |
| Retirado por el origen | Retirado | neutro |
| Resultado enviado al origen | Entregado, Reintentando o Falló | `ok`, `warn` o `crit` |

Accesibilidad:

- Es una lista ordenada de rondas y, dentro de cada una, una lista ordenada de eventos.
- La fecha va en `<time datetime>` con su zona.
- El riel y los puntos son decoración (`aria-hidden`); el estado siempre es la píldora con ícono y palabra.
- El resumen de cada ronda mide 44 px de alto y lleva el anillo de foco de 2 px.
- Sin colores nuevos: tintas, colores de estado y `--line`.

API propuesta:

```blade
<x-ryr::timeline label="Historial de AP-1042">
    @foreach ($item->rounds as $round)
        <x-ryr::timeline.round :number="$round->number" :open="$loop->last" :result="$round->result">
            @foreach ($round->events as $event)
                <x-ryr::timeline.event
                    :at="$event->created_at"               {{-- Carbon; se muestra en America/Bogota --}}
                    :person="$event->person_name"
                    :on-behalf-of="$event->substitute_for"  {{-- «en reemplazo de …», opcional --}}
                    :action="$event->action_label"
                    :status="$event->status"               {{-- received, resubmitted, step, approved, returned, rejected, withdrawn, delivered, retrying, failed --}}
                    :reason="$event->reason"               {{-- obligatorio con returned y rejected --}}
                    :note="$event->note"
                    :rule="$event->rule_label"
                    :rule-version="$event->rule_version" />
            @endforeach
        </x-ryr::timeline.round>
    @endforeach
</x-ryr::timeline>
```

- Atajo para el caso común: `<x-ryr::timeline :rounds="$item->timeline()" label="Historial de AP-1042" />`, con el mismo arreglo.
- `status` decide la palabra, el ícono y el tono; la píldora es la de `<x-ryr::status>`. `status-label` cambia solo la palabra.
- El componente formatea la hora en el servidor con la zona `America/Bogota`. No depende de la zona del equipo de la persona.
- No usa JavaScript. Con Livewire 4, cada `<details>` lleva `wire:ignore.self`: un morph actualiza los eventos, pero no cierra la ronda que la persona abrió. Una ronda nueva llega abierta desde el servidor.
- Sirve igual en cualquier app con historial de solicitudes: Tesorería, Compras o SGX Gastos.

### 2. Panel lateral (hoja)

Qué hace:

- Abre el detalle de un ítem sin salir de la bandeja. El filtro, la página y el desplazamiento de la tabla y de la página quedan como estaban.
- En escritorio (700 px o más) sale por la derecha: 600 px de ancho y toda la altura. En el celular es una hoja inferior con asa, de hasta el 92 % de la altura.
- Tiene tres espacios: el encabezado (título y «Cerrar»), el contenido libre (estado, datos, visor, línea de tiempo, formularios) y el pie, fijo abajo, para los botones de decisión.
- Se cierra con Esc, con «Cerrar» y, cuando es modal, tocando fuera. En Android también con el botón atrás, que es una solicitud de cierre del `<dialog>`.
- El foco entra al título al abrir. Mientras el panel es modal, el foco no sale de él. Al cerrar, el foco vuelve a la fila que lo abrió; si esa fila ya no está (la decisión la sacó del filtro), va a la fila que quedó en su lugar.
- Enlace directo: al abrir, la dirección queda con `?item=AP-1042`; al cerrar, se quita. Se escribe con `history.replaceState`, así que «Atrás» sale de la bandeja en vez de abrir y cerrar el panel. Un enlace del Portal o de un correo abre la bandeja con el panel abierto. Si el ítem no existe, sale el aviso «No encontramos el ítem AP-9999. Puede que ya no esté en tu bandeja.» y la dirección se limpia.
- Las filas son enlaces reales: Ctrl + clic o el botón del medio abren el ítem en otra pestaña.
- Un diálogo puede abrirse encima. «Devolver» y «Rechazar» abren el diálogo del motivo, que es obligatorio. Esc cierra primero el diálogo y después el panel. Si se envía sin motivo, el error sale junto al campo y el foco vuelve a él.
- Después de una decisión, el panel modal se cierra y el aviso ofrece «Deshacer»; el no modal se queda abierto con el estado nuevo.
- Modal o no en escritorio: en Contabilidad es modal, como pide el pedido (el foco queda adentro). En Cartera no es modal: la lista sigue usable al lado. La franja «Solo galería» de Contabilidad cambia entre los dos para compararlos; también cambia el panel de ejemplo de Componentes. En el celular siempre es modal.
- Movimiento: se desliza en 280 ms, desde la derecha o desde abajo. Con movimiento reducido, un fundido de 150 ms.

Error encontrado y corregido al probar: en Edge, cuando un PDF dentro de `<object>` se desplazaba dentro de un elemento con `backdrop-filter` propio, aparecía una franja borrosa sobre el contenido, debajo del PDF. Se vio en Edge sin interfaz y con ventana. Por eso el vidrio del panel va en una capa detrás del contenido (`::before`) y no en el `<dialog>`. Por la misma razón, en escritorio el panel ya no se funde al abrir: solo se desliza. Un elemento que se funde (opacidad menor que 1) le quita el desenfoque a esa capa hasta que termina el fundido.

Otro hallazgo de las pruebas: el evento `close` del `<dialog>` llega en una tarea aparte. Con un PDF cargando, llegó entre 350 y 400 ms después de cerrar. Mientras tanto, el foco quedaba en la página y `?item=` seguía en la dirección. Por eso, cuando el módulo cierra el panel, hace la limpieza en el mismo momento: quita el enlace, devuelve el foco y libera el visor. El evento queda solo para los cierres nativos: Esc, toque fuera y atrás en Android. Después de una decisión, la lista se vuelve a pintar antes de cerrar, para que el foco caiga en la fila nueva.

Cómo queda el panel de Cartera (`#soporte`) con este componente:

- Es la misma hoja: `class="sheet"` con `data-modal="auto"`, es decir, no modal en escritorio y hoja inferior en el celular.
- Usa el ancho por defecto (600 px). Al comparar duplicados solo cambia el ancho: `--sheet-w: 1120px`.
- «Rechazar» y «Aplicar» van en el pie del componente (`sheet__pie`), que ahora queda fijo también en escritorio.
- La posición, el movimiento, el asa, el cierre y la vuelta del foco salieron del CSS y del JavaScript de Cartera; ahora vienen del componente. Las pruebas de la sexta ronda siguen pasando.
- En Blade:

```blade
<x-ryr::sheet id="soporte" :title="'Soporte #'.$soporte->id" modal="auto">
    <dl>…</dl>
    <x-ryr::viewer :files="$soporte->archivos" label="Archivos del soporte #{{ $soporte->id }}" />
    <x-slot:footer>
        <x-ryr::button variant="danger" wire:click="rechazar">Rechazar</x-ryr::button>
        <x-ryr::button variant="primary" wire:click="aplicar">Aplicar</x-ryr::button>
    </x-slot:footer>
</x-ryr::sheet>
```

- El detalle de la fila de Solicitudes (`#detalle`, 420 px) también puede pasar a este componente con `width="420"`. No se tocó en esta ronda.

API propuesta:

```blade
<x-ryr::sheet
    id="item"
    :title="$item ? $item->code.' · '.$item->concept : ''"
    :subtitle="$item?->origin_label"
    deep-link="item"                                   {{-- ?item=<id> abre el panel; se quita al cerrar --}}
    :open="$item !== null"                             {{-- el servidor lo pinta abierto si llega ?item= --}}
    :close-url="request()->fullUrlWithoutQuery('item')" {{-- «Cerrar» sin JavaScript --}}
    width="600"                                        {{-- escritorio; en el celular siempre es hoja inferior --}}
    modal="always"                                     {{-- always o auto (no modal en escritorio) --}}
    tall                                               {{-- toda la altura en el celular --}}
>
    <x-ryr::status variant="pending">Por decidir</x-ryr::status>
    <dl>…</dl>
    <x-ryr::viewer :files="$item->supports" label="Soporte {{ $item->code }}" />
    <x-ryr::timeline :rounds="$item->timeline()" label="Historial de {{ $item->code }}" />

    <x-slot:footer>
        <x-ryr::button variant="secondary" data-ryr-open="devolver">Devolver</x-ryr::button>
        <x-ryr::button variant="danger" data-ryr-open="rechazar">Rechazar</x-ryr::button>
        <x-ryr::button variant="primary" wire:click="approve">Aprobar</x-ryr::button>
    </x-slot:footer>
</x-ryr::sheet>

<x-ryr::dialog id="rechazar" title="Rechazar {{ $item?->code }}">
    <x-ryr::textarea name="reason" label="Motivo" hint="Obligatorio. Di por qué no se puede aprobar." required />
    <x-slot:footer>…</x-slot:footer>
</x-ryr::dialog>
```

- JavaScript: `data-module="ryr-sheet"`. El elemento expone `el.ryrSheet.open(id, opener)` y `el.ryrSheet.close()`, y emite `ryr-sheet-open` con `{ id }` y `ryr-sheet-close`.
- Con Livewire 4:
  - El `<dialog>` lleva `wire:ignore.self`. Un morph nunca le quita `open` ni lo saca de la capa superior; lo de adentro (encabezado, contenido y pie) se sigue actualizando.
  - El ítem abierto vive en la dirección: `#[Url(as: 'item', history: false)] public ?string $item = null;` (`history: false` escribe con `replaceState`, igual que la galería).
  - Al abrir desde una fila, el módulo abre el panel al momento y avisa a Livewire con `$wire.set('item', id)`; el servidor llena el contenido. Al cerrar, pone `item` en `null`.
  - Con `wire:navigate`, `Ryr.createAll()` corre otra vez en `livewire:navigated`, lee `?item=` y vuelve a abrir el panel. `createAll` no arranca dos veces un módulo que ya corre: tras un morph solo llama a `update()`.
- Sin Livewire (Blade solo): las filas son `<a href="?item=AP-1042">`. El servidor pinta el `<dialog open>` cuando llega `?item=`, y «Cerrar» es un enlace a `close-url`. Con JavaScript, el módulo intercepta el clic, abre el panel en el sitio (modal en el celular) y escribe la dirección.
- El diálogo del motivo es el `<x-ryr::dialog>` de 2.1; se abre encima del panel con `data-ryr-open`.

### Pendiente de aprobación (decide el usuario)

1. Los dos diseños: si van así a `ryr/ui` 2.2.0.
2. El ancho del panel en escritorio: 600 px, igual que en Cartera, deja unos 540 px para el visor. Con 720 px el PDF se lee más grande, pero a 1280 px tapa más de la mitad de la bandeja.
3. Modal o no modal en escritorio, por defecto. Modal (como pide el pedido): el foco queda adentro y hay que cerrar para pasar a otra fila. No modal (como Cartera): se puede abrir otra fila con el panel abierto.
4. El orden de la línea de tiempo: del más antiguo al más reciente, como se lee un historial. La alternativa es poner lo más reciente arriba.
5. «Atrás» del navegador: hoy sale de la bandeja (`replaceState`). Con `pushState`, «Atrás» cerraría el panel, pero cada ítem abierto quedaría en el historial.
6. «Deshacer» después de decidir: hoy toda decisión se puede deshacer desde el aviso. Falta definir cuántos segundos espera el aviso al origen antes de salir, o si «Rechazar» no se deshace.
7. El motivo: hoy basta con que no esté vacío (máximo 1000 caracteres). ¿Hace falta un mínimo, por ejemplo 10 caracteres?
8. El tono de «Devuelto»: aquí es `warn`, porque el ítem se puede corregir y reenviar. En Solicitudes, «Devuelta» es `crit`.

### Verificación (2026-12-11)

Se probó con Playwright y Edge, con la galería servida en `127.0.0.1`. Los scripts y las capturas quedaron fuera del repositorio, en el área temporal de la sesión.

Lo que se verificó:

- **Desplazamiento lateral y errores.** 3 empresas × 2 temas × 1280 y 375 px, en Contabilidad (panel cerrado y abierto) y en Componentes: ningún desplazamiento lateral y ningún error en la consola. Solo falta `favicon.ico`, que la galería no tiene.
- **Conmutadores.** Movimiento y transparencia, en Segurex claro y Derivados oscuro, a 1280 y 375 px: el panel abre en su lugar. El vidrio es `url(#lente) blur(6px)` en escritorio, `blur(4px)` en el celular y ninguno con transparencia reducida.
- **Direcciones A y C.** Con `?item=AP-1042`, a 1280 y 375 px: el panel abre sin errores y sin desplazamiento lateral. Reciben la función sin estilo propio.
- **Teclado.** Tab llega a la primera fila y Enter abre el panel con el foco en el título y `?item=AP-1051` en la dirección. 45 Tab seguidos no salen del panel (9 paradas). Esc lo cierra, quita `?item` y el foco vuelve a la fila. Igual a 1280 y a 375 px.
- **Diálogo del motivo.**
  - «Rechazar» lo abre con el foco en el campo.
  - Enviar vacío muestra «Escribe el motivo. Es obligatorio para rechazar.», con `aria-invalid` y el foco en el campo. El ítem sigue «Por decidir».
  - El primer Esc cierra solo el diálogo, con el foco en «Rechazar». El segundo cierra el panel, con el foco en la fila.
  - «Devolver» con motivo cierra el panel, quita `?item` y muestra «AP-1042 devuelto a Tesorería». El foco va a la fila que quedó en su lugar (AP-1058).
  - «Deshacer» devuelve el ítem a la bandeja con sus 15 eventos.
- **Enlace directo.** A 1280 y 375 px, modal y no modal:
  - `?item=AP-1051` abre el panel al cargar.
  - «Cerrar» quita `?item` y deja `#contabilidad`.
  - Abrir y cerrar otra fila deja igual el filtro («Todos»), la página («Página 2 de 3»), el desplazamiento de la página (260 px) y el de la tabla (90 px). El foco vuelve a esa fila.
  - `?item=AP-9999` no abre nada, limpia la dirección y muestra el aviso.
- **Línea de tiempo.**
  - Es una `<ol>` de 3 `<li>` con `<details>`. Las rondas 1 y 2 vienen cerradas y la 3 abierta; cada una tiene su `<ol>` de eventos (4, 7 y 4).
  - Las horas llevan `datetime` con `-05:00`, por ejemplo «2 dic 2026, 9:15 a. m.».
  - Enter abre y cierra una ronda; el resumen mide 44 px de alto.
  - A 375 px, el motivo largo ocupa 9 líneas dentro del panel, sin desbordar y con los 288 caracteres a la vista.
- **axe-core.** Contabilidad cerrada, panel abierto, diálogo con el error, Componentes y el panel de ejemplo, en los dos temas, a 1280 y 375 px:
  - Ningún hallazgo grave o crítico en el tema claro.
  - En el oscuro, axe marca dos casos de contraste que no ve a través del vidrio: el filtro elegido, que es el estilo existente y también se marca en Solicitudes, y una píldora `--ok` en Componentes. Medidos a través del vidrio dan 5,53:1 y 5,28:1 o más. Ver `medicion-contraste.md`, «Séptima ronda».
- **Contraste a través del vidrio real.** Texto, 4,58:1 como mínimo (píldora `--crit`, Neutral claro). Íconos y puntos, 4,65:1 como mínimo. Todo pasa sin cambiar colores.
- **Cartera (sexta ronda), otra vez, ahora sobre el componente.**
  - A 1280 px el panel no es modal: el foco va al título, mide 600 px, el pie está a la vista y al comparar mide 1120 px.
  - A 375 px es modal.
  - Esc y «Cerrar» devuelven el foco al soporte que lo abrió. Sin desplazamiento lateral.
- **El PDF dentro del panel.** La franja borrosa ya no aparece: se revisó con el panel desplazado, modal y no modal, en Edge sin interfaz y con ventana.

Lo que no se verificó:

- Android y iPhone reales, Safari y Firefox. `closedby` no existe en Safari; ahí Esc lo cubre el módulo, pero el toque fuera del panel no se probó.
- Lectores de pantalla reales (NVDA, VoiceOver, TalkBack).
- Arrastrar o pellizcar la imagen del visor dentro de la hoja del celular, que también se desplaza, con un dedo real.
- Livewire y Blade: la API es una propuesta y no se corrió en una app.
- La franja del PDF solo se reprodujo y se corrigió en Edge (Chromium). No se sabe si pasa en otros motores.
- El fundido de movimiento reducido en escritorio: puede mostrar el vidrio sin desenfoque mientras dura (150 ms). No se midió.
