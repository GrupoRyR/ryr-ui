# Migración de Gestor de Cartera: `x-ui.*` → `x-ryr::*`

Para el coordinador de Gestor de Cartera. Fuente: `estado/integracion/ryr-ui-para-gestor-cartera.md` del centro de oficinas (2026-12-09) y los componentes de `resources/views/components/ui/` de Cartera (rama `main`, solo lectura).

## Antes de empezar

1. Instala el paquete: `"ryr/ui": "^2.1"` con el repositorio VCS del README. El repo es público: no necesita llave, `auth.json` ni `COMPOSER_AUTH`.
2. En el layout: `@ryrHtmlAttributes('segurex', $tema)` en `<html>`, `@ryrStyles` en `<head>` y `@ryrScripts` antes de `</body>`. Cartera no usa Livewire: los módulos arrancan solos al cargar la página.
3. Si Cartera sigue con Tailwind 4, importa el puente después de `tailwindcss`: `@import "../../vendor/ryr/ui/dist/tailwind-theme.css";` y cambia sus colores propios (`text-fg`, `bg-surface`, `text-brand-ink`…) por los del paquete (`text-ryr-ink`, `bg-ryr-backing`, `text-ryr-accent-ink`…).
4. El paquete fija la letra base en 15 px en `<html>` (estándar 2.0). Las medidas de Tailwind en `rem` se encogen un 6 %: revisa márgenes y anchos después del cambio.
5. Cambia un componente a la vez, con su prueba, en una rama de Cartera.

## Equivalencias

| Cartera | Paquete | Qué cambia |
|---|---|---|
| `<x-ui.alert>` | `<x-ryr::alert variant="ok\|warn\|crit\|info" title="…">` | Variantes con nombre de estado |
| `<x-ui.badge-state :state="$estado">` | `<x-ryr::status variant="…">{{ $estado->label() }}</x-ryr::status>` | El color sale de la variante; mapea cada `ClientStatus` a `pending`, `scheduled`, `paid`, `returned`, `ok`, `warn`, `crit` o `info`. Siempre ícono + palabra |
| `<x-ui.button variant="primary" icon="…">` | `<x-ryr::button variant="primary" icon="…">` | `iconOnly` desaparece: sin texto y con `label` es solo ícono. `secondary` es un botón de vidrio |
| `<x-ui.link-button href="…">` | `<x-ryr::button href="…">` | El mismo componente con `href` |
| `<x-ui.card>` | `<x-ryr::panel>` | Marco + respaldo; el texto va siempre en el respaldo |
| `<x-ui.checkbox name label value checked hint>` | `<x-ryr::checkbox name label value :checked hint>` | Mismo contrato, mismo manejo de `old()` |
| `<x-ui.chip>` | `<x-ryr::chip :pressed>` o con `href` y `:current` | |
| `<x-ui.date name label>` | `<x-ryr::input type="date" name label>` | |
| `<x-ui.empty>` | `<x-ryr::empty title description>` + acción en el slot | |
| `<x-ui.input name label hint>` | `<x-ryr::input name label hint>` | Mismo cálculo de id y clave de error (`clientes[0][email]` → `clientes.0.email`). `prefix` y `suffix` todavía no existen: van con `money-input` |
| `<x-ui.modal id title :open>` + `data-modal-open` / `data-modal-close` | `<x-ryr::dialog id title :open>` + `data-ryr-open` / `data-ryr-close` | Cambia el nombre de los atributos que abren y cierran. En el celular sigue centrado (la hoja inferior llega en 2.0.0) |
| `<x-ui.page-header title context description>` + slot `actions` | `<x-ryr::page-header title context description>` + slot `actions` | Mismo contrato |
| `<x-ui.pagination :paginator>` | `<x-ryr::pagination :paginator>` | Mismo contrato; también acepta `cursorPaginate()` |
| `<x-ui.select>` | `<x-ryr::select :options placeholder>` | |
| `<x-ui.textarea>` | `<x-ryr::textarea>` | |
| `<x-ui.table>` | `<x-ryr::table caption>` + `table.column`, `table.row`, `table.cell` | Pasa a tarjetas bajo 600 px de su propio ancho |
| `<x-ui.icon name>` | `<x-ryr::icon name>` | Revisa los nombres: el paquete tiene el set de la galería |
| `<x-ui.money-input>` | `<x-ryr::money-input>` (2.1) | Envía `value` con 2 decimales o menos: con 3 («100.000») se lee como miles |
| `<x-ui.money>` | Sin equivalente en 2.1 | El monto de solo lectura llega con un ticket `request` a `buzon/integracion/`; mientras tanto, el de Cartera con variables del paquete y `TODO(ryr-ui)` |
| `<x-ui.stat>` | Sin equivalente en 2.1 | `kpi` está en el estándar; llega con un ticket |
| `<x-ui.tabs>` | `<x-ryr::segmented mode="nav">` | Si son pestañas de contenido de la misma página, pide el componente |

## Al terminar

- No debe quedar ningún `x-ui.*` que tenga equivalente, ni colores de marca escritos a mano en el CSS de Cartera.
- `<html data-ryr-ui="2.1.0">` visible en cada página.
- Revisa cada pantalla con la lista de `marca-ryr` `verificacion.md` §4: 375 px sin scroll horizontal, los dos temas, teclado, resumen de errores y «Error: » en el título.
