# Medición de contraste a través del filtro real (dirección B con marco)

Fecha: 2026-12-04. Alcance: dirección B · Líquido con `data-marco="on"`, empresas Segurex, Derivados y neutral, temas claro y oscuro, a 1280 × 800 y a 375 × 812. Las direcciones A y C no se tocaron.

## Resultado

Antes de los ajustes fallaban 5 grupos de casos. Después de ajustar 6 variables CSS, las 12 combinaciones pasan: texto 4,5:1 o más y elementos que no son texto 3:1 o más, en el peor píxel.

| Empresa | Tema | Ancho | Mínimo de texto | Mínimo de no texto |
|---|---|---|---|---|
| Segurex | claro | 1280 | 4,57 (píldora «Devuelta») | 3,76 (ícono del aviso) |
| Segurex | claro | 375 | 4,53 (píldora «Devuelta») | 3,72 (ícono del aviso) |
| Segurex | oscuro | 1280 | 4,97 (píldora «Devuelta») | 3,71 (ícono del aviso) |
| Segurex | oscuro | 375 | 4,71 (opción seleccionada) | 3,08 (ícono del aviso) |
| Derivados | claro | 1280 | 4,58 (píldora «Devuelta») | 3,96 (ícono del aviso) |
| Derivados | claro | 375 | 4,57 (píldora «Devuelta») | 3,37 (ícono del aviso) |
| Derivados | oscuro | 1280 | 5,10 (píldora «Devuelta») | 3,75 (ícono del aviso) |
| Derivados | oscuro | 375 | 5,03 (etiqueta de la barra inferior) | 3,08 (ícono del aviso) |
| Neutral | claro | 1280 | 4,52 (píldora «Devuelta») | 3,98 (ícono del aviso) |
| Neutral | claro | 375 | 4,52 (píldora «Devuelta») | 3,18 (ícono del aviso) |
| Neutral | oscuro | 1280 | 4,86 (píldora «Devuelta») | 4,77 (ícono del aviso) |
| Neutral | oscuro | 375 | 4,91 (píldora «Devuelta») | 3,23 (ícono del aviso) |

Los márgenes más cortos quedan en la píldora «Devuelta» en claro (4,52 a 4,58) y en el ícono del aviso en oscuro a 375 px (3,08). Pasan, pero una foto de fondo más oscura o más clara los puede bajar.

## Método

1. La galería se sirvió por http (`python -m http.server`) y se abrió en Chromium con Playwright, con la lente SVG activa (clase `lente-ok`) y el puntero fino. Cada combinación se cargó desde cero con las preferencias en `localStorage`, se esperó 1,7 s y luego a que terminaran las animaciones finitas (aparición de tarjetas, conteo de cifras, transiciones de pantalla).
2. Para cada superficie se ocultó el texto sin tocar el fondo: `visibility: hidden` en los hijos y `color: transparent` en el texto suelto. El vidrio, el marco y la foto quedan intactos, así que el `backdrop-filter` real (desenfoque, saturación, brillo y lente) actúa igual que con texto.
3. Se tomó una captura recortada a la superficie y se calculó la luminancia relativa (WCAG) de cada píxel. Se descartaron 3 px del borde y las esquinas redondeadas, para no medir el filo especular ni el suavizado del contorno.
4. Para cada color de texto se calculó la razón de contraste contra cada píxel y se guardó la peor. Las píldoras de estado se midieron componiendo su fondo translúcido (`--ok-bg` y sus pares) sobre cada píxel de la superficie y comparando con su color de texto. Los colores se leyeron calculados dentro de la superficie medida, así que cuentan las variables locales de `.ctrl` y `.toast`.
5. Posiciones de desplazamiento, porque la foto es fija y cambia lo que hay detrás:
   - Paneles: cada panel alineado arriba y abajo del viewport.
   - Barra inferior y aviso: 5 posiciones, de 0 a 100 % del desplazamiento de la página.
   - Barra superior: arriba de la página, que es donde se ve.
   - Botones de vidrio (`.btn--glass.ctrl`): centrados en el viewport.
6. Opción seleccionada: se midió solo el área donde va el texto y el ícono, y también la píldora entera sin 2 px de borde. Además se calculó la razón contra el color sólido `--btn`.

Pantallas: Tablero y Nueva solicitud. Los valores de cada tabla son el peor de las dos pantallas.

Umbrales: texto normal 4,5:1; texto grande (24 px o más, o 18,66 px en negrita) 3:1; íconos y bordes 3:1.

## Tablas finales (después de los ajustes)

### 1. Superficie densa (`.backing` dentro de `.panel`)

| Empresa | Tema | Ancho | `--ink` | `--ink-2` | `--ink-3` (3:1) | `--accent-ink` | `--ok` | `--warn` | `--crit` | Píldora Pagada | Píldora Por aprobar | Píldora Devuelta | Píldora Programada | Resultado |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| Segurex | claro | 1280 | 14,63 | 7,62 | 5,15 | 5,90 | 6,14 | 5,75 | 5,43 | 5,28 | 5,01 | 4,57 | 6,54 | pasa |
| Segurex | claro | 375 | 14,50 | 7,55 | 5,11 | 5,84 | 6,08 | 5,70 | 5,38 | 5,23 | 4,97 | 4,53 | 6,49 | pasa |
| Segurex | oscuro | 1280 | 14,37 | 9,93 | 6,61 | 6,66 | 7,45 | 8,04 | 6,56 | 5,48 | 5,80 | 4,97 | 7,52 | pasa |
| Segurex | oscuro | 375 | 14,49 | 10,01 | 6,67 | 6,72 | 7,51 | 8,11 | 6,61 | 5,53 | 5,86 | 5,01 | 7,59 | pasa |
| Derivados | claro | 1280 | 14,64 | 7,62 | 5,16 | 9,56 | 6,14 | 5,75 | 5,43 | 5,28 | 5,01 | 4,58 | 6,55 | pasa |
| Derivados | claro | 375 | 14,62 | 7,61 | 5,15 | 9,54 | 6,14 | 5,75 | 5,43 | 5,28 | 5,01 | 4,57 | 6,54 | pasa |
| Derivados | oscuro | 1280 | 14,37 | 9,93 | 6,61 | 7,17 | 7,45 | 8,04 | 6,56 | 5,49 | 5,95 | 5,10 | 7,58 | pasa |
| Derivados | oscuro | 375 | 14,39 | 9,94 | 6,62 | 7,18 | 7,46 | 8,05 | 6,57 | 5,49 | 5,96 | 5,11 | 7,60 | pasa |
| Neutral | claro | 1280 | 14,46 | 7,53 | 5,09 | 14,46 | 6,07 | 5,68 | 5,37 | 5,22 | 4,96 | 4,52 | 6,47 | pasa |
| Neutral | claro | 375 | 14,45 | 7,52 | 5,09 | 14,45 | 6,06 | 5,68 | 5,36 | 5,22 | 4,95 | 4,52 | 6,47 | pasa |
| Neutral | oscuro | 1280 | 14,04 | 9,70 | 6,46 | 14,04 | 7,28 | 7,86 | 6,41 | 5,35 | 5,67 | 4,86 | 7,34 | pasa |
| Neutral | oscuro | 375 | 14,18 | 9,80 | 6,53 | 14,18 | 7,35 | 7,94 | 6,47 | 5,41 | 5,73 | 4,91 | 7,41 | pasa |

`--accent-ink` es el color de acento sobre la superficie (chip activo, avatar, resultado activo de la paleta). En Tablero y Nueva solicitud no hay enlaces con color propio: el único enlace (el resumen de errores) hereda el color del texto. `--ok` y `--warn` sueltos son el texto de tendencia de las tarjetas y los mensajes de error.

Luminancia de la superficie densa: de 0,811 a 0,929 en claro y de 0,010 a 0,017 en oscuro. Varía menos de 1,15 veces: la superficie densa aísla el texto de la foto.

### 2. Banda del marco (`.panel`, sin texto, solo referencia)

| Empresa | Tema | Ancho | Luminancia mín. a máx. | Razón máx./mín. |
|---|---|---|---|---|
| Segurex | claro | 1280 | 0,128 a 0,609 | 3,70 |
| Segurex | claro | 375 | 0,148 a 0,617 | 3,37 |
| Segurex | oscuro | 1280 | 0,011 a 0,066 | 1,90 |
| Segurex | oscuro | 375 | 0,014 a 0,067 | 1,83 |
| Derivados | claro | 1280 | 0,163 a 0,642 | 3,25 |
| Derivados | claro | 375 | 0,170 a 0,600 | 2,95 |
| Derivados | oscuro | 1280 | 0,012 a 0,066 | 1,87 |
| Derivados | oscuro | 375 | 0,014 a 0,053 | 1,61 |
| Neutral | claro | 1280 | 0,087 a 0,743 | 5,79 |
| Neutral | claro | 375 | 0,114 a 0,688 | 4,50 |
| Neutral | oscuro | 1280 | 0,005 a 0,083 | 2,42 |
| Neutral | oscuro | 375 | 0,007 a 0,074 | 2,18 |

En claro la banda varía hasta 5,8 veces (foto neutral). Ningún color de texto pasa 4,5:1 en toda esa banda, así que la regla «nada de texto sobre el marco» es necesaria, no estética. El botón principal del encabezado sí va sobre el marco, pero tiene relleno opaco propio.

### 3. Controles flotantes (`.ctrl`) con texto encima

Barra superior: etiquetas sin seleccionar (`--ink-2`, texto) e ícono de buscar (`--ink`, 3:1). A 375 px la navegación de la barra superior se oculta, y solo quedan el ícono y el avatar.
Barra inferior (solo 375 px): etiquetas e íconos sin seleccionar, ambos en `--ink-2`. Las etiquetas miden 11,25 px y deben llegar a 4,5:1.
Aviso: mensaje (`--ink`, texto) e ícono de visto bueno (`--ok`, 3:1).
Botones de vidrio: «Ver todas» y «Cancelar» (`--ink`, texto).

| Empresa | Tema | Ancho | Barra sup. `--ink-2` | Barra sup. ícono | Barra inf. `--ink-2` | Aviso `--ink` | Aviso ícono | Botón de vidrio | Resultado |
|---|---|---|---|---|---|---|---|---|---|
| Segurex | claro | 1280 | 5,65 | 7,76 | no aplica | 8,97 | 3,76 | 10,98 | pasa |
| Segurex | claro | 375 | sin navegación | 7,75 | 6,86 | 8,87 | 3,72 | 17,32 | pasa |
| Segurex | oscuro | 1280 | 9,34 | 11,89 | no aplica | 7,16 | 3,71 | 11,33 | pasa |
| Segurex | oscuro | 375 | sin navegación | 11,53 | 4,90 | 5,95 | 3,08 | 13,56 | pasa |
| Derivados | claro | 1280 | 5,77 | 7,92 | no aplica | 9,44 | 3,96 | 10,94 | pasa |
| Derivados | claro | 375 | sin navegación | 9,54 | 7,04 | 8,02 | 3,37 | 17,17 | pasa |
| Derivados | oscuro | 1280 | 8,81 | 11,21 | no aplica | 7,23 | 3,75 | 11,44 | pasa |
| Derivados | oscuro | 375 | sin navegación | 11,88 | 5,03 | 5,94 | 3,08 | 12,85 | pasa |
| Neutral | claro | 1280 | 4,78 | 6,56 | no aplica | 6,80 | 3,98 | 9,01 | pasa |
| Neutral | claro | 375 | sin navegación | 7,26 | 5,33 | 5,43 | 3,18 | 17,31 | pasa |
| Neutral | oscuro | 1280 | 8,65 | 11,00 | no aplica | 9,20 | 4,77 | 12,18 | pasa |
| Neutral | oscuro | 375 | sin navegación | 11,20 | 6,58 | 6,23 | 3,23 | 13,29 | pasa |

### 4. Opción seleccionada (texto blanco sobre el color de la empresa)

| Empresa | Ancho | Área del texto (peor píxel) | Píldora entera sin 2 px de borde | Contra el relleno sólido `--btn` |
|---|---|---|---|---|
| Segurex (`#C6531C`, ambos temas) | 1280 | 4,98 | 4,68 | 4,51 |
| Segurex (`#C6531C`, ambos temas) | 375 | 4,71 | 4,32 | 4,51 |
| Derivados (`#0B5FA5`, ambos temas) | 1280 | 7,11 | 6,77 | 6,57 |
| Derivados (`#0B5FA5`, ambos temas) | 375 | 6,86 | 6,17 | 6,57 |
| Neutral claro (`#17191C`) | 1280 / 375 | 17,96 / 17,79 | 17,61 / 15,91 | 17,61 |
| Neutral oscuro (`#F2F2EF`, texto `#17191C`) | 1280 / 375 | 11,63 / 11,06 | 10,50 / 10,51 | 15,70 |

Se confirman 4,51 y 6,57 contra el relleno sólido. Bajo el texto el degradado solo oscurece, así que el valor medido es igual o mayor. El 4,32 de Segurex a 375 aparece solo en el filo superior claro de la píldora, donde no hay texto.

## Ajustes hechos

Todos van en `index.html`, en un bloque nuevo junto a las reglas del marco, con alcance `:where([data-look='liquido'][data-marco='on'])`. `:where()` conserva la especificidad de las reglas de B, así que los respaldos de transparencia reducida siguen ganando por orden. Se verificó que A · Ventana, C · Cristal y B sin marco conservan sus valores, y que con transparencia reducida el vidrio vuelve a ser sólido.

| Variable | Dónde | Antes | Después | Razón antes | Razón después |
|---|---|---|---|---|---|
| `--ok` | tema claro, todas las empresas | `#1E7B45` | `#186237` | píldora Pagada 3,73 a 3,84; texto de tendencia 4,34 a 4,47 | 5,22 a 5,37; 6,06 a 6,25 |
| `--warn` | tema claro, todas las empresas | `#8A5A00` | `#7C5100` | píldora Por aprobar 4,24 a 4,36 | 4,95 a 5,09 |
| `--ink-2` dentro de `.ctrl` | tema claro, todas las empresas | `#45484E` | `#303237` | barra superior 3,41 (neutral), 4,04 (Segurex), 4,12 (Derivados); barra inferior neutral 3,81 | 4,78 / 5,65 / 5,77; 5,33 |
| `--ok` dentro de `.toast` | neutral claro | `#186237` (heredado) | `#124A29` | ícono del aviso 1,63 (con `#1E7B45`) | 3,18 |
| `--ink-2` dentro de `.ctrl` | tema oscuro, todas las empresas | `#C9CBD0` | `#D6D8DC` | barra inferior 4,31 (Segurex), 4,42 (Derivados), 4,30 (neutral) | 4,90 / 5,03 / 6,58 |
| `--ctrl-bg` | neutral oscuro | `rgb(34 35 40 / .55)` | `rgb(34 35 40 / .72)` | texto del aviso 3,93; ícono 2,04 (a 375 px, sobre una zona clara del contenido que pasa por detrás) | 6,23; 3,23 |

Con estos cambios, el ícono del aviso en claro también subió en Segurex (de 2,66 a 3,72) y en Derivados (de 2,41 a 3,37).

Criterio: se oscurecieron colores de texto en vez de aclarar el vidrio, porque el usuario pidió menos brillo. El único tinte que cambió fue el de los controles de neutral oscuro, y se hizo más oscuro. El color de la empresa sigue solo en la opción seleccionada y en el botón principal.

## Lo que no se midió

- Las pantallas Solicitudes (tabla, chips de filtro, barra de acciones en lote), Componentes, Terceros, Correos e Inicio de sesión.
- Ventanas emergentes y hojas (detalle, ajustes, compartir), menús, paleta de comandos y tooltips.
- Estados de foco, paso del puntero, deshabilitado y error de campo.
- El borde de los campos (`--field-edge`, 3:1), las barras del gráfico, el avatar y la barra de la galería (`.lab`), que no es parte de la app.
- El perfil táctil (`pointer: coarse`): desenfoque más liviano y sin lente. Se midió con puntero fino y lente activa.
- Navegadores sin lente (Safari, Firefox): solo desenfoque.
- Densidad de píxeles distinta de 1 y otras fotos de fondo distintas de la foto fija de cada empresa.
- Las posiciones de desplazamiento son muestras (2 por panel, 5 para los controles fijos). Un punto entre dos muestras puede quedar algo por debajo.

## Inicio de sesión sobre cada foto del carrusel (quinta ronda)

Fecha: 2026-12-04. Alcance: dirección B con marco, inicio de sesión, 3 empresas, 2 temas, 1280 × 800 y 375 × 812, **cada foto del carrusel** (Segurex 2, Derivados 3, Neutral 1). Se midió con la lente activa y puntero fino.

Método: el mismo de arriba. La foto se fijó con el carrusel en pausa, y se ocultó el texto de la tarjeta y del pie sin tocar el vidrio. En la tarjeta se excluyeron el botón principal (relleno opaco propio) y el logo. En el pie, 3 posiciones de desplazamiento (arriba, centro y abajo); en la tarjeta, 2. Se descartaron 3 px del borde y las esquinas redondeadas.

Colores: en la tarjeta, el título (`--ink`) y los textos secundarios (`--ink-2`: «Solicitudes de pago», la línea de valor y la ayuda, todos del mismo color). En el pie, la razón social y los enlaces (`--ink`), la versión (`--ink-2` de `.ctrl`) y el botón «Pausar fondo» (`--ink`, texto e ícono).

| Empresa | Tema | Ancho | Foto | Tarjeta `--ink` | Tarjeta `--ink-2` | Pie `--ink` | Pie versión `--ink-2` | Botón de pausa | Resultado |
|---|---|---|---|---|---|---|---|---|---|
| Segurex | claro | 1280 | 1 | 12,21 | 6,36 | 8,59 | 6,26 | 8,59 | pasa |
| Segurex | claro | 1280 | 2 | 12,19 | 6,35 | 7,87 | 5,73 | 7,87 | pasa |
| Segurex | claro | 375 | 1 | 12,42 | 6,46 | 9,15 | 6,67 | 9,15 | pasa |
| Segurex | claro | 375 | 2 | 12,27 | 6,39 | 8,05 | 5,86 | 8,05 | pasa |
| Segurex | oscuro | 1280 | 1 | 12,46 | 8,61 | 11,58 | 9,10 | 11,58 | pasa |
| Segurex | oscuro | 1280 | 2 | 12,45 | 8,60 | 11,18 | 8,79 | 11,18 | pasa |
| Segurex | oscuro | 375 | 1 | 12,49 | 8,63 | 10,89 | 8,56 | 10,89 | pasa |
| Segurex | oscuro | 375 | 2 | 12,78 | 8,83 | 10,84 | 8,52 | 10,84 | pasa |
| Derivados | claro | 1280 | 1 | 11,59 | 6,03 | 7,75 | 5,65 | 7,75 | pasa |
| Derivados | claro | 1280 | 2 | 11,84 | 6,16 | 8,20 | 5,97 | 8,20 | pasa |
| Derivados | claro | 1280 | 3 | 11,60 | 6,04 | 8,50 | 6,19 | 8,50 | pasa |
| Derivados | claro | 375 | 1 | 11,40 | 5,94 | 7,82 | 5,70 | 7,82 | pasa |
| Derivados | claro | 375 | 2 | 12,00 | 6,25 | 9,29 | 6,77 | 9,29 | pasa |
| Derivados | claro | 375 | 3 | 11,52 | 6,00 | 8,27 | 6,02 | 8,27 | pasa |
| Derivados | oscuro | 1280 | 1 | 12,73 | 8,79 | 12,06 | 9,47 | 12,06 | pasa |
| Derivados | oscuro | 1280 | 2 | 12,75 | 8,81 | 11,40 | 8,96 | 11,40 | pasa |
| Derivados | oscuro | 1280 | 3 | 12,73 | 8,79 | 11,69 | 9,19 | 11,69 | pasa |
| Derivados | oscuro | 375 | 1 | 12,88 | 8,90 | 11,06 | 8,69 | 11,06 | pasa |
| Derivados | oscuro | 375 | 2 | 12,74 | 8,80 | 11,10 | 8,73 | 11,10 | pasa |
| Derivados | oscuro | 375 | 3 | 12,71 | 8,78 | 11,38 | 8,95 | 11,38 | pasa |
| Neutral | claro | 1280 | 1 | 10,17 | 5,30 | 6,58 | 4,79 | 6,58 | pasa |
| Neutral | claro | 375 | 1 | 10,99 | 5,72 | 6,54 | 4,76 | 6,54 | pasa |
| Neutral | oscuro | 1280 | 1 | 8,83 | 6,10 | 11,89 | 9,34 | 11,89 | pasa |
| Neutral | oscuro | 375 | 1 | 9,25 | 6,39 | 12,03 | 9,46 | 12,03 | pasa |

Mínimos: 5,30:1 en la tarjeta (Neutral claro, 1280) y 4,76:1 en el pie (versión, Neutral claro, 375). No hubo que ajustar el velo de ninguna empresa.

**Error encontrado al medir.** En la primera corrida, el pie de Derivados oscuro bajó a 4,03:1 (`--ink`) y 3,16:1 (versión), y el de Neutral claro a 3,60:1. La causa: sin `--photo-filter` (Derivados oscuro, Neutral), el contenedor de las fotos no formaba su propio contexto de apilamiento, y la capa visible (`z-index: 1`) quedaba por encima del velo. Se corrigió con `z-index: 0` en `.canvas__fotos`. Los valores de la tabla son posteriores a la corrección.

No se midió: las otras pantallas sobre las fotos 2 y 3, porque solo rotan en el inicio de sesión; el perfil táctil; la foto a mitad del fundido (las dos fotos mezcladas durante 800 ms; se espera un valor cercano al de las dos fotos, pero no se comprobó).

## Sexta ronda: componentes para Gestor de Cartera (pedido 004)

Fecha: 2026-12-09. Alcance: dirección B con marco, pantalla Cartera y panel de soporte abierto, 3 empresas, 2 temas, 1280 × 800 y 375 × 812. Lente activa y puntero fino; movimiento reducido, para que nada esté a mitad de una animación. Script: Playwright con Edge, `contraste.js` del área temporal de la sesión.

Método: el de arriba, con dos diferencias:

- Se mide la caja de cada elemento nuevo, no la superficie entera. En el texto se toma solo el área de las letras (un `Range` sobre su contenido), como en la tabla 4. Así, en el botón de vidrio no entran el borde especular ni las puntas redondeadas.
- El contenido de la página se midió con el centro del elemento al 35 % y al 65 % de la ventana, lejos de la barra de la galería y de la barra inferior del celular. El panel o la hoja, una vez centrado dentro de sí.

Se ocultó el texto (`color: transparent`, íconos `visibility: hidden`) sin tocar el vidrio, el campo ni el fondo translúcido de los avisos. El valor es el peor píxel.

No hay colores nuevos: los componentes usan `--ink`, `--ink-2`, `--warn`, `--ok`, `--crit` y `--line`. Lo que se mide es cada uno en su lugar nuevo.

### Texto (4,5:1)

| Empresa | Tema | Ancho | Aviso del campo `--warn` | Signo $ `--ink-2` | Fila de soporte `--ink-2` | Línea del envío `--ink-2` | Contador `--ink` | Botón de vidrio `--ink` | Visor «1 de 3» `--ink-2` | Visor % `--ink-2` | Aviso de duplicado `--ink` | Resultado |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| Segurex | claro | 1280 | 5,93 | 9,09 | 7,89 | 7,82 | 15,05 | 17,46 | 8,11 | 8,13 | 13,27 | pasa |
| Segurex | claro | 375 | 6,01 | 9,03 | 7,06 | 7,95 | 15,27 | 17,46 | 8,06 | 7,90 | 13,15 | pasa |
| Segurex | oscuro | 1280 | 8,15 | 9,54 | 10,01 | 10,04 | 14,86 | 14,83 | 9,20 | 10,37 | 10,76 | pasa |
| Segurex | oscuro | 375 | 8,11 | 9,64 | 8,96 | 9,94 | 14,63 | 14,83 | 10,35 | 10,03 | 10,61 | pasa |
| Derivados | claro | 1280 | 5,92 | 9,09 | 7,76 | 7,74 | 15,03 | 17,46 | 8,11 | 8,03 | 13,43 | pasa |
| Derivados | claro | 375 | 5,85 | 9,01 | 7,01 | 7,80 | 15,02 | 17,46 | 8,05 | 7,90 | 13,15 | pasa |
| Derivados | oscuro | 1280 | 8,04 | 10,66 | 10,06 | 10,15 | 14,69 | 13,94 | 9,25 | 10,26 | 10,74 | pasa |
| Derivados | oscuro | 375 | 8,16 | 10,74 | 9,00 | 9,93 | 14,69 | 13,94 | 10,04 | 9,83 | 10,60 | pasa |
| Neutral | claro | 1280 | 5,73 | 9,08 | 7,94 | 7,66 | 15,15 | 17,46 | 8,11 | 7,55 | 12,98 | pasa |
| Neutral | claro | 375 | 5,73 | 9,09 | 7,04 | 7,66 | 14,73 | 17,46 | 8,10 | 7,90 | 13,15 | pasa |
| Neutral | oscuro | 1280 | 8,22 | 9,55 | 10,01 | 10,09 | 14,69 | 14,50 | 9,20 | 10,51 | 10,76 | pasa |
| Neutral | oscuro | 375 | 8,13 | 9,54 | 8,97 | 9,92 | 14,54 | 14,50 | 10,37 | 10,03 | 10,61 | pasa |

### Íconos y barra (3:1)

| Empresa | Tema | Ancho | Ícono del aviso `--warn` | Ícono Enviados `--ok` | Ícono Rebotados `--warn` | Ícono Fallidos `--crit` | Barra `--ink-2` | Ícono de botón del visor `--ink` | Resultado |
|---|---|---|---|---|---|---|---|---|---|
| Segurex | claro | 1280 | 6,12 | 6,43 | 5,94 | 5,89 | 6,29 | 16,85 | pasa |
| Segurex | claro | 375 | 6,03 | 6,41 | 6,05 | 5,67 | 6,46 | 15,04 | pasa |
| Segurex | oscuro | 1280 | 8,15 | 7,53 | 8,38 | 6,63 | 7,42 | 15,19 | pasa |
| Segurex | oscuro | 375 | 8,22 | 7,67 | 8,20 | 6,75 | 7,34 | 14,35 | pasa |
| Derivados | claro | 1280 | 6,19 | 6,48 | 5,90 | 5,73 | 6,31 | 16,85 | pasa |
| Derivados | claro | 375 | 5,90 | 6,29 | 5,89 | 5,53 | 6,34 | 15,04 | pasa |
| Derivados | oscuro | 1280 | 8,04 | 7,62 | 8,24 | 6,63 | 7,32 | 14,85 | pasa |
| Derivados | oscuro | 375 | 8,22 | 7,62 | 8,16 | 6,71 | 7,24 | 14,06 | pasa |
| Neutral | claro | 1280 | 6,13 | 6,64 | 5,95 | 5,55 | 6,11 | 16,75 | pasa |
| Neutral | claro | 375 | 6,22 | 6,60 | 6,11 | 5,87 | 6,21 | 15,04 | pasa |
| Neutral | oscuro | 1280 | 8,23 | 7,62 | 8,23 | 6,80 | 7,44 | 15,34 | pasa |
| Neutral | oscuro | 375 | 8,14 | 7,54 | 8,22 | 6,63 | 7,33 | 14,35 | pasa |

Mínimos: texto 5,73:1 («Aviso del campo de pesos», Neutral claro, 1280); íconos y barra 5,53:1 («Ícono Fallidos», Derivados claro, 375). Todo pasa y no hubo que ajustar colores.

**Error encontrado al medir.** En la primera corrida, el botón de vidrio salió en 3,82:1 en el tema oscuro y el aviso del campo en 1,20:1. No eran fallas de color:

- El botón: la medición tomaba la caja entera, con el borde especular claro, que no lleva texto.
- El aviso: con `scrollIntoView({ block: 'start' })` el elemento quedaba debajo de la barra fija de la galería, que tiene los interruptores naranjas.

Los valores de las tablas son los de la segunda corrida, con el método corregido.

No se midió:

- La lista de fallidos y rebotados: usa los mismos colores de las píldoras y de `--ink-2` sobre la superficie densa, ya medidos en la tabla 1.
- El fondo del lienzo del visor: no lleva texto, y la foto o el PDF van encima.
- La pantalla completa del visor (es el mismo diálogo con marco y superficie densa).
- El perfil táctil, Safari y Firefox.

## Séptima ronda: componentes para Gestor de Contabilidad (pedido 037)

Fecha: 2026-12-11. Alcance: dirección B con marco, pantalla Contabilidad con el panel abierto (ítems AP-1042 y AP-1039, todas las rondas abiertas), el diálogo del motivo con el error a la vista, la bandeja con el panel cerrado y la sección nueva de Componentes. 3 empresas, 2 temas, 1280 × 800 y 375 × 812. Lente activa y puntero fino; movimiento reducido y transiciones apagadas, para que nada esté a mitad de una animación. Script: Playwright con Edge, `contraste.js` del área temporal de la sesión.

Método: el de la sexta ronda.

- Se mide solo el área de las letras de cada elemento (un `Range` sobre su contenido). En los íconos y en los puntos de la línea de tiempo, su caja.
- Se ocultó el texto (`color: transparent`, íconos y puntos `visibility: hidden`) sin tocar el vidrio, la superficie densa ni el fondo translúcido de las píldoras.
- Cada elemento se midió con su centro al 35 % y al 65 % de lo que se desplaza: el contenido del panel (sin contar el pie fijo) o la ventana. En la bandeja, primero se centró la fila dentro de la tabla, debajo del encabezado fijo. Se tomaron el primero, el del medio y el último de cada tipo. El valor es el peor píxel.

No hay colores nuevos: los componentes usan `--ink`, `--ink-2`, `--ok`, `--warn`, `--crit`, `--info` y `--line`. Lo que se mide es cada uno en su lugar nuevo, y el vidrio del panel ahora pintado en `::before` (ver el README, «Panel lateral»).

### Texto de la hoja y de la línea de tiempo (4,5:1)

| Empresa | Tema | Ancho | Subtítulo `--ink-2` | Paso y ronda `--ink-2` | Etiqueta de dato `--ink-2` | Resumen de ronda `--ink-2` | Acción `--ink` | Persona y hora `--ink-2` | Motivo `--ink` | «Motivo» `--ink-2` | Nota `--ink-2` | Regla `--ink-2` | Resultado |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| Segurex | claro | 1280 | 7,60 | 7,99 | 7,97 | 7,87 | 15,70 | 8,18 | 13,47 | 7,28 | 8,12 | 8,12 | pasa |
| Segurex | claro | 375 | 7,54 | 8,19 | 7,87 | 8,06 | 15,39 | 8,06 | 13,32 | 7,15 | 8,00 | 8,07 | pasa |
| Segurex | oscuro | 1280 | 10,18 | 10,50 | 10,50 | 10,47 | 15,17 | 10,48 | 12,97 | 9,23 | 10,48 | 10,48 | pasa |
| Segurex | oscuro | 375 | 9,80 | 10,61 | 10,38 | 10,46 | 15,03 | 10,46 | 13,11 | 9,07 | 10,38 | 10,47 | pasa |
| Derivados | claro | 1280 | 7,57 | 8,04 | 7,97 | 7,74 | 15,70 | 8,19 | 13,43 | 7,28 | 8,19 | 8,18 | pasa |
| Derivados | claro | 375 | 7,55 | 8,24 | 7,75 | 7,89 | 15,03 | 7,89 | 13,32 | 7,01 | 7,82 | 7,94 | pasa |
| Derivados | oscuro | 1280 | 9,94 | 10,25 | 10,17 | 10,16 | 14,70 | 10,17 | 12,69 | 8,89 | 10,17 | 10,17 | pasa |
| Derivados | oscuro | 375 | 9,69 | 10,26 | 10,16 | 10,25 | 14,67 | 10,26 | 12,69 | 8,89 | 10,14 | 10,14 | pasa |
| Neutral | claro | 1280 | 7,34 | 7,95 | 7,89 | 7,93 | 15,70 | 8,19 | 13,23 | 7,28 | 8,18 | 8,18 | pasa |
| Neutral | claro | 375 | 7,59 | 8,19 | 7,99 | 8,04 | 15,20 | 7,97 | 13,57 | 7,15 | 7,97 | 7,99 | pasa |
| Neutral | oscuro | 1280 | 9,32 | 10,60 | 10,49 | 10,48 | 15,17 | 10,48 | 12,95 | 9,23 | 10,48 | 10,48 | pasa |
| Neutral | oscuro | 375 | 9,80 | 10,60 | 10,46 | 10,46 | 15,05 | 10,46 | 13,13 | 9,08 | 10,41 | 10,49 | pasa |

### Píldoras de estado y botones del pie (4,5:1)

| Empresa | Tema | Ancho | «Por decidir» `--warn` | Píldora `--warn` | Píldora `--ok` | Píldora `--info` | Píldora `--crit` | Devolver `--ink` | Rechazar `--crit` | Aprobar, blanco | Resultado |
|---|---|---|---|---|---|---|---|---|---|---|---|
| Segurex | claro | 1280 | 5,27 | 5,36 | 5,60 | 6,96 | 4,65 | 15,46 | 6,20 | 4,92 | pasa |
| Segurex | claro | 375 | 5,37 | 5,29 | 5,55 | 6,90 | 4,75 | 15,46 | 6,20 | 4,92 | pasa |
| Segurex | oscuro | 1280 | 6,24 | 6,21 | 5,81 | 8,02 | 5,23 | 4,75 | 7,00 | 4,92 | pasa |
| Segurex | oscuro | 375 | 6,32 | 6,17 | 5,81 | 7,93 | 5,30 | 4,75 | 7,00 | 4,92 | pasa |
| Derivados | claro | 1280 | 5,27 | 5,36 | 5,60 | 7,00 | 4,74 | 15,46 | 6,20 | 7,09 | pasa |
| Derivados | claro | 375 | 5,37 | 5,17 | 5,40 | 6,75 | 4,77 | 15,46 | 6,20 | 7,09 | pasa |
| Derivados | oscuro | 1280 | 6,20 | 6,19 | 5,66 | 7,87 | 5,27 | 4,75 | 6,79 | 7,09 | pasa |
| Derivados | oscuro | 375 | 6,29 | 6,20 | 5,67 | 7,89 | 5,27 | 4,75 | 6,79 | 7,09 | pasa |
| Neutral | claro | 1280 | 5,26 | 5,36 | 5,60 | 7,00 | 4,58 | 15,46 | 6,20 | 17,80 | pasa |
| Neutral | claro | 375 | 5,42 | 5,27 | 5,51 | 6,88 | 4,78 | 15,46 | 6,20 | 17,80 | pasa |
| Neutral | oscuro | 1280 | 6,23 | 6,21 | 5,81 | 8,02 | 5,28 | 4,75 | 7,00 | 11,98 | pasa |
| Neutral | oscuro | 375 | 6,32 | 6,23 | 5,82 | 8,04 | 5,30 | 4,75 | 7,00 | 11,98 | pasa |

### Bandeja, diálogo del motivo y Componentes (4,5:1)

| Empresa | Tema | Ancho | Fila: ítem `--ink` | Fila: concepto `--ink-2` | Fila: recibido `--ink-2` | Fila: píldora `--warn` | Página `--ink-2` | Conteo `--ink-2` | Diálogo: texto `--ink-2` | Diálogo: ayuda `--ink-2` | Diálogo: error `--crit` | Componentes: persona y hora | Componentes: resumen | Componentes: regla | Resultado |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| Segurex | claro | 1280 | 15,03 | 7,82 | 7,76 | 5,07 | 7,84 | 7,69 | 7,90 | 7,90 | 5,63 | 7,82 | 7,77 | 7,77 | pasa |
| Segurex | claro | 375 | 15,27 | 7,90 | 8,11 | 5,33 | 7,83 | 7,97 | 8,20 | 8,26 | 5,84 | 7,97 | 7,98 | 6,94 | pasa |
| Segurex | oscuro | 1280 | 15,03 | 10,01 | 10,13 | 6,10 | 10,27 | 10,15 | 10,61 | 10,71 | 7,01 | 10,04 | 10,04 | 10,04 | pasa |
| Segurex | oscuro | 375 | 14,52 | 10,01 | 10,01 | 5,94 | 10,15 | 10,01 | 10,48 | 10,61 | 6,94 | 9,93 | 10,01 | 8,32 | pasa |
| Derivados | claro | 1280 | 15,02 | 7,75 | 7,84 | 5,13 | 8,03 | 8,25 | 7,90 | 7,90 | 5,63 | 7,75 | 7,75 | 7,75 | pasa |
| Derivados | claro | 375 | 15,00 | 7,80 | 7,80 | 5,11 | 7,75 | 7,82 | 8,19 | 8,26 | 5,84 | 7,75 | 7,75 | 6,90 | pasa |
| Derivados | oscuro | 1280 | 14,72 | 10,15 | 10,03 | 6,02 | 10,17 | 9,93 | 10,28 | 10,37 | 6,84 | 10,04 | 10,17 | 10,05 | pasa |
| Derivados | oscuro | 375 | 14,69 | 10,15 | 9,93 | 6,02 | 10,15 | 10,06 | 10,27 | 10,28 | 6,78 | 10,07 | 10,07 | 8,35 | pasa |
| Neutral | claro | 1280 | 15,15 | 7,89 | 7,53 | 5,00 | 7,89 | 7,53 | 7,90 | 7,90 | 5,63 | 7,75 | 7,74 | 7,75 | pasa |
| Neutral | claro | 375 | 15,69 | 7,62 | 7,69 | 5,02 | 7,53 | 7,67 | 8,20 | 8,26 | 5,84 | 7,60 | 8,04 | 6,72 | pasa |
| Neutral | oscuro | 1280 | 14,61 | 10,04 | 10,25 | 6,03 | 10,17 | 10,64 | 10,61 | 10,71 | 7,01 | 10,04 | 10,04 | 10,04 | pasa |
| Neutral | oscuro | 375 | 14,52 | 10,04 | 9,92 | 5,85 | 10,16 | 10,27 | 10,48 | 10,61 | 6,94 | 9,92 | 10,13 | 8,48 | pasa |

### Íconos y puntos (3:1)

| Empresa | Tema | Ancho | Ícono `--ok` | Ícono `--warn` | Ícono `--info` | Ícono `--crit` | Punto `--ok` | Punto `--warn` | Punto `--info` | Punto `--crit` | Flecha de ronda `--ink-2` | Ícono del error `--crit` | Componentes: ícono `--ok` | Componentes: punto `--info` | Resultado |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| Segurex | claro | 1280 | 5,60 | 5,36 | 6,96 | 4,65 | 6,66 | 6,23 | 8,26 | 5,68 | 7,97 | 5,63 | 5,45 | 7,83 | pasa |
| Segurex | claro | 375 | 5,55 | 5,30 | 6,90 | 4,75 | 6,51 | 6,09 | 8,07 | 5,66 | 8,02 | 5,89 | 5,50 | 7,96 | pasa |
| Segurex | oscuro | 1280 | 5,82 | 6,22 | 8,02 | 5,29 | 7,96 | 8,59 | 10,61 | 6,93 | 10,49 | 7,08 | 5,62 | 10,14 | pasa |
| Segurex | oscuro | 375 | 5,82 | 6,17 | 8,01 | 5,30 | 7,94 | 8,57 | 10,58 | 6,99 | 10,56 | 7,08 | 5,62 | 10,22 | pasa |
| Derivados | claro | 1280 | 5,60 | 5,36 | 7,00 | 4,74 | 6,64 | 6,22 | 8,24 | 5,56 | 7,80 | 5,63 | 5,34 | 7,89 | pasa |
| Derivados | claro | 375 | 5,50 | 5,20 | 6,81 | 4,78 | 6,42 | 6,02 | 7,97 | 5,68 | 7,95 | 5,89 | 5,43 | 7,75 | pasa |
| Derivados | oscuro | 1280 | 5,66 | 6,19 | 7,87 | 5,27 | 7,70 | 8,31 | 10,26 | 6,78 | 10,26 | 6,85 | 5,66 | 10,17 | pasa |
| Derivados | oscuro | 375 | 5,67 | 6,21 | 7,89 | 5,28 | 7,70 | 8,31 | 10,26 | 6,77 | 10,25 | 6,84 | 5,67 | 10,15 | pasa |
| Neutral | claro | 1280 | 5,60 | 5,36 | 7,00 | 4,68 | 6,66 | 6,23 | 8,26 | 5,78 | 8,04 | 5,63 | 5,70 | 8,27 | pasa |
| Neutral | claro | 375 | 5,55 | 5,32 | 6,95 | 4,82 | 6,55 | 6,14 | 8,13 | 5,78 | 8,11 | 5,89 | 5,28 | 8,19 | pasa |
| Neutral | oscuro | 1280 | 5,82 | 6,22 | 8,02 | 5,29 | 7,96 | 8,59 | 10,61 | 6,85 | 10,38 | 7,08 | 5,64 | 10,16 | pasa |
| Neutral | oscuro | 375 | 5,82 | 6,15 | 8,04 | 5,30 | 7,88 | 8,50 | 10,50 | 6,94 | 10,50 | 7,08 | 5,63 | 10,04 | pasa |

Mínimos: texto 4,58:1 (píldora `--crit`, Neutral claro, 1280); íconos y puntos 4,65:1 (ícono `--crit`, Segurex claro, 1280). Todo pasa y no hubo que ajustar colores. El margen más corto es la píldora `--crit` en el tema claro (4,58 a 4,75), como la píldora «Devuelta» de la primera ronda.

**Lo que marcó axe-core y no se confirmó.** axe marcó como graves dos casos en el tema oscuro: el filtro elegido «Por decidir» (4,42:1) y una píldora `--ok` de la línea de tiempo en Componentes (4,47:1). axe calcula el fondo sin ver lo que hay detrás del vidrio. Medidos a través del vidrio real:

- El filtro elegido: 5,53:1 o más en el tema oscuro y 6,21:1 o más en el claro. Es el estilo de filtro que ya existía; el de Solicitudes recibe la misma marca de axe.
- La píldora `--ok`: 5,40:1 o más en el panel y 5,28:1 o más el ícono en Componentes, que tiene el mismo color y el mismo fondo que su palabra.

**Errores del script, corregidos antes de esta tabla.** En la primera corrida salieron valores de 1,38 y 2,59 en las filas de la bandeja, y 18,37 en el filtro elegido. No eran fallas de color:

- Las filas: las de abajo quedaban fuera del área visible de la tabla, que se desplaza dentro de sí misma, y se medía lo que había debajo.
- El filtro: su color tiene transición, y al leerlo justo después de mostrar el texto salía el color de partida (transparente).

No se midió:

- El visor de soporte dentro del panel: es el mismo componente de la sexta ronda, ya medido.
- El panel no modal y el panel de ejemplo de Componentes: el mismo vidrio y la misma superficie que el panel medido.
- Las direcciones A y C, el perfil táctil, Safari y Firefox.
