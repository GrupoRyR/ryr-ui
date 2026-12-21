# Fundamentos de `ryr/ui`: de dónde salen las decisiones

`ryr/ui` implementa el estándar `marca-ryr` 2.0. Este documento explica de dónde sale ese estándar y qué parte de la investigación ya está en el código.

## La investigación

La investigación de front end, experiencia de usuario y vidrio líquido se hizo entre el 2026-12-04 y el 2026-12-11. Está copiada completa en [`docs/investigacion/2026-12-04-front-end/`](investigacion/2026-12-04-front-end/):

| Archivo | Qué tiene |
|---|---|
| [`README.md`](investigacion/2026-12-04-front-end/README.md) | La galería, las tres direcciones (A Ventana, B Líquido, C Cristal), cada ajuste que pidió el usuario y las rondas de componentes por app |
| [`index.html`](investigacion/2026-12-04-front-end/index.html) | La galería aprobada. Se abre en Chrome o Edge; la refracción real solo se ve en Chromium |
| [`investigacion-repos-sistemas.md`](investigacion/2026-12-04-front-end/investigacion-repos-sistemas.md) | Repositorios y sistemas de diseño públicos revisados, y las 12 mejoras propuestas para `ryr/ui` |
| [`investigacion-skill-2.md`](investigacion/2026-12-04-front-end/investigacion-skill-2.md) | La segunda investigación para `marca-ryr` 2.0: vidrio líquido en la web (respuesta al tocar, brillo especular, CSS nuevo) |
| [`investigacion-carrusel-rendimiento.md`](investigacion/2026-12-04-front-end/investigacion-carrusel-rendimiento.md) | El carrusel de fotos del inicio de sesión y su costo en rendimiento |
| [`medicion-contraste.md`](investigacion/2026-12-04-front-end/medicion-contraste.md) | El contraste medido a través del vidrio, por marca y tema |
| [`ronda3-investigacion.md`](investigacion/2026-12-04-front-end/ronda3-investigacion.md) | La tercera ronda: subida de archivos, enlaces para terceros y correos |

Es una copia de lo aprobado y no se edita. Un cambio de criterio va al estándar `marca-ryr` y a este documento.

## Lo que decidió el usuario

- **2026-12-04:** dirección B «Líquido», con el marco de Ventana (`data-look="liquido"`, `data-marco="on"` en la galería).
- **Reglas que salen de sus ajustes:**
  - El marco es el único vidrio del componente. Nunca hay vidrio sobre vidrio, y el marco no lleva texto.
  - Las esquinas son concéntricas: el marco mide 22 px y el interior 14 px.
  - La opción elegida en un menú o control segmentado es una píldora del color de la empresa con texto blanco. El marco nunca lleva el tinte de la empresa.
  - El mate va solo en el velo de la foto. En Derivados oscuro, el velo es azul marino.
- **Fuente de las reglas:** el estándar `marca-ryr` 2.0, en el repositorio privado `GrupoRyR/skills` (`marca-ryr/`). Sus archivos `tokens.md`, `vidrio.md`, `componentes.md`, `patrones.md`, `rendimiento.md` y `verificacion.md` son las reglas; esta investigación es el porqué.

## Las 12 mejoras de la investigación y su estado

Fuente: sección 2 de [`investigacion-repos-sistemas.md`](investigacion/2026-12-04-front-end/investigacion-repos-sistemas.md). Estado al 2026-12-21, versión 2.1.4.

| # | Mejora | Estado | Dónde está |
|---|---|---|---|
| 1 | Tokens DTCG como fuente única, compilados con Style Dictionary a `--ryr-*` por marca × tema | Aplicada | `tokens/`, `tokens/ryr.resolver.json`, `build/tokens.mjs` |
| 2 | Tres niveles de tokens: primitivo, semántico y componente | Aplicada | `tokens/primitive/`, `tokens/semantic/`, `tokens/component/` |
| 3 | Escalas por marca con roles fijos y prueba automática de contraste AA | En parte: la prueba de contraste corre en cada build (2.2.0 suma el ícono de «Todas» sobre su disco); las escalas tienen solo los pasos que se usan (3, 9 y 11), no los 12; 2.2.0 no agrega pasos | `tokens/primitive/color.json`, `build/contrast.test.mjs` |
| 4 | Tokens de movimiento y elevación, `prefers-reduced-motion` e interruptor de transparencia | Aplicada | `tokens/primitive/motion.json`, `shadow.json`, `transparency-toggle` |
| 5 | API Blade al estilo Flux: `variant`, `size`, `icon`, `label`, carga automática | Aplicada | `resources/views/components/` (`button`, `field`, `input`…) |
| 6 | Errores al estilo GOV.UK: resumen con foco, error junto al campo, «Error: » en el título | Aplicada | `error-summary`, `error`, `field` |
| 7 | JS con `data-module` y `Ryr.createAll(scope)` idempotente, mejora progresiva | Aplicada | `resources/js/` |
| 8 | Primitivas nativas: `<dialog>`, `popover`, `role=switch` | Aplicada en 2.2.0 (por aprobar): `popover` llega con `menu`; `sheet` también es un `<dialog>` nativo | `dialog`, `switch`, `menu`, `sheet` |
| 9 | Medición de la velocidad real en los equipos (web-vitals, p75 de INP, LCP y CLS) | Pendiente: después de la 2.3.0 | — |
| 10 | Playwright con axe-core por marca × tema × ancho | Aplicada | `tests/browser/smoke.mjs` (375 y 1280 px) |
| 11 | Lighthouse CI en cada PR, con presupuestos de tamaño | Pendiente: después de la 2.3.0. Los presupuestos ya se revisan en el build | `build/assets.mjs` (`ryr.css` ≤ 50 KB y `ryr.js` ≤ 30 KB, gzip) |
| 12 | `@blaze` en componentes hoja y Speculation Rules solo `prefetch` | Pendiente: después de la 2.3.0 | — |

## Lo que viene

- **2.2.0:** `theme-toggle`, `menu`, `timeline`, `sheet` y `company-switch` con la opción «Todas». Parten de la galería aprobada: la pantalla «Contabilidad», el selector de «Multiempresa» y la pantalla «Componentes».
- **2.3.0:** el carrusel del inicio de sesión y la franja inferior, en todas sus variantes, Neutral incluida.
- **Después de la 2.3.0:** las mejoras 9, 11 y 12.

Quien cambie el estado de una mejora actualiza su fila en la tabla, en el mismo PR.
