<?php

namespace Ryr\Ui\Tests\Feature\Components;

use Ryr\Ui\Tests\TestCase;

class LayoutTest extends TestCase
{
    public function test_panel_is_a_frame_with_one_backing_by_default(): void
    {
        $x = $this->dom($this->render('<x-ryr::panel as="section" aria-labelledby="h">Texto</x-ryr::panel>'));
        $panel = $x->query('//section')->item(0);

        $this->assertSame('ryr-panel', $panel->getAttribute('class'));
        $this->assertSame('h', $panel->getAttribute('aria-labelledby'));
        $this->assertSame('ryr-backing', $x->query('//section/div')->item(0)->getAttribute('class'));
    }

    public function test_panel_without_backing_holds_several_backings(): void
    {
        $x = $this->dom($this->render('<x-ryr::panel :backing="false"><x-ryr::backing>A</x-ryr::backing><x-ryr::backing :flush="true">B</x-ryr::backing></x-ryr::panel>'));

        $this->assertSame(2, $x->query('//div[contains(@class,"ryr-panel")]/div[contains(@class,"ryr-backing")]')->length);
        $this->assertSame('ryr-backing ryr-backing--flush', $x->query('//div[contains(@class,"ryr-backing")]')->item(1)->getAttribute('class'));
    }

    public function test_page_header_has_the_h1_context_description_and_actions_on_the_backing(): void
    {
        $html = $this->render('<x-ryr::page-header title="Solicitudes" context="Tesorería" description="36 solicitudes"><x-slot:actions><x-ryr::button variant="primary">Nueva</x-ryr::button></x-slot:actions></x-ryr::page-header>');
        $x = $this->dom($html);

        $this->assertSame('ryr-panel', $x->query('//header')->item(0)->getAttribute('class'));
        $this->assertSame('Solicitudes', $x->query('//header/div[contains(@class,"ryr-backing")]//h1')->item(0)->textContent);
        $this->assertSame(1, $x->query('//div[@class="ryr-backing ryr-page-header"]//button')->length);
        $this->assertStringContainsString('Tesorería', $html);
    }

    public function test_page_header_can_be_bare(): void
    {
        $this->assertSame('ryr-page-header', $this->first($this->render('<x-ryr::page-header title="X" :framed="false" />'), '//header')->getAttribute('class'));
    }

    public function test_dialog_is_a_native_labelled_dialog_with_frame_backing_and_close(): void
    {
        $html = $this->render('<x-ryr::dialog id="anular" title="¿Anular el pago?" description="No se puede deshacer." :open="true"><p>Cuerpo</p><x-slot:footer><x-ryr::button variant="danger" data-ryr-close>Anular pago</x-ryr::button></x-slot:footer></x-ryr::dialog>');
        $x = $this->dom($html);
        $dlg = $x->query('//dialog')->item(0);

        $this->assertSame('anular', $dlg->getAttribute('id'));
        $this->assertSame('ryr-dialog', $dlg->getAttribute('class'));
        $this->assertSame('anular-title', $dlg->getAttribute('aria-labelledby'));
        $this->assertSame('anular-description', $dlg->getAttribute('aria-describedby'));
        $this->assertSame('ryr-dialog', $dlg->getAttribute('data-module'));
        $this->assertTrue($dlg->hasAttribute('data-open'));
        $this->assertFalse($dlg->hasAttribute('open'));
        $this->assertSame('¿Anular el pago?', $x->query('//h2[@id="anular-title"]')->item(0)->textContent);
        $this->assertSame('Cerrar', $x->query('//button[@aria-label="Cerrar"]')->item(0)->getAttribute('aria-label'));
        $this->assertSame(1, $x->query('//div[@class="ryr-dialog__foot"]//button[@data-ryr-close]')->length);
    }

    public function test_a_dialog_can_drop_its_close_button_and_light_dismiss(): void
    {
        $dlg = $this->first($this->render('<x-ryr::dialog id="d" title="T" :closable="false" :dismissible="false">x</x-ryr::dialog>'), '//dialog');

        $this->assertSame('false', $dlg->getAttribute('data-dismissible'));
        $this->assertSame(0, $dlg->getElementsByTagName('button')->length);
    }

    public function test_icon_is_inline_and_decorative_unless_labelled(): void
    {
        $this->assertSame('true', $this->first($this->render('<x-ryr::icon name="check" />'), '//svg')->getAttribute('aria-hidden'));
        $svg = $this->first($this->render('<x-ryr::icon name="alert" size="16" label="Atención" />'), '//svg');
        $this->assertSame('img', $svg->getAttribute('role'));
        $this->assertSame('16', $svg->getAttribute('width'));
    }

    public function test_shell_has_canvas_lens_skip_link_topbar_main_tabbar_and_toasts(): void
    {
        $html = $this->render('<x-ryr::shell photo="/img/fondo.webp"><x-slot:topbar>Logo</x-slot:topbar><x-slot:tabbar>Tabs</x-slot:tabbar><p>Página</p></x-ryr::shell>');
        $x = $this->dom($html);

        $this->assertSame('true', $x->query('//div[@class="ryr-canvas"]')->item(0)->getAttribute('aria-hidden'));
        $img = $x->query('//div[@class="ryr-canvas__photos"]/img')->item(0);
        $this->assertSame('high', $img->getAttribute('fetchpriority'));
        $this->assertSame('', $img->getAttribute('alt'));
        $this->assertFalse($img->hasAttribute('loading'));
        $this->assertSame(1, $x->query('//filter[@id="ryr-lens"]')->length);
        $this->assertSame('#main', $x->query('//a[@class="ryr-skip"]')->item(0)->getAttribute('href'));
        $this->assertSame('ryr-topbar ryr-ctrl', $x->query('//header')->item(0)->getAttribute('class'));
        $this->assertSame('main', $x->query('//main')->item(0)->getAttribute('id'));
        $this->assertSame(1, $x->query('//div[@class="ryr-tabbar ryr-ctrl"]')->length);
        $this->assertSame(1, $x->query('//div[contains(@class,"ryr-toasts")]')->length);
    }
}
