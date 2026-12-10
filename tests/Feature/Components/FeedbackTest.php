<?php

namespace Ryr\Ui\Tests\Feature\Components;

use Illuminate\View\ViewException;
use PHPUnit\Framework\Attributes\DataProvider;
use Ryr\Ui\Tests\TestCase;

class FeedbackTest extends TestCase
{
    public static function statuses(): array
    {
        return [
            'pending' => ['pending', 'ryr-status--warn'],
            'scheduled' => ['scheduled', 'ryr-status--info'],
            'paid' => ['paid', 'ryr-status--ok'],
            'returned' => ['returned', 'ryr-status--crit'],
            'ok' => ['ok', 'ryr-status--ok'],
            'warn' => ['warn', 'ryr-status--warn'],
            'crit' => ['crit', 'ryr-status--crit'],
        ];
    }

    #[DataProvider('statuses')]
    public function test_status_is_always_icon_and_word(string $variant, string $class): void
    {
        $html = $this->render("<x-ryr::status variant=\"{$variant}\">Palabra</x-ryr::status>");
        $s = $this->first($html, '//span[contains(@class,"ryr-status")]');

        $this->assertStringContainsString($class, $s->getAttribute('class'));
        $this->assertSame($variant, $s->getAttribute('data-status'));
        $this->assertSame('true', $s->getElementsByTagName('svg')->item(0)->getAttribute('aria-hidden'));
        $this->assertSame('Palabra', trim($s->textContent));
    }

    public function test_status_has_a_default_word_and_rejects_unknown_variants(): void
    {
        $this->assertStringContainsString('Pagado', $this->render('<x-ryr::status variant="paid" />'));

        $this->expectException(ViewException::class);
        $this->render('<x-ryr::status variant="green">X</x-ryr::status>');
    }

    public function test_alert_has_its_variant_title_and_body(): void
    {
        $html = $this->render('<x-ryr::alert variant="crit" title="El banco rechazó el archivo.">La cuenta 4521 está inactiva.</x-ryr::alert>');
        $a = $this->first($html, '//div[contains(@class,"ryr-alert")]');

        $this->assertSame('ryr-alert ryr-alert--crit', $a->getAttribute('class'));
        $this->assertStringContainsString('El banco rechazó el archivo.', $a->textContent);
        $this->assertStringContainsString('La cuenta 4521 está inactiva.', $a->textContent);
        $this->assertFalse($a->hasAttribute('role'));
    }

    public function test_toast_region_is_a_polite_status_and_prints_given_and_flashed_toasts(): void
    {
        $html = $this->render('<x-ryr::toast :messages="[[\'message\' => \'Pago programado\', \'variant\' => \'ok\'], \'Guardado\']" />');
        $x = $this->dom($html);
        $region = $x->query('//div[contains(@class,"ryr-toasts")]')->item(0);

        $this->assertSame('status', $region->getAttribute('role'));
        $this->assertSame('polite', $region->getAttribute('aria-live'));
        $this->assertSame('ryr-toasts', $region->getAttribute('data-module'));
        $this->assertSame(2, $x->query('//div[contains(@class,"ryr-toast ")]')->length);

        $this->app['session.store']->flash('ryr-toast', 'Solicitud enviada');
        $this->app['request']->setLaravelSession($this->app['session.store']);
        $this->assertStringContainsString('Solicitud enviada', $this->render('<x-ryr::toast />'));
    }

    public function test_error_summary_lists_every_error_with_links_to_the_fields(): void
    {
        $html = $this->render('<x-ryr::error-summary :fields="[\'nit\' => \'f-nit\']" />', [], [
            'proveedor' => ['Escribe el proveedor o su NIT.'],
            'clientes.0.email' => ['Falta el dominio.'],
            'nit' => ['Escribe el NIT.'],
        ]);
        $x = $this->dom($html);
        $box = $x->query('//div[contains(@class,"ryr-error-summary")]')->item(0);

        $this->assertSame('-1', $box->getAttribute('tabindex'));
        $this->assertSame('ryr-error-summary', $box->getAttribute('data-module'));
        $this->assertSame('alert', $x->query('//div[@role="alert"]')->item(0)->getAttribute('role'));
        $this->assertSame('Revisa 3 datos antes de enviar', trim($x->query('//h2')->item(0)->textContent));
        $this->assertSame(['#proveedor', '#clientes-0-email', '#f-nit'], array_map(fn ($a) => $a->getAttribute('href'), iterator_to_array($x->query('//a'))));
    }

    public function test_error_summary_says_one_and_renders_nothing_without_errors(): void
    {
        $this->assertStringContainsString('Revisa 1 dato antes de enviar', $this->render('<x-ryr::error-summary />', [], ['monto' => ['El monto debe ser mayor que cero.']]));
        $this->assertSame('', trim($this->render('<x-ryr::error-summary />')));
    }

    public function test_empty_state_has_icon_title_description_and_action(): void
    {
        $html = $this->render('<x-ryr::empty title="Todavía no tienes solicitudes" description="Cuando envíes una, verás aquí en qué paso va."><x-ryr::button variant="primary" href="/nueva">Crear la primera</x-ryr::button></x-ryr::empty>');

        $this->assertSame('Todavía no tienes solicitudes', $this->first($html, '//h3')->textContent);
        $this->assertSame('/nueva', $this->first($html, '//a')->getAttribute('href'));
        $this->assertSame('48', $this->first($html, '//svg')->getAttribute('width'));
    }
}
