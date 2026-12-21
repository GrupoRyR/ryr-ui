<?php

namespace Ryr\Ui\Tests\Feature\Components;

use Illuminate\View\ViewException;
use Ryr\Ui\Tests\TestCase;

class ThemeAndMenuTest extends TestCase
{
    public function test_theme_toggle_is_a_hidden_icon_button_until_its_script_runs(): void
    {
        $btn = $this->first($this->render('<x-ryr::theme-toggle />'), '//button');

        $this->assertSame('button', $btn->getAttribute('type'));
        $this->assertTrue($btn->hasAttribute('hidden'));
        $this->assertSame('ryr-theme-toggle', $btn->getAttribute('data-module'));
        $this->assertSame('Cambiar a modo oscuro', $btn->getAttribute('aria-label'));
        $this->assertStringContainsString('ryr-btn--icon', $btn->getAttribute('class'));
        $this->assertSame(2, $btn->getElementsByTagName('svg')->length);
        $this->assertFalse($btn->hasAttribute('data-action'));
        $this->assertFalse($btn->hasAttribute('data-csrf'));
    }

    public function test_theme_toggle_with_an_action_carries_the_csrf_token(): void
    {
        session()->start();
        $btn = $this->first($this->render('<x-ryr::theme-toggle action="/perfil/tema" />'), '//button');

        $this->assertSame('/perfil/tema', $btn->getAttribute('data-action'));
        $this->assertSame(csrf_token(), $btn->getAttribute('data-csrf'));
    }

    public function test_menu_is_a_labelled_auto_popover_with_a_frame_and_one_backing(): void
    {
        $html = $this->render('<x-ryr::menu id="cuenta" label="Cuenta"><x-ryr::menu.heading>Laura Gómez</x-ryr::menu.heading><x-ryr::menu.item href="/perfil" icon="user" :current="true">Mi perfil</x-ryr::menu.item><x-ryr::menu.separator /><form method="POST" action="/salir"><x-ryr::menu.item type="submit" icon="logout" variant="danger">Cerrar sesión</x-ryr::menu.item></form></x-ryr::menu>');
        $x = $this->dom($html);
        $menu = $x->query('//div[@id="cuenta"]')->item(0);

        $this->assertSame('auto', $menu->getAttribute('popover'));
        $this->assertSame('group', $menu->getAttribute('role'));
        $this->assertSame('Cuenta', $menu->getAttribute('aria-label'));
        $this->assertSame('ryr-menu ryr-panel', $menu->getAttribute('class'));
        $this->assertSame('end', $menu->getAttribute('data-placement'));
        $this->assertSame(1, $x->query('//div[@id="cuenta"]/div[@class="ryr-backing"]')->length);
        $this->assertSame('page', $x->query('//a[@class="ryr-menu__item"]')->item(0)->getAttribute('aria-current'));
        $submit = $x->query('//form//button')->item(0);
        $this->assertSame('submit', $submit->getAttribute('type'));
        $this->assertSame('ryr-menu__item ryr-menu__item--danger', $submit->getAttribute('class'));
        $this->assertSame(1, $x->query('//hr[@class="ryr-menu__separator"]')->length);
        $this->assertSame('Laura Gómez', trim($x->query('//p[@class="ryr-menu__heading"]')->item(0)->textContent));
    }

    public function test_menu_placement_up_and_start(): void
    {
        $this->assertStringContainsString('ryr-menu--up', $this->first($this->render('<x-ryr::menu id="mas" label="Más" placement="up">x</x-ryr::menu>'), '//div')->getAttribute('class'));
        $this->assertStringContainsString('ryr-menu--start', $this->first($this->render('<x-ryr::menu id="f" label="Filtros" placement="start">x</x-ryr::menu>'), '//div')->getAttribute('class'));
    }

    public function test_menu_refuses_an_unknown_placement_or_item_variant(): void
    {
        $this->expectException(ViewException::class);
        $this->render('<x-ryr::menu id="m" label="M" placement="left">x</x-ryr::menu>');
    }

    public function test_menu_item_refuses_an_unknown_variant(): void
    {
        $this->expectException(ViewException::class);
        $this->render('<x-ryr::menu.item variant="primary">x</x-ryr::menu.item>');
    }
}
