<?php

namespace Ryr\Ui\Tests\Feature\Components;

use Illuminate\View\ViewException;
use Ryr\Ui\Tests\TestCase;

class FieldsTest extends TestCase
{
    public function test_the_input_shortcut_renders_field_label_input_and_hint_linked_by_ids(): void
    {
        $html = $this->render('<x-ryr::input name="monto" label="Monto en pesos" hint="Más de $ 20 M lo aprueba la gerente." type="number" inputmode="numeric" />');
        $x = $this->dom($html);
        $input = $x->query('//input')->item(0);

        $this->assertSame('ryr-field', $x->query('//div')->item(0)->getAttribute('class'));
        $this->assertSame('monto', $x->query('//label')->item(0)->getAttribute('for'));
        $this->assertSame('monto', $input->getAttribute('id'));
        $this->assertSame('number', $input->getAttribute('type'));
        $this->assertSame('numeric', $input->getAttribute('inputmode'));
        $this->assertSame('ryr-input ryr-input--num', $input->getAttribute('class'));
        $this->assertSame('monto-hint', $input->getAttribute('aria-describedby'));
        $this->assertSame('monto-hint', $x->query('//p[@class="ryr-hint"]')->item(0)->getAttribute('id'));
        $this->assertFalse($input->hasAttribute('aria-invalid'));
    }

    public function test_an_error_from_the_bag_marks_the_field_invalid_and_is_described(): void
    {
        $html = $this->render('<x-ryr::input name="clientes[0][email]" label="Correo" hint="Del área de pagos" />', [], ['clientes.0.email' => ['Falta el dominio.']]);
        $x = $this->dom($html);
        $input = $x->query('//input')->item(0);
        $error = $x->query('//p[@class="ryr-error"]')->item(0);

        $this->assertSame('clientes-0-email', $input->getAttribute('id'));
        $this->assertSame('clientes[0][email]', $input->getAttribute('name'));
        $this->assertSame('true', $input->getAttribute('aria-invalid'));
        $this->assertSame('clientes-0-email-hint clientes-0-email-error', $input->getAttribute('aria-describedby'));
        $this->assertSame('clientes-0-email-error', $error->getAttribute('id'));
        $this->assertStringContainsString('Error: Falta el dominio.', $error->textContent);
        $this->assertTrue($x->query('//div[@class="ryr-field"]')->item(0)->hasAttribute('data-error'));
    }

    public function test_an_explicit_error_wins_and_false_hides_it(): void
    {
        $this->assertStringContainsString('Escribe el proveedor', $this->render('<x-ryr::input name="p" label="Proveedor" error="Escribe el proveedor o su NIT." />'));
        $this->assertStringNotContainsString('ryr-error', $this->render('<x-ryr::input name="p" label="P" :error="false" />', [], ['p' => ['No']]));
    }

    public function test_without_a_label_only_the_input_is_rendered(): void
    {
        $html = $this->render('<x-ryr::input name="buscar" type="search" aria-label="Buscar" />');

        $this->assertStringNotContainsString('ryr-field', $html);
        $this->assertSame('Buscar', $this->first($html, '//input')->getAttribute('aria-label'));
    }

    public function test_date_email_and_search_types_are_allowed_and_checkbox_is_not(): void
    {
        foreach (['date', 'email', 'search', 'text'] as $type) {
            $this->assertSame($type, $this->first($this->render("<x-ryr::input name=\"f\" label=\"F\" type=\"{$type}\" />"), '//input')->getAttribute('type'));
        }
        $this->expectException(ViewException::class);
        $this->render('<x-ryr::input name="f" label="F" type="checkbox" />');
    }

    public function test_a_password_never_prints_its_value(): void
    {
        $this->assertFalse($this->first($this->render('<x-ryr::input name="p" label="Clave" type="password" value="x" />'), '//input')->hasAttribute('value'));
    }

    public function test_textarea_shortcut_and_value(): void
    {
        $html = $this->render('<x-ryr::textarea name="obs" label="Observaciones" value="Hola" rows="4" />', [], ['obs' => ['Muy largo.']]);
        $t = $this->first($html, '//textarea');

        $this->assertSame('Hola', $t->textContent);
        $this->assertSame('4', $t->getAttribute('rows'));
        $this->assertSame('obs-error', $t->getAttribute('aria-describedby'));
        $this->assertSame('true', $t->getAttribute('aria-invalid'));
    }

    public function test_select_renders_options_and_selects_the_value(): void
    {
        $html = $this->render('<x-ryr::select name="cc" label="Centro de costo" placeholder="Elige uno" value="2" :options="[1 => \'Comercial\', 2 => \'Planta Funza\']" />');
        $x = $this->dom($html);

        $this->assertSame('cc', $x->query('//select')->item(0)->getAttribute('id'));
        $this->assertSame(3, $x->query('//option')->length);
        $this->assertSame('Planta Funza', $x->query('//option[@selected]')->item(0)->textContent);
    }

    public function test_checkbox_ids_come_from_name_and_value_and_errors_are_described(): void
    {
        $html = $this->render('<x-ryr::checkbox name="clientes[]" value="42" label="Transportes Sabana" hint="Cliente nuevo" :checked="true" />', [], ['clientes' => ['Elige al menos uno.']]);
        $x = $this->dom($html);
        $input = $x->query('//input')->item(0);

        $this->assertSame('clientes-42', $input->getAttribute('id'));
        $this->assertSame('checkbox', $input->getAttribute('type'));
        $this->assertTrue($input->hasAttribute('checked'));
        $this->assertSame('clientes-42', $x->query('//label')->item(0)->getAttribute('for'));
        $this->assertSame('clientes-42-hint clientes-42-error', $input->getAttribute('aria-describedby'));
    }

    public function test_switch_is_a_checkbox_with_the_switch_role(): void
    {
        $html = $this->render('<x-ryr::switch name="teams" label="Avisarme por Teams" :checked="true" />');
        $input = $this->first($html, '//input');

        $this->assertSame('checkbox', $input->getAttribute('type'));
        $this->assertSame('switch', $input->getAttribute('role'));
        $this->assertTrue($input->hasAttribute('checked'));
        $this->assertSame('Avisarme por Teams', trim($this->first($html, '//label')->textContent));
        $this->assertSame('true', $this->first($html, '//span[@class="ryr-switch__track"]')->getAttribute('aria-hidden'));
    }

    public function test_the_transparency_toggle_is_a_switch_wired_to_its_module(): void
    {
        $input = $this->first($this->render('<x-ryr::transparency-toggle />'), '//input');

        $this->assertSame('switch', $input->getAttribute('role'));
        $this->assertSame('ryr-transparency', $input->getAttribute('data-module'));
        $this->assertSame('ryr-transparencia', $input->getAttribute('id'));
    }

    public function test_the_long_form_field_label_and_error(): void
    {
        $html = $this->render('<x-ryr::field><x-ryr::label for="email">Correo</x-ryr::label><x-ryr::input name="email" aria-describedby="email-error" /><x-ryr::error name="email" /></x-ryr::field>', [], ['email' => ['Falta el dominio.']]);
        $x = $this->dom($html);

        $this->assertSame('email', $x->query('//label')->item(0)->getAttribute('for'));
        $this->assertSame('email-error', $x->query('//p[@class="ryr-error"]')->item(0)->getAttribute('id'));
        $this->assertSame('email-error', $x->query('//input')->item(0)->getAttribute('aria-describedby'));
    }
}
