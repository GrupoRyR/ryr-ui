<!DOCTYPE html>
{{-- Review gallery of the 2.2.0 designs, rendered by tests/browser/render.php into gallery.html from the real
     components (no Laravel at test time). The browser smoke test also runs on it. ?brand=…&theme=…&item=… pick the
     scene. Spanish copy: it is what the user reads. Invented data only. --}}
@php
    $at = fn (string $t) => "2026-12-{$t}-05:00";
    $ev = fn (string $t, string $status, ?string $person, string $action, array $extra = []) => ['at' => $at($t), 'status' => $status, 'person' => $person, 'action' => $action] + $extra;
    $long = 'El centro de costo no corresponde: la factura es de la planta y llegó con el de la sede administrativa. Corrige el centro de costo a CC-4120-PLANTA-MANTENIMIENTO-PREVENTIVO-MONTACARGAS-FASE-2 y vuelve a enviarla. Si el cambio lo pidió el área, adjunta el correo con la autorización.';
    $rule = 'Monto mayor a $ 20.000.000';
    $items = [
        'AP-1042' => [
            'title' => 'AP-1042 · Mantenimiento de montacargas', 'origin' => 'Tesorería · SP-2291', 'supplier' => 'Taller Industrial Ejemplo S.A.S.',
            'amount' => '$ 24.860.000', 'step' => 'Aprobación de monto', 'status' => ['pending', 'Por decidir'], 'date' => '10 dic',
            'rounds' => [
                [
                    $ev('02T09:15:00', 'received', 'Carlos Méndez', 'Recibido de Tesorería, versión 1'),
                    $ev('02T09:15:00', 'step', 'Sistema', 'Empezó la revisión contable'),
                    $ev('03T11:02:00', 'returned', 'Andrea Ríos', 'Devolvió en la revisión contable', ['reason' => 'El valor no coincide con la orden de compra OC-5531 ($ 23.900.000). Adjunta la orden ajustada o la nota crédito del proveedor.']),
                    $ev('03T11:02:00', 'delivered', 'Sistema', 'Resultado enviado a Tesorería'),
                ],
                [
                    $ev('05T16:20:00', 'resubmitted', 'Carlos Méndez', 'Reenviado desde Tesorería, versión 2'),
                    $ev('05T16:20:00', 'step', 'Sistema', 'Empezó la revisión contable'),
                    $ev('08T08:47:00', 'approved', 'Laura Gómez', 'Aprobó la revisión contable', ['on_behalf_of' => 'Andrea Ríos']),
                    $ev('08T08:47:00', 'step', 'Sistema', 'Empezó la aprobación de monto', ['rule' => $rule, 'rule_version' => 3]),
                    $ev('09T15:30:00', 'returned', 'Marta Salazar', 'Devolvió en la aprobación de monto', ['reason' => $long]),
                    $ev('09T15:30:00', 'retrying', 'Sistema', 'Resultado enviado a Tesorería', ['note' => 'Tesorería no respondió; se reintentó a las 3:35 p. m.']),
                    $ev('09T15:35:00', 'delivered', 'Sistema', 'Resultado enviado a Tesorería'),
                ],
                ['result' => 'pending', 'events' => [
                    $ev('10T10:05:00', 'resubmitted', 'Carlos Méndez', 'Reenviado desde Tesorería, versión 3'),
                    $ev('10T10:05:00', 'step', 'Sistema', 'Empezó la revisión contable'),
                    $ev('10T14:12:00', 'approved', 'Andrea Ríos', 'Aprobó la revisión contable'),
                    $ev('10T14:12:00', 'step', 'Sistema', 'Empezó la aprobación de monto', ['rule' => $rule, 'rule_version' => 3]),
                ]],
            ],
        ],
        'AP-1051' => [
            'title' => 'AP-1051 · Repuestos de bandas', 'origin' => 'Compras · OC-6120', 'supplier' => 'Suministros Andinos de Prueba S.A.S.',
            'amount' => '$ 3.215.400', 'step' => 'Revisión contable', 'status' => ['pending', 'Por decidir'], 'date' => '11 dic',
            'rounds' => [[
                $ev('11T15:42:00', 'received', 'Diana Prieto', 'Recibido de Compras, versión 1'),
                $ev('11T15:42:00', 'step', 'Sistema', 'Empezó la revisión contable'),
            ]],
        ],
        'AP-1039' => [
            'title' => 'AP-1039 · Asesoría jurídica', 'origin' => 'Compras · OC-6001', 'supplier' => 'Consultores Ficticios Ltda.',
            'amount' => '$ 9.800.000', 'step' => 'Revisión contable', 'status' => ['returned', 'Rechazado'], 'date' => '6 dic',
            'rounds' => [[
                $ev('04T09:00:00', 'received', 'Diana Prieto', 'Recibido de Compras, versión 1'),
                $ev('04T09:00:00', 'step', 'Sistema', 'Empezó la revisión contable'),
                $ev('06T10:20:00', 'rejected', 'Andrea Ríos', 'Rechazó en la revisión contable', ['reason' => 'El contrato venció en octubre y no hay otrosí. Compras debe tramitar uno nuevo.']),
                $ev('06T10:50:00', 'failed', 'Sistema', 'Resultado enviado a Compras', ['note' => 'Falló después de 5 intentos. Soporte TI ya tiene el aviso.']),
            ]],
        ],
        'AP-1047' => [
            'title' => 'AP-1047 · Arriendo de bodega', 'origin' => 'Tesorería · SP-2302', 'supplier' => 'Inmobiliaria Ejemplo S.A.S.',
            'amount' => '$ 12.000.000', 'step' => '—', 'status' => ['scheduled', 'Retirado'], 'date' => '8 dic',
            'rounds' => [[
                $ev('07T11:00:00', 'received', 'Carlos Méndez', 'Recibido de Tesorería, versión 1'),
                $ev('08T09:30:00', 'withdrawn', 'Carlos Méndez', 'Retirado por Tesorería', ['note' => 'Se pagará con la factura de enero.']),
            ]],
        ],
    ];
    $companies = fn (string $active) => [
        ['brand' => 'segurex', 'action' => '?brand=segurex', 'active' => $active === 'segurex'],
        ['brand' => 'derivados', 'action' => '?brand=derivados', 'active' => $active === 'derivados'],
        ['brand' => 'neutral', 'name' => 'Todas', 'action' => '?brand=neutral', 'active' => $active === 'neutral'],
    ];
@endphp
<html lang="es" @ryrHtmlAttributes('segurex')>
<head>
<meta charset="utf-8">
<link rel="icon" href="data:,">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title>ryr/ui 2.2.0 · diseños para aprobar</title>
<script>{!! app(\Ryr\Ui\AssetManager::class)->antiFlash() !!}</script>
<script>
  // Gallery only: ?brand= and ?theme= pick the scene (the app prints them with @ryrHtmlAttributes).
  (function () {
    var q = new URLSearchParams(location.search), h = document.documentElement;
    if (/^(segurex|derivados|neutral)$/.test(q.get('brand') || '')) h.dataset.brand = q.get('brand');
    if (/^(light|dark)$/.test(q.get('theme') || '')) h.dataset.theme = q.get('theme');
  })();
</script>
<link rel="stylesheet" href="../../dist/ryr.css">
<style>
  /* Gallery only: layout of the review notes. Package variables only. */
  .g-row { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
  .g-note { font-size: .87rem; color: var(--ryr-ink-2); max-width: 75ch; }
  .g-list { margin: 0; padding-left: 1.3em; display: grid; gap: 6px; max-width: 80ch; }
  .g-code { font-family: ui-monospace, Consolas, monospace; font-size: .84rem; overflow-wrap: anywhere; }
  .g-data { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 16px; margin: 0; }
  .g-data > div { display: grid; gap: 0; min-width: 0; }
  .g-data dt { font-size: .82rem; color: var(--ryr-ink-2); }
  .g-data dd { margin: 0; font-weight: 700; overflow-wrap: anywhere; }
  .g-data .g-wide { grid-column: 1 / -1; }
  .g-scroll { height: 140px; overflow: auto; padding: 10px 12px; border-radius: var(--ryr-radius-m); box-shadow: inset 0 0 0 1px var(--ryr-border); }
  .g-tall { height: 900px; }
</style>
</head>
<body>
<script>
  // Gallery only: an ?item= of the sample inbox opens the panel (in the app, the server renders it open).
  document.addEventListener('ryr-sheet-missing', function (e) {
    if (['AP-1042', 'AP-1051', 'AP-1039', 'AP-1047'].indexOf(e.detail.id) >= 0) { e.preventDefault(); window.__openItem = e.detail.id; }
  });
</script>
<x-ryr::shell>
    <x-slot:topbar>
        <strong>Contabilidad</strong>
        <x-ryr::segmented label="Secciones" mode="nav" :glass="false" class="ryr-topbar__nav" selected="bandeja">
            <x-ryr::segmented.option value="bandeja" href="#bandeja">Bandeja</x-ryr::segmented.option>
            <x-ryr::segmented.option value="piezas" href="#empresa">Piezas</x-ryr::segmented.option>
        </x-ryr::segmented>
        <span class="ryr-topbar__spacer"></span>
        <x-ryr::company-switch id="empresa-switch" :companies="$companies('segurex')" />
        <x-ryr::theme-toggle id="tema" />
        <x-ryr::button variant="ghost" icon="user" label="Cuenta de Laura Gómez" popovertarget="cuenta" id="abrir-cuenta" />
    </x-slot:topbar>
    <x-slot:tabbar>
        <x-ryr::segmented label="Secciones en el celular" mode="nav" :glass="false" selected="bandeja">
            <x-ryr::segmented.option value="bandeja" href="#bandeja" icon="list">Bandeja</x-ryr::segmented.option>
            <x-ryr::segmented.option value="piezas" href="#empresa" icon="grid">Piezas</x-ryr::segmented.option>
            {{-- «Más» opens a menu above the bar: a button, since popovertarget does not work on a link. --}}
            <button type="button" class="ryr-seg__opt" popovertarget="mas" id="abrir-mas">{!! \Ryr\Ui\Support\Icons::svg('more', 18) !!}<span>Más</span></button>
        </x-ryr::segmented>
    </x-slot:tabbar>

    <x-ryr::page-header title="ryr/ui 2.2.0: diseños para aprobar" context="Galería" description="Cinco piezas nuevas para Gestor de Contabilidad, SGX Gastos y las demás apps. Nada se publica sin tu sí. Datos de ejemplo, inventados." />

    <x-ryr::panel as="section" aria-labelledby="h-revisar">
        <div class="ryr-stack">
            <h2 id="h-revisar">Cómo revisar</h2>
            <div class="g-row">
                <x-ryr::segmented label="Empresa de la galería" mode="nav" id="g-marca">
                    <x-ryr::segmented.option value="segurex" href="?brand=segurex">Segurex</x-ryr::segmented.option>
                    <x-ryr::segmented.option value="derivados" href="?brand=derivados">SDC</x-ryr::segmented.option>
                    <x-ryr::segmented.option value="neutral" href="?brand=neutral">Neutral</x-ryr::segmented.option>
                </x-ryr::segmented>
                <x-ryr::transparency-toggle />
            </div>
            <ul class="g-list">
                <li>Mira cada pieza en las tres empresas (arriba), en claro y oscuro (el sol o la luna de la barra) y con la ventana angosta como un celular (menos de 700 px).</li>
                <li>En la barra de arriba ya están tres piezas nuevas: el cambio de empresa, el botón de tema y el menú de la cuenta.</li>
                <li>Prueba con el teclado: Tab, Enter y Esc.</li>
            </ul>
            <h3>Lo que decides tú</h3>
            <ol class="g-list" id="decisiones">
                <li>Si cada diseño va así a 2.2.0: cambio de empresa, botón de tema, menú, línea de tiempo y panel lateral.</li>
                <li>«Todas» en el cambio de empresa: propongo un disco blanco con un ícono neutro de capas, sin marca de empresa. La otra opción es solo la palabra «Todas», pero en el celular quedaría sin ícono.</li>
                <li>Ancho del panel lateral en escritorio: 600 px (propuesto, deja unos 540 px para un soporte) o 720 px (el PDF se lee más grande, pero tapa más de media bandeja a 1280 px).</li>
                <li>Panel en escritorio, por defecto: modal (propuesto, como pidió Contabilidad: el foco queda adentro) o no modal (la lista sigue usable al lado, como en Cartera). En el celular siempre es modal.</li>
                <li>Orden de la línea de tiempo: del más antiguo al más reciente (propuesto, como se lee un historial) o lo más reciente arriba.</li>
                <li>Tono de «Devuelto» en la línea de tiempo: amarillo de atención (propuesto: se corrige y se reenvía). En Solicitudes, «Devuelta» es rojo.</li>
                <li>«Atrás» del navegador con el panel abierto: sale de la bandeja (propuesto) o cierra el panel (cada ítem abierto quedaría en el historial).</li>
            </ol>
        </div>
    </x-ryr::panel>

    <x-ryr::panel as="section" aria-labelledby="h-empresa" id="empresa">
        <div class="ryr-stack">
            <h2 id="h-empresa">1. Cambio de empresa</h2>
            <p class="g-note">Está en la barra de arriba. Solo lo ve quien trabaja para 2 o más empresas. Cada opción es un formulario que envía la elección al servidor con su llave de seguridad y recarga la sesión; nunca cambia solo el color en el navegador. La opción elegida es la píldora del color de la empresa. «Todas» es la vista Neutral, de las dos empresas a la vez, y no lleva marca de empresa. En el celular quedan solo las marcas; el nombre lo sigue leyendo el lector de pantalla.</p>
            <p class="g-note"><strong>Solo en la galería:</strong> elegir otra empresa recarga esta página con su color, para que veas cómo queda.</p>
            <p class="g-note"><strong>Frente al diseño aprobado el 2026-12-04</strong> (cuarta ronda, selector de «Multiempresa»): igual en marcas sobre disco blanco, píldora del color de la empresa con texto blanco, sin vidrio propio dentro de la barra y solo marcas en el celular. Nuevo: la opción «Todas» en Neutral, con el ícono de capas en vez de una marca. Cambió: cada opción es un formulario que va al servidor (en la galería eran botones que solo cambiaban el color), como pide la regla del cambio de empresa.</p>
            <x-ryr::alert variant="info" title="Para las apps">Cada app da la dirección de cada empresa y marca la activa: <span class="g-code">&lt;x-ryr::company-switch :companies="[…]" /&gt;</span>. Con una sola empresa no se pinta nada.</x-ryr::alert>
        </div>
    </x-ryr::panel>

    <x-ryr::panel as="section" aria-labelledby="h-tema" id="tema-seccion">
        <div class="ryr-stack">
            <h2 id="h-tema">2. Botón de tema</h2>
            <p class="g-note">El sol o la luna de la barra. El ícono y el nombre dicen lo que hace el clic: «Cambiar a modo oscuro» o «Cambiar a modo claro». La elección queda guardada en el navegador y se aplica antes de pintar la página, así que nunca destella el otro tema. Si la app quiere, también la guarda en la cuenta de la persona. Sin elección, la página sigue al sistema operativo. Sin JavaScript el botón no aparece.</p>
            <p class="g-note"><strong>Frente al diseño aprobado el 2026-12-04</strong> (botón de tema de la galería): igual en el sol y la luna. Cambió: va sin vidrio propio porque vive dentro de la barra, que ya es vidrio (nunca vidrio sobre vidrio), y el ícono muestra el tema al que se cambia, como el botón local de SGX Gastos.</p>
            <div class="g-row"><span class="g-note">El mismo botón, aquí:</span><x-ryr::theme-toggle id="tema-2" /></div>
        </div>
    </x-ryr::panel>

    <x-ryr::panel as="section" aria-labelledby="h-menu" id="menu-seccion">
        <div class="ryr-stack">
            <h2 id="h-menu">3. Menú</h2>
            <p class="g-note">Un menú flotante con marco de vidrio y fondo denso. Se abre junto a su botón y se cierra con Esc, tocando fuera o al elegir algo; el foco vuelve al botón. Sirve para la cuenta (arriba a la derecha), para «Más» en el celular y para las acciones de una fila. Abre bien aunque la página esté desplazada: ese era el defecto que reportó SGX Gastos.</p>
            <p class="g-note"><strong>Frente al diseño aprobado el 2026-12-04</strong> (menú de la pantalla «Componentes»): igual en el marco de vidrio con fondo denso, esquinas concéntricas de 22 y 14 px y la apertura de .94 a 1. Cambió: se coloca junto a su botón y se da vuelta hacia arriba si no cabe, se cierra al elegir, y nunca abre fuera de la pantalla.</p>
            <div class="g-row">
                <x-ryr::button icon="more" popovertarget="acciones" id="abrir-acciones">Más acciones</x-ryr::button>
                <x-ryr::button icon="columns" popovertarget="columnas" id="abrir-columnas">Columnas</x-ryr::button>
            </div>
        </div>
    </x-ryr::panel>

    <x-ryr::panel as="section" aria-labelledby="h-linea" id="linea">
        <div class="ryr-stack">
            <h2 id="h-linea">4. Línea de tiempo</h2>
            <p class="g-note">Lo que le pasó a un ítem, en orden, dentro del mismo detalle. Agrupa por ronda: la más reciente abierta y las anteriores se abren al tocarlas. Cada evento dice la acción, el estado con ícono y palabra, la persona y la hora de Bogotá; si aplica, el motivo, «en reemplazo de», una nota y la regla con su versión. Los motivos largos nunca se cortan. Funciona sin JavaScript.</p>
            <p class="g-note"><strong>Frente al diseño aprobado el 2026-12-04</strong> (pantalla «Contabilidad», séptima ronda): igual. Mismas rondas, estados, colores, hora de Bogotá y motivo sin cortar.</p>
            <h3>AP-1042: tres rondas</h3>
            <x-ryr::timeline label="Historial de AP-1042" id="linea-1042" :rounds="$items['AP-1042']['rounds']" />
            <h3>AP-1051: recién llegado</h3>
            <x-ryr::timeline label="Historial de AP-1051" :rounds="$items['AP-1051']['rounds']" />
        </div>
    </x-ryr::panel>

    <x-ryr::panel as="section" :backing="false" aria-labelledby="h-bandeja" id="bandeja">
        <x-ryr::backing>
            <div class="ryr-stack">
                <h2 id="h-bandeja">5. Panel lateral: bandeja de aprobación</h2>
                <p class="g-note">Abre el detalle sin salir de la bandeja: el filtro, la página y el desplazamiento quedan como estaban. En escritorio sale por la derecha (600 px); en el celular es una hoja desde abajo. Esc o «Cerrar» lo cierran y el foco vuelve a la fila. La dirección queda con <span class="g-code">?item=AP-1042</span>, así un enlace del Portal o de un correo abre la bandeja con el panel abierto. «Devolver» y «Rechazar» abren encima el diálogo del motivo.</p>
                <p class="g-note"><strong>Frente al diseño aprobado el 2026-12-04</strong> (pantalla «Contabilidad», séptima ronda): igual en 600 px a la derecha, hoja desde abajo en el celular, vidrio solo en el marco, pie fijo con los botones y modal por defecto. Cambió: el encabezado con «Cerrar» queda fijo al desplazar, y al cruzar los 700 px el panel sigue abierto en el otro modo en vez de cerrarse.</p>
                <div class="g-row">
                    <span class="g-note">Solo galería, para comparar:</span>
                    <x-ryr::segmented label="Panel en escritorio" name="modo" selected="always" id="g-modo">
                        <x-ryr::segmented.option value="always">Modal</x-ryr::segmented.option>
                        <x-ryr::segmented.option value="auto">No modal</x-ryr::segmented.option>
                    </x-ryr::segmented>
                </div>
            </div>
        </x-ryr::backing>
        <x-ryr::table caption="Ítems por decidir">
            <x-slot:head>
                <x-ryr::table.column>Ítem</x-ryr::table.column>
                <x-ryr::table.column>Proveedor</x-ryr::table.column>
                <x-ryr::table.column align="end">Valor</x-ryr::table.column>
                <x-ryr::table.column>Estado</x-ryr::table.column>
            </x-slot:head>
            @foreach ($items as $code => $item)
            <x-ryr::table.row>
                <x-ryr::table.cell><a href="?item={{ $code }}" data-ryr-open="detalle" data-ryr-item="{{ $code }}" id="fila-{{ $code }}">{{ $code }}</a></x-ryr::table.cell>
                <x-ryr::table.cell>{{ $item['supplier'] }}</x-ryr::table.cell>
                <x-ryr::table.cell align="end">{{ $item['amount'] }}</x-ryr::table.cell>
                <x-ryr::table.cell><x-ryr::status :variant="$item['status'][0]">{{ $item['status'][1] }}</x-ryr::status></x-ryr::table.cell>
            </x-ryr::table.row>
            @endforeach
        </x-ryr::table>
    </x-ryr::panel>

    <x-ryr::panel as="section" aria-labelledby="h-desplazar">
        <div class="ryr-stack g-tall" style="align-content:start">
            <h2 id="h-desplazar">Prueba de desplazamiento</h2>
            <p class="g-note">Este bloque alto deja la página desplazada para probar que el menú abre junto a su botón.</p>
            <div class="g-row"><x-ryr::button icon="more" popovertarget="acciones" id="abrir-acciones-abajo">Más acciones</x-ryr::button></div>
        </div>
    </x-ryr::panel>

    <x-ryr::menu id="cuenta" label="Cuenta">
        <x-ryr::menu.heading>Laura Gómez · Contabilidad</x-ryr::menu.heading>
        <x-ryr::menu.item href="#perfil" icon="user">Mi perfil</x-ryr::menu.item>
        <x-ryr::menu.item href="#linea" icon="clock" :current="true">Historial</x-ryr::menu.item>
        <x-ryr::menu.separator />
        <form method="POST" action="#salir"><x-ryr::menu.item type="submit" icon="logout">Cerrar sesión</x-ryr::menu.item></form>
    </x-ryr::menu>
    <x-ryr::menu id="mas" label="Más" placement="up">
        <x-ryr::menu.item href="#tema-seccion" icon="sun">Tema</x-ryr::menu.item>
        <x-ryr::menu.item href="#menu-seccion" icon="sliders">Ajustes</x-ryr::menu.item>
        <form method="POST" action="#salir"><x-ryr::menu.item type="submit" icon="logout">Cerrar sesión</x-ryr::menu.item></form>
    </x-ryr::menu>
    <x-ryr::menu id="acciones" label="Acciones de AP-1042">
        <x-ryr::menu.item icon="eye">Ver soporte</x-ryr::menu.item>
        <x-ryr::menu.item icon="clock">Programar pago</x-ryr::menu.item>
        <x-ryr::menu.item icon="x" variant="danger">Devolver</x-ryr::menu.item>
    </x-ryr::menu>
    <x-ryr::menu id="columnas" label="Columnas visibles" placement="start">
        <x-ryr::menu.heading>Columnas visibles</x-ryr::menu.heading>
        <div class="ryr-stack" style="padding:4px 12px 8px">
            <x-ryr::checkbox name="col[]" value="proveedor" label="Proveedor" :checked="true" />
            <x-ryr::checkbox name="col[]" value="valor" label="Valor" :checked="true" />
            <x-ryr::checkbox name="col[]" value="paso" label="Paso" />
        </div>
    </x-ryr::menu>

    <x-ryr::sheet id="detalle" title="AP-1042 · Mantenimiento de montacargas" subtitle="Tesorería · SP-2291" deep-link="item" :tall="true">
        @foreach ($items as $code => $item)
        <div class="ryr-stack" data-item-block="{{ $code }}" data-title="{{ $item['title'] }}" data-subtitle="{{ $item['origin'] }}" @unless ($loop->first) hidden @endunless>
            <div class="g-row"><x-ryr::status :variant="$item['status'][0]">{{ $item['status'][1] }}</x-ryr::status><span class="g-note">Paso: {{ $item['step'] }}</span></div>
            <dl class="g-data">
                <div class="g-wide"><dt>Proveedor</dt><dd>{{ $item['supplier'] }}</dd></div>
                <div><dt>Valor</dt><dd class="ryr-num">{{ $item['amount'] }}</dd></div>
                <div><dt>Llegó</dt><dd>{{ $item['date'] }}</dd></div>
            </dl>
            @if ($loop->first)
            <h3>Soporte</h3>
            <x-ryr::viewer id="detalle-visor" :files="[['url' => 'fixtures/viewer/comprobante.png', 'name' => 'comprobante.png', 'label' => 'Foto del comprobante de ejemplo']]" label="Soporte de {{ $code }}" />
            @endif
            <h3>Historial</h3>
            <x-ryr::timeline :label="'Historial de '.$code" :rounds="$item['rounds']" />
        </div>
        @endforeach
        <x-slot:footer>
            <x-ryr::button data-ryr-open="motivo" data-accion="Devolver" id="hoja-devolver">Devolver</x-ryr::button>
            <x-ryr::button variant="danger" data-ryr-open="motivo" data-accion="Rechazar">Rechazar</x-ryr::button>
            <x-ryr::button variant="primary" id="hoja-aprobar">Aprobar</x-ryr::button>
        </x-slot:footer>
    </x-ryr::sheet>

    <x-ryr::dialog id="motivo" title="Devolver AP-1042" description="El motivo es obligatorio y le llega a quien lo envió.">
        <x-ryr::textarea name="motivo" id="motivo-texto" label="Motivo" hint="Di qué hay que corregir." />
        <x-slot:footer>
            <x-ryr::button variant="ghost" data-ryr-close>Cancelar</x-ryr::button>
            <x-ryr::button variant="primary" data-ryr-close="enviar" id="motivo-enviar">Enviar</x-ryr::button>
        </x-slot:footer>
    </x-ryr::dialog>
</x-ryr::shell>
<script src="../../dist/ryr.js" defer></script>
<script>
  // Gallery only: fills the sample panel, switches modal / non-modal, and answers the decision buttons with a toast.
  document.addEventListener('DOMContentLoaded', function () {
    var sheet = document.getElementById('detalle');
    var show = function (id) {
      var block = sheet.querySelector('[data-item-block="' + id + '"]');
      if (!block) return;
      sheet.querySelectorAll('[data-item-block]').forEach(function (b) { b.hidden = b !== block; });
      document.getElementById('detalle-title').textContent = block.dataset.title;
      document.getElementById('detalle-subtitle').textContent = block.dataset.subtitle;
      document.getElementById('motivo-title').textContent = 'Devolver ' + id;
    };
    sheet.addEventListener('ryr-sheet-open', function (e) { if (e.detail.id) show(e.detail.id); });
    document.getElementById('g-modo').addEventListener('ryr-change', function (e) { sheet.dataset.modal = e.detail.value; });
    document.querySelectorAll('[data-accion]').forEach(function (b) {
      b.addEventListener('click', function () { document.getElementById('motivo-title').textContent = b.dataset.accion + ' ' + (sheet.dataset.item || 'AP-1042'); });
    });
    document.getElementById('hoja-aprobar').addEventListener('click', function () {
      var id = sheet.dataset.item || 'AP-1042';
      sheet.close();
      Ryr.toast({ message: id + ' aprobado', undo: function () { Ryr.toast(id + ' vuelve a estar por decidir'); } });
    });
    document.getElementById('motivo').addEventListener('close', function (e) {
      if (e.target.returnValue === 'enviar') Ryr.toast('Motivo enviado (solo galería)');
    });
    // The page's brand: the gallery's own chooser and the company switch mark it (the app's server does that).
    var brand = document.documentElement.dataset.brand;
    document.querySelectorAll('#g-marca .ryr-seg__opt').forEach(function (a) {
      if (a.dataset.value === brand) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
    });
    document.querySelectorAll('.ryr-company__opt').forEach(function (b) {
      if (b.dataset.brandOption === brand) b.setAttribute('aria-current', 'true'); else b.removeAttribute('aria-current');
    });
    // A static page cannot take the POST: the gallery reloads itself with the chosen brand instead.
    document.querySelectorAll('.ryr-company__form').forEach(function (f) {
      f.addEventListener('submit', function (e) {
        e.preventDefault();
        var u = new URL(location.href);
        u.searchParams.set('brand', new URL(f.action).searchParams.get('brand'));
        u.searchParams.delete('item');
        location.href = u.href;
      });
    });
    document.querySelectorAll('form[action^="#"]').forEach(function (f) {
      f.addEventListener('submit', function (e) { e.preventDefault(); Ryr.toast('Solo galería: aquí se cerraría la sesión.'); });
    });
    var start = function () { if (window.__openItem && sheet.ryrSheet) { sheet.ryrSheet.open(window.__openItem, null); show(window.__openItem); } };
    if (sheet.ryrSheet) start(); else setTimeout(start, 0);
  });
</script>
</body>
</html>
