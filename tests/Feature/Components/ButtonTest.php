<?php

namespace Ryr\Ui\Tests\Feature\Components;

use Illuminate\View\ViewException;
use Ryr\Ui\Tests\TestCase;

class ButtonTest extends TestCase
{
    public function test_a_default_button_is_a_secondary_glass_button_of_type_button(): void
    {
        $b = $this->first($this->render('<x-ryr::button>Programar</x-ryr::button>'), '//button');

        $this->assertSame('button', $b->getAttribute('type'));
        $this->assertSame('ryr-btn ryr-btn--secondary ryr-ctrl', $b->getAttribute('class'));
        $this->assertSame('Programar', trim($b->textContent));
        $this->assertFalse($b->hasAttribute('data-module'));
    }

    public function test_variants_and_sizes_map_to_classes_and_only_secondary_is_glass(): void
    {
        $html = $this->render('<x-ryr::button variant="primary" size="l">A</x-ryr::button><x-ryr::button variant="ghost" size="s">B</x-ryr::button><x-ryr::button variant="danger">C</x-ryr::button>');
        $x = $this->dom($html);

        $this->assertSame('ryr-btn ryr-btn--primary ryr-btn--l', $x->query('//button')->item(0)->getAttribute('class'));
        $this->assertSame('ryr-btn ryr-btn--ghost ryr-btn--s', $x->query('//button')->item(1)->getAttribute('class'));
        $this->assertSame('ryr-btn ryr-btn--danger', $x->query('//button')->item(2)->getAttribute('class'));
    }

    public function test_an_href_renders_a_link(): void
    {
        $a = $this->first($this->render('<x-ryr::button variant="primary" href="/nueva" icon="plus">Nueva solicitud</x-ryr::button>'), '//a');

        $this->assertSame('/nueva', $a->getAttribute('href'));
        $this->assertFalse($a->hasAttribute('type'));
        $this->assertSame('true', $a->getElementsByTagName('svg')->item(0)->getAttribute('aria-hidden'));
    }

    public function test_a_disabled_link_has_no_href_and_is_announced_as_disabled(): void
    {
        $a = $this->first($this->render('<x-ryr::button href="/x" :disabled="true">Sin permiso</x-ryr::button>'), '//a');

        $this->assertFalse($a->hasAttribute('href'));
        $this->assertSame('link', $a->getAttribute('role'));
        $this->assertSame('true', $a->getAttribute('aria-disabled'));
    }

    public function test_a_disabled_button_is_disabled(): void
    {
        $this->assertTrue($this->first($this->render('<x-ryr::button :disabled="true">No</x-ryr::button>'), '//button')->hasAttribute('disabled'));
    }

    public function test_icon_only_buttons_are_square_and_named_by_their_label(): void
    {
        $b = $this->first($this->render('<x-ryr::button icon="more" label="Más acciones" />'), '//button');

        $this->assertStringContainsString('ryr-btn--icon', $b->getAttribute('class'));
        $this->assertSame('Más acciones', $b->getAttribute('aria-label'));
        $this->assertSame('', trim($b->textContent));
    }

    public function test_an_icon_only_button_without_a_name_fails(): void
    {
        $this->expectException(ViewException::class);
        $this->render('<x-ryr::button icon="more" />');
    }

    public function test_an_unknown_variant_fails(): void
    {
        $this->expectException(ViewException::class);
        $this->render('<x-ryr::button variant="link">X</x-ryr::button>');
    }

    public function test_icon_trailing_is_printed_after_the_text(): void
    {
        $html = $this->render('<x-ryr::button icon:trailing="chevron-right">Siguiente</x-ryr::button>');
        $b = $this->first($html, '//button');

        $this->assertFalse($b->hasAttribute('icon:trailing'));
        $this->assertLessThan(strpos($html, '<svg'), strpos($html, 'Siguiente'));
    }

    public function test_submit_buttons_get_the_loading_module_unless_turned_off(): void
    {
        $x = $this->dom($this->render('<x-ryr::button type="submit" variant="primary">Enviar</x-ryr::button><x-ryr::button type="submit" :loading="false">B</x-ryr::button><x-ryr::button type="submit" loading="Guardando…">C</x-ryr::button>'));

        $this->assertSame('ryr-submit', $x->query('//button')->item(0)->getAttribute('data-module'));
        $this->assertFalse($x->query('//button')->item(1)->hasAttribute('data-module'));
        $this->assertSame('Guardando…', $x->query('//button')->item(2)->getAttribute('data-loading-text'));
    }

    public function test_extra_attributes_pass_through_and_the_text_is_escaped(): void
    {
        $b = $this->first($this->render('<x-ryr::button data-ryr-open="anular" wire:click="go">{{ $t }}</x-ryr::button>', ['t' => '<b>x</b>']), '//button');

        $this->assertSame('anular', $b->getAttribute('data-ryr-open'));
        $this->assertSame('<b>x</b>', trim($b->textContent));
    }
}
