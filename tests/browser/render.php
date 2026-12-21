<?php

// Renders tests/browser/kitchen-sink.blade.php with the package components into kitchen-sink.html, and the 2.2.0
// review gallery tests/browser/gallery.blade.php into gallery.html.
// Run after a change to a component: php tests/browser/render.php (composer run kitchen-sink).

require __DIR__.'/../../vendor/autoload.php';

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

$case = new class('kitchenSink') extends Ryr\Ui\Tests\TestCase
{
    public function build(): string
    {
        $this->setUp();

        $errors = new ViewErrorBag;
        $errors->put('default', new MessageBag([
            'proveedor' => ['Escribe el proveedor o su NIT.'],
            'monto' => ['El monto debe ser mayor que cero.'],
        ]));
        view()->share('errors', $errors);

        $rows = [
            ['Transportes Sabana', 'Fletes de noviembre', '$ 8.450.000', 'pending', 'Por aprobar'],
            ['Papelería Andina', 'Resmas y tóner', '$ 1.230.500', 'scheduled', 'Programada'],
            ['Energía del Norte', 'Factura de octubre', '$ 23.900.000', 'paid', 'Pagada'],
            ['Grúas Funza', 'Alquiler de montacargas', '$ 4.100.000', 'returned', 'Devuelta'],
        ];
        $paginator = new LengthAwarePaginator($rows, 36, 4, 1, ['path' => '#solicitudes']);

        // Bulk progress: the gallery run at 84 of 104 (its poll returns fixtures/bulk-run-finished.json) and the
        // same run still scheduled, in a hidden section the smoke test drives with update().
        config(['app.timezone' => 'America/Bogota']);
        $envio = json_decode((string) file_get_contents(__DIR__.'/fixtures/bulk-run-sending.json'), true);
        $programado = ['status' => 'scheduled', 'finished_at' => null, 'retries' => 0, 'failures' => [],
            'counts' => ['pending' => 104, 'no_email' => 14, 'excluded' => 18]] + $envio;

        // Viewer: the support with a photo stored sideways, a small photo and a 2-page PDF (fixtures/viewer, made by
        // fixtures/make-viewer-fixtures.mjs), and a second support to check that two viewers stay independent.
        $soporte = [
            ['url' => 'fixtures/viewer/recibo-de-lado.png', 'name' => 'recibo-de-lado.png', 'label' => 'Foto del recibo de consignación, tomada de lado'],
            ['url' => 'fixtures/viewer/comprobante.png', 'name' => 'comprobante.png', 'label' => 'Foto del comprobante de transferencia'],
            ['url' => 'fixtures/viewer/extracto.pdf', 'name' => 'extracto.pdf', 'label' => 'Extracto bancario de ejemplo, 2 páginas'],
            ['name' => 'sin-url.jpg'],
        ];
        $otro = [$soporte[1], $soporte[0]];

        $html = Blade::render((string) file_get_contents(__DIR__.'/kitchen-sink.blade.php'), compact('rows', 'paginator', 'envio', 'programado', 'soporte', 'otro'), deleteCachedView: true);

        return preg_replace("/[ \t]+\n/", "\n", $html) ?? $html;
    }
};

file_put_contents(__DIR__.'/kitchen-sink.html', $case->build());
echo "tests/browser/kitchen-sink.html written\n";

// The 2.2.0 review gallery: its sample data lives in the template.
$gallery = Blade::render((string) file_get_contents(__DIR__.'/gallery.blade.php'), [], deleteCachedView: true);
file_put_contents(__DIR__.'/gallery.html', preg_replace("/[ \t]+\n/", "\n", $gallery) ?? $gallery);
echo "tests/browser/gallery.html written\n";
