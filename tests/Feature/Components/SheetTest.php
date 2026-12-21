<?php

namespace Ryr\Ui\Tests\Feature\Components;

use Illuminate\View\ViewException;
use Ryr\Ui\Tests\TestCase;

class SheetTest extends TestCase
{
    public function test_sheet_is_a_closed_labelled_dialog_with_header_content_and_sticky_footer(): void
    {
        $html = $this->render('<x-ryr::sheet id="item" title="AP-1042 · Mantenimiento" subtitle="Tesorería" deep-link="item"><p>Detalle</p><x-slot:footer><x-ryr::button variant="primary">Aprobar</x-ryr::button></x-slot:footer></x-ryr::sheet>');
        $x = $this->dom($html);
        $dlg = $x->query('//dialog')->item(0);

        $this->assertSame('item', $dlg->getAttribute('id'));
        $this->assertSame('ryr-sheet', $dlg->getAttribute('class'));
        $this->assertSame('item-title', $dlg->getAttribute('aria-labelledby'));
        $this->assertSame('item-subtitle', $dlg->getAttribute('aria-describedby'));
        $this->assertSame('ryr-sheet', $dlg->getAttribute('data-module'));
        $this->assertSame('always', $dlg->getAttribute('data-modal'));
        $this->assertSame('item', $dlg->getAttribute('data-deep-link'));
        $this->assertTrue($dlg->hasAttribute('wire:ignore.self'));
        $this->assertFalse($dlg->hasAttribute('open'));
        $this->assertFalse($dlg->hasAttribute('style'));

        $h2 = $x->query('//h2[@id="item-title"]')->item(0);
        $this->assertSame('AP-1042 · Mantenimiento', $h2->textContent);
        $this->assertSame('-1', $h2->getAttribute('tabindex'));
        $close = $x->query('//header//button[@data-ryr-close]')->item(0);
        $this->assertSame('Cerrar', $close->getAttribute('aria-label'));
        $this->assertSame('Detalle', trim($x->query('//div[@class="ryr-sheet__content"]')->item(0)->textContent));
        $this->assertSame(1, $x->query('//div[@class="ryr-sheet__foot"]//button')->length);
        $this->assertSame('true', $x->query('//span[@class="ryr-sheet__handle"]')->item(0)->getAttribute('aria-hidden'));
    }

    public function test_server_open_sheet_works_without_js_with_a_close_link(): void
    {
        $x = $this->dom($this->render('<x-ryr::sheet id="item" title="AP-1042" :open="true" close-url="/bandeja?pagina=2" modal="auto" width="720" :tall="true">x</x-ryr::sheet>'));
        $dlg = $x->query('//dialog')->item(0);

        $this->assertTrue($dlg->hasAttribute('open'));
        $this->assertTrue($dlg->hasAttribute('data-open'));
        $this->assertSame('auto', $dlg->getAttribute('data-modal'));
        $this->assertSame('--ryr-sheet-width: 720px', $dlg->getAttribute('style'));
        $this->assertSame('ryr-sheet ryr-sheet--tall', $dlg->getAttribute('class'));
        $link = $x->query('//header//a[@data-ryr-close]')->item(0);
        $this->assertSame('/bandeja?pagina=2', $link->getAttribute('href'));
        $this->assertSame(0, $x->query('//header//button')->length);
    }

    public function test_sheet_refuses_an_unknown_modal_mode(): void
    {
        $this->expectException(ViewException::class);
        $this->render('<x-ryr::sheet id="s" modal="never">x</x-ryr::sheet>');
    }

    public function test_sheet_refuses_a_width_out_of_range(): void
    {
        $this->expectException(ViewException::class);
        $this->render('<x-ryr::sheet id="s" width="2000">x</x-ryr::sheet>');
    }

    public function test_sheet_refuses_a_deep_link_that_is_not_a_parameter_name(): void
    {
        $this->expectException(ViewException::class);
        $this->render('<x-ryr::sheet id="s" deep-link="a b">x</x-ryr::sheet>');
    }
}
