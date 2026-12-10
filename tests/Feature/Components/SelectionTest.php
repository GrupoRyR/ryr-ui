<?php

namespace Ryr\Ui\Tests\Feature\Components;

use Ryr\Ui\Tests\TestCase;

class SelectionTest extends TestCase
{
    public function test_segmented_toggle_is_a_labelled_toolbar_with_pressed_options_and_a_hidden_input(): void
    {
        $html = $this->render('<x-ryr::segmented label="Periodo" name="periodo" selected="semana"><x-ryr::segmented.option value="dia">Día</x-ryr::segmented.option><x-ryr::segmented.option value="semana">Semana</x-ryr::segmented.option></x-ryr::segmented>');
        $x = $this->dom($html);
        $seg = $x->query('//div[contains(@class,"ryr-seg")]')->item(0);

        $this->assertSame('toolbar', $seg->getAttribute('role'));
        $this->assertSame('Periodo', $seg->getAttribute('aria-label'));
        $this->assertSame('ryr-segmented', $seg->getAttribute('data-module'));
        $this->assertSame('ryr-seg ryr-ctrl', $seg->getAttribute('class'));
        $this->assertSame('semana', $x->query('//input[@type="hidden"]')->item(0)->getAttribute('value'));
        $this->assertSame(['false', 'true'], array_map(fn ($b) => $b->getAttribute('aria-pressed'), iterator_to_array($x->query('//button'))));
        $this->assertSame('button', $x->query('//button')->item(0)->getAttribute('type'));
        $this->assertSame('true', $x->query('//span[@class="ryr-seg__ind"]')->item(0)->getAttribute('aria-hidden'));
    }

    public function test_segmented_nav_renders_links_with_aria_current_and_no_glass_when_asked(): void
    {
        $html = $this->render('<x-ryr::segmented label="Secciones" mode="nav" :glass="false" selected="inicio"><x-ryr::segmented.option value="inicio" href="/" icon="home">Inicio</x-ryr::segmented.option><x-ryr::segmented.option value="lista" href="/lista">Lista</x-ryr::segmented.option></x-ryr::segmented>');
        $x = $this->dom($html);

        $this->assertSame('ryr-seg', $x->query('//nav')->item(0)->getAttribute('class'));
        $this->assertSame('page', $x->query('//a')->item(0)->getAttribute('aria-current'));
        $this->assertFalse($x->query('//a')->item(1)->hasAttribute('aria-current'));
        $this->assertSame(0, $x->query('//button')->length);
    }

    public function test_an_option_can_be_selected_explicitly(): void
    {
        $html = $this->render('<x-ryr::segmented label="X"><x-ryr::segmented.option value="a" :pressed="true">A</x-ryr::segmented.option></x-ryr::segmented>');

        $this->assertSame('true', $this->first($html, '//button')->getAttribute('aria-pressed'));
    }

    public function test_chip_is_a_toggle_or_a_link(): void
    {
        $x = $this->dom($this->render('<x-ryr::chip :pressed="true" value="pagadas">Pagadas</x-ryr::chip><x-ryr::chip href="?estado=devueltas" :current="true">Devueltas</x-ryr::chip>'));

        $b = $x->query('//button')->item(0);
        $this->assertSame('true', $b->getAttribute('aria-pressed'));
        $this->assertSame('ryr-chip', $b->getAttribute('data-module'));
        $this->assertSame('pagadas', $b->getAttribute('data-value'));
        $this->assertSame('page', $x->query('//a')->item(0)->getAttribute('aria-current'));
    }
}
