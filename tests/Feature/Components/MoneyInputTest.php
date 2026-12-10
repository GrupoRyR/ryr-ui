<?php

namespace Ryr\Ui\Tests\Feature\Components;

use Ryr\Ui\Tests\TestCase;

class MoneyInputTest extends TestCase
{
    public function test_it_renders_label_prefix_and_a_named_text_input_that_works_without_js(): void
    {
        $html = $this->render('<x-ryr::money-input name="valor" label="Valor prometido" hint="Saldo abierto: $ 7.599.750." />');
        $x = $this->dom($html);
        $input = $x->query('//input')->item(0);
        $wrap = $x->query('//div[@class="ryr-money"]')->item(0);

        $this->assertSame(1, $x->query('//input')->length, 'the hidden input is added by the script, not by the server');
        $this->assertSame('valor', $x->query('//label')->item(0)->getAttribute('for'));
        $this->assertSame('valor', $input->getAttribute('id'));
        $this->assertSame('valor', $input->getAttribute('name'));
        $this->assertSame('text', $input->getAttribute('type'));
        $this->assertSame('numeric', $input->getAttribute('inputmode'));
        $this->assertSame('off', $input->getAttribute('autocomplete'));
        $this->assertSame('ryr-input ryr-input--num ryr-money__input', $input->getAttribute('class'));
        $this->assertSame('valor-hint valor-warn', $input->getAttribute('aria-describedby'));
        $this->assertSame('ryr-money-input', $wrap->getAttribute('data-module'));
        $this->assertSame('0', $wrap->getAttribute('data-decimals'));
        $this->assertFalse($wrap->hasAttribute('data-max'));
        $this->assertSame('$', $x->query('//span[@class="ryr-money__prefix"]')->item(0)->textContent);
        $this->assertSame('true', $x->query('//span[@class="ryr-money__prefix"]')->item(0)->getAttribute('aria-hidden'));
        $warn = $x->query('//p[@class="ryr-money__warn"]')->item(0);
        $this->assertSame('status', $warn->getAttribute('role'));
        $this->assertSame('', $warn->textContent);
        $this->assertFalse($input->hasAttribute('aria-invalid'));
    }

    public function test_value_is_printed_as_the_clean_number_and_decimals_switch_the_keyboard(): void
    {
        $input = $this->first($this->render('<x-ryr::money-input name="abono" label="Abono" :decimals="2" :value="1215500.5" />'), '//input');
        $this->assertSame('1215500.5', $input->getAttribute('value'));
        $this->assertSame('decimal', $input->getAttribute('inputmode'));

        $this->assertSame('4000000', $this->first($this->render('<x-ryr::money-input name="a" label="A" :value="4000000.0" />'), '//input')->getAttribute('value'));
        $this->assertSame('1000000000000000', $this->first($this->render('<x-ryr::money-input name="a" label="A" :value="1.0E+15" />'), '//input')->getAttribute('value'));
    }

    public function test_decimals_are_clamped_between_0_and_2(): void
    {
        $this->assertSame('2', $this->first($this->render('<x-ryr::money-input name="a" label="A" :decimals="5" />'), '//div[@data-module]')->getAttribute('data-decimals'));
        $this->assertSame('0', $this->first($this->render('<x-ryr::money-input name="a" label="A" :decimals="-1" />'), '//div[@data-module]')->getAttribute('data-decimals'));
    }

    public function test_max_is_passed_to_the_script_and_warns_without_marking_the_field_invalid(): void
    {
        $html = $this->render('<x-ryr::money-input name="abono" label="Abono" :max="7599750" :value="8000000" />');
        $x = $this->dom($html);
        $input = $x->query('//input')->item(0);

        $this->assertSame('7599750', $x->query('//div[@data-module]')->item(0)->getAttribute('data-max'));
        $warn = $x->query('//p[@class="ryr-money__warn"]')->item(0);
        $this->assertSame('Supera el saldo abierto ($ 7.599.750).', trim($warn->textContent));
        $this->assertSame(1, $x->query('.//svg', $warn)->length, 'icon + word');
        $this->assertFalse($input->hasAttribute('aria-invalid'));
        $this->assertStringNotContainsString('ryr-error', $html);
    }

    public function test_no_warning_under_the_max_and_a_custom_max_message(): void
    {
        $this->assertSame('', $this->first($this->render('<x-ryr::money-input name="a" label="A" :max="100" :value="100" />'), '//p[@class="ryr-money__warn"]')->textContent);

        $html = $this->render('<x-ryr::money-input name="a" label="A" :max="100" :value="150" max-message="Pasa el cupo del cliente." />');
        $this->assertSame('Pasa el cupo del cliente.', $this->first($html, '//div[@data-module]')->getAttribute('data-max-message'));
        $this->assertSame('Pasa el cupo del cliente.', trim($this->first($html, '//p[@class="ryr-money__warn"]')->textContent));
    }

    public function test_an_error_from_the_bag_follows_the_field_pattern(): void
    {
        $html = $this->render('<x-ryr::money-input name="valor" label="Valor" hint="Sin decimales." />', [], ['valor' => ['Escribe el valor prometido.']]);
        $x = $this->dom($html);
        $input = $x->query('//input')->item(0);
        $error = $x->query('//p[@class="ryr-error"]')->item(0);

        $this->assertSame('true', $input->getAttribute('aria-invalid'));
        $this->assertSame('valor-hint valor-warn valor-error', $input->getAttribute('aria-describedby'));
        $this->assertSame('valor-error', $error->getAttribute('id'));
        $this->assertStringContainsString('Error: Escribe el valor prometido.', $error->textContent);
        $this->assertTrue($x->query('//div[@class="ryr-field"]')->item(0)->hasAttribute('data-error'));
        $this->assertStringNotContainsString('ryr-error"', $this->render('<x-ryr::money-input name="valor" label="V" :error="false" />', [], ['valor' => ['No']]));
    }

    public function test_prefix_id_and_extra_attributes(): void
    {
        $html = $this->render('<x-ryr::money-input name="pagos[0][valor]" label="Valor" prefix="US$" id="valor-usd" enterkeyhint="next" required />');
        $x = $this->dom($html);
        $input = $x->query('//input')->item(0);

        $this->assertSame('valor-usd', $input->getAttribute('id'));
        $this->assertSame('pagos[0][valor]', $input->getAttribute('name'));
        $this->assertSame('next', $input->getAttribute('enterkeyhint'));
        $this->assertTrue($input->hasAttribute('required'));
        $this->assertSame('US$', $x->query('//span[@class="ryr-money__prefix"]')->item(0)->textContent);
        $this->assertSame('3', $x->query('//div[@data-module]')->item(0)->getAttribute('data-prefix-length'));
        $this->assertSame('valor-usd-warn', $x->query('//p[@class="ryr-money__warn"]')->item(0)->getAttribute('id'));
    }

    public function test_a_formatted_max_string_is_read_in_its_notation_and_junk_is_ignored(): void
    {
        $wrap = fn (string $max) => $this->first($this->render('<x-ryr::money-input name="a" label="A" :max="$max" :value="8000000" />', ['max' => $max]), '//div[@data-module]');

        $this->assertSame('7599750', $wrap('7.599.750')->getAttribute('data-max'), 'not 7.599');
        $this->assertSame('7599750.5', $wrap('7.599.750,5')->getAttribute('data-max'));
        $this->assertSame('7599750', $wrap('7599750')->getAttribute('data-max'));
        $this->assertFalse($wrap('saldo')->hasAttribute('data-max'));

        $html = $this->render('<x-ryr::money-input name="a" label="A" :max="$max" :value="8000000" />', ['max' => '7.599.750']);
        $this->assertSame('Supera el saldo abierto ($ 7.599.750).', trim($this->first($html, '//p[@class="ryr-money__warn"]')->textContent));
    }

    public function test_a_server_fraction_beyond_the_decimals_is_rounded_half_up_for_the_warning(): void
    {
        // 100.5 with 0 decimals is shown and sent as 101 by the script: over a max of 100.
        $warn = fn (string $tag, array $data = []) => trim($this->first($this->render($tag, $data), '//p[@class="ryr-money__warn"]')->textContent);

        $this->assertSame('Supera el saldo abierto ($ 100).', $warn('<x-ryr::money-input name="a" label="A" :max="100" :value="100.5" />'));
        $this->assertSame('', $warn('<x-ryr::money-input name="a" label="A" :max="100" :value="100.4" />'));
        $this->assertSame('', $warn('<x-ryr::money-input name="a" label="A" :decimals="2" max="100.01" :value="$v" />', ['v' => '100.005']), '100.005 -> 100.01, not over');
        $this->assertSame('Supera el saldo abierto ($ 100,01).', $warn('<x-ryr::money-input name="a" label="A" :decimals="2" :max="$m" value="100.02" />', ['m' => '100.005']), 'max shown rounded like the script');
        $this->assertSame('Supera el saldo abierto ($ 1.000).', $warn('<x-ryr::money-input name="a" label="A" :max="999.5" :value="1000" />'), 'carry over the nines');
    }

    public function test_label_and_hint_are_escaped(): void
    {
        $html = $this->render('<x-ryr::money-input name="a" label="<b>x</b>" hint="<i>y</i>" />');
        $this->assertStringNotContainsString('<b>x</b>', $html);
        $this->assertStringNotContainsString('<i>y</i>', $html);
    }
}
