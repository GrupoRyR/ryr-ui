<!DOCTYPE html>
{{-- Kitchen sink for the browser smoke test. Rendered by tests/browser/render.php into kitchen-sink.html,
     which loads the built dist/ files directly (no Laravel at test time). ?brand=…&theme=… pick the scene. --}}
<html lang="es" @ryrHtmlAttributes('segurex', 'light')>
<head>
<meta charset="utf-8">
<link rel="icon" href="data:,">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $errors->any() ? 'Error: ' : '' }}ryr/ui · kitchen sink</title>
<script>
  const q = new URLSearchParams(location.search), h = document.documentElement;
  if (q.get('brand')) h.dataset.brand = q.get('brand');
  if (q.get('theme')) h.dataset.theme = q.get('theme');
</script>
<link rel="stylesheet" href="../../dist/ryr.css">
</head>
<body>
<x-ryr::shell>
    <x-slot:topbar>
        <strong>Tesorería</strong>
        <x-ryr::segmented label="Secciones" mode="nav" :glass="false" class="ryr-topbar__nav" selected="inicio">
            <x-ryr::segmented.option value="inicio" href="#inicio">Inicio</x-ryr::segmented.option>
            <x-ryr::segmented.option value="solicitudes" href="#solicitudes">Solicitudes</x-ryr::segmented.option>
            <x-ryr::segmented.option value="nueva" href="#nueva">Nueva solicitud</x-ryr::segmented.option>
        </x-ryr::segmented>
        <span class="ryr-topbar__spacer"></span>
        <x-ryr::button variant="ghost" icon="search" label="Buscar" />
    </x-slot:topbar>
    <x-slot:tabbar>
        <x-ryr::segmented label="Secciones en el celular" mode="nav" :glass="false" selected="inicio">
            <x-ryr::segmented.option value="inicio" href="#inicio" icon="home">Inicio</x-ryr::segmented.option>
            <x-ryr::segmented.option value="solicitudes" href="#solicitudes" icon="list">Solicitudes</x-ryr::segmented.option>
            <x-ryr::segmented.option value="nueva" href="#nueva" icon="plus">Nueva</x-ryr::segmented.option>
        </x-ryr::segmented>
    </x-slot:tabbar>

    <x-ryr::page-header title="Solicitudes de pago" context="Tesorería" description="Semana del 1 al 5 de diciembre">
        <x-slot:actions>
            <x-ryr::button variant="primary" icon="plus" href="#nueva">Nueva solicitud</x-ryr::button>
        </x-slot:actions>
    </x-ryr::page-header>

    <x-ryr::panel as="section" aria-labelledby="h-botones">
        <div class="ryr-stack">
            <h2 id="h-botones">Botones</h2>
            <div style="display:flex;flex-wrap:wrap;gap:10px">
                <x-ryr::button variant="primary" id="btn-primary">Aprobar pago</x-ryr::button>
                <x-ryr::button>Programar</x-ryr::button>
                <x-ryr::button variant="ghost">Ver soporte</x-ryr::button>
                <x-ryr::button variant="danger" data-ryr-open="anular" id="abrir-dialogo">Anular un pago</x-ryr::button>
                <x-ryr::button variant="primary" :disabled="true">Sin permiso</x-ryr::button>
                <x-ryr::button icon="more" label="Más acciones" />
                <x-ryr::button size="s" icon:trailing="chevron-right">Pequeño</x-ryr::button>
                <x-ryr::button id="lanzar-toast" onclick="Ryr.toast({ message: 'Pago aprobado', undo: () => Ryr.toast('Se deshizo la aprobación') })">Mostrar aviso</x-ryr::button>
            </div>
        </div>
    </x-ryr::panel>

    <x-ryr::panel as="section" aria-labelledby="h-estados">
        <div class="ryr-stack">
            <h2 id="h-estados">Estados y avisos</h2>
            <div style="display:flex;flex-wrap:wrap;gap:8px">
                <x-ryr::status variant="pending">Por aprobar</x-ryr::status>
                <x-ryr::status variant="scheduled">Programada</x-ryr::status>
                <x-ryr::status variant="paid">Pagada</x-ryr::status>
                <x-ryr::status variant="returned">Devuelta</x-ryr::status>
                <x-ryr::status variant="ok" />
                <x-ryr::status variant="warn" />
                <x-ryr::status variant="crit" />
            </div>
            <x-ryr::alert variant="ok" title="Pago aplicado en SAP.">El comprobante ya está en el expediente del proveedor.</x-ryr::alert>
            <x-ryr::alert variant="warn">Los pagos que entren después de las 3:00 p. m. del jueves salen la semana siguiente.</x-ryr::alert>
            <x-ryr::alert variant="crit" title="El banco rechazó el archivo.">La cuenta 4521 está inactiva. Pide al proveedor una certificación nueva.</x-ryr::alert>
            <x-ryr::alert variant="info">Contabilidad revisa el soporte y la causación.</x-ryr::alert>
            <div style="display:flex;flex-wrap:wrap;gap:8px">
                <x-ryr::chip :pressed="true" value="segurex">Segurex</x-ryr::chip>
                <x-ryr::chip value="soporte">Con soporte</x-ryr::chip>
                <x-ryr::chip href="#solicitudes" :current="false">Más de $ 20 M</x-ryr::chip>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:18px;align-items:center">
                <x-ryr::switch name="teams" label="Avisarme por Teams" :checked="true" />
                <x-ryr::transparency-toggle />
                <x-ryr::segmented label="Periodo" name="periodo" selected="semana" id="seg-periodo">
                    <x-ryr::segmented.option value="dia">Día</x-ryr::segmented.option>
                    <x-ryr::segmented.option value="semana">Semana</x-ryr::segmented.option>
                    <x-ryr::segmented.option value="mes">Mes</x-ryr::segmented.option>
                </x-ryr::segmented>
            </div>
        </div>
    </x-ryr::panel>

    <x-ryr::panel as="form" id="nueva" aria-labelledby="h-nueva" novalidate>
        <div class="ryr-stack">
            <h2 id="h-nueva">Nueva solicitud de pago</h2>
            <x-ryr::error-summary />
            <x-ryr::input name="proveedor" label="Proveedor" placeholder="Nombre o NIT" autocomplete="organization" enterkeyhint="next" />
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(220px,100%),1fr));gap:14px">
                <x-ryr::money-input name="monto" label="Monto en pesos" hint="Más de $ 20 M lo aprueba la gerente." enterkeyhint="next" />
                <x-ryr::input name="fecha" label="Fecha de pago" type="date" value="2026-12-11" />
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(220px,100%),1fr));gap:14px">
                <x-ryr::money-input name="abono" label="Abono a FV-10482" hint="Saldo abierto: $ 3.480.000." :max="3480000" :value="4000000" />
                <x-ryr::money-input name="centavos" label="Valor con centavos" hint="Coma para los centavos." :decimals="2" :value="1215500.5" />
            </div>
            <x-ryr::input name="correo" label="Correo de aviso" type="email" value="tesoreria@segurex.com.co" />
            <x-ryr::select name="cc" label="Centro de costo" placeholder="Elige uno" :options="['bog' => 'Operaciones Bogotá', 'com' => 'Comercial', 'fun' => 'Planta Funza']" />
            <x-ryr::upload name="soportes[]" label="Soporte" />
            <x-ryr::textarea name="obs" label="Observaciones" hint="Opcional" />
            <x-ryr::checkbox name="urgente" label="Es urgente" hint="Tesorería lo programa el mismo día." />
            <div style="display:flex;flex-wrap:wrap;justify-content:flex-end;gap:10px">
                <x-ryr::button href="#solicitudes">Cancelar</x-ryr::button>
                <x-ryr::button type="submit" variant="primary">Enviar solicitud</x-ryr::button>
            </div>
        </div>
    </x-ryr::panel>

    <x-ryr::panel as="section" :backing="false" aria-labelledby="h-solicitudes" id="solicitudes">
        <x-ryr::backing><h2 id="h-solicitudes">Solicitudes</h2></x-ryr::backing>
        <x-ryr::table caption="Solicitudes de pago">
            <x-slot:head>
                <x-ryr::table.column>Proveedor</x-ryr::table.column>
                <x-ryr::table.column>Concepto</x-ryr::table.column>
                <x-ryr::table.column align="end">Monto</x-ryr::table.column>
                <x-ryr::table.column>Estado</x-ryr::table.column>
            </x-slot:head>
            @foreach ($rows as $row)
            <x-ryr::table.row :selected="$loop->first">
                <x-ryr::table.cell><strong>{{ $row[0] }}</strong></x-ryr::table.cell>
                <x-ryr::table.cell>{{ $row[1] }}</x-ryr::table.cell>
                <x-ryr::table.cell align="end">{{ $row[2] }}</x-ryr::table.cell>
                <x-ryr::table.cell><x-ryr::status :variant="$row[3]">{{ $row[4] }}</x-ryr::status></x-ryr::table.cell>
            </x-ryr::table.row>
            @endforeach
        </x-ryr::table>
        <x-ryr::backing><x-ryr::pagination :paginator="$paginator" /></x-ryr::backing>
    </x-ryr::panel>

    <x-ryr::panel as="section" aria-labelledby="h-envio">
        <div class="ryr-stack">
            <h2 id="h-envio">Envío de cobro</h2>
            <x-ryr::bulk-progress id="envio-vivo" :run="$envio" :per-minute="25" poll="fixtures/bulk-run-finished.json" :interval="2" retry="#reintentar" />
        </div>
    </x-ryr::panel>

    <div id="envio-oculto-wrap" hidden>
        <x-ryr::panel as="section" aria-labelledby="h-envio-oculto">
            <div class="ryr-stack">
                <h2 id="h-envio-oculto">Envío programado</h2>
                <x-ryr::bulk-progress id="envio-oculto" :run="$programado" :per-minute="25" retry="#reintentar" />
            </div>
        </x-ryr::panel>
    </div>

    <x-ryr::panel as="section" aria-labelledby="h-soporte" id="soportes">
        <div class="ryr-stack">
            <h2 id="h-soporte">Soporte de pago #1041</h2>
            <x-ryr::viewer id="visor-a" :files="$soporte" label="Archivos del soporte #1041" summary="Ferretería El Ejemplo S.A.S. · $ 7.599.750 · pagado el 4 dic 2026" />
            <h3>Soporte #1036</h3>
            <x-ryr::viewer id="visor-b" :files="$otro" label="Archivos del soporte #1036" summary="Ferretería El Ejemplo S.A.S. · $ 7.599.750 · pagado el 2 dic 2026" />
        </div>
    </x-ryr::panel>

    <x-ryr::panel>
        <x-ryr::empty title="Todavía no tienes solicitudes" description="Cuando envíes una, verás aquí en qué paso va." :level="2">
            <x-ryr::button variant="secondary" href="#nueva">Crear la primera</x-ryr::button>
        </x-ryr::empty>
    </x-ryr::panel>

    <x-ryr::dialog id="anular" title="¿Anular el pago a Transportes Sabana?" description="El banco cancela la transferencia de $ 8.450.000 y no se puede deshacer.">
        <p>Si solo quieres frenarlo, devuélvelo a Contabilidad.</p>
        <x-slot:footer>
            <x-ryr::button variant="ghost" data-ryr-close autofocus>Cancelar</x-ryr::button>
            <x-ryr::button variant="danger" data-ryr-close="anular">Anular pago</x-ryr::button>
        </x-slot:footer>
    </x-ryr::dialog>
</x-ryr::shell>
<script src="../../dist/ryr.js" defer></script>
</body>
</html>
