<?php

namespace Ryr\Ui\Tests\Feature\Components;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\View\ViewException;
use Ryr\Ui\Tests\TestCase;

class DataTest extends TestCase
{
    public function test_table_is_a_focusable_labelled_region_with_aria_roles_for_the_card_layout(): void
    {
        $html = $this->render('<x-ryr::table caption="Solicitudes de pago" density="compact"><x-slot:head><x-ryr::table.column>Proveedor</x-ryr::table.column><x-ryr::table.column align="end">Monto</x-ryr::table.column></x-slot:head><x-ryr::table.row :selected="true"><x-ryr::table.cell>Sabana</x-ryr::table.cell><x-ryr::table.cell label="Monto" align="end">$ 8.450.000</x-ryr::table.cell></x-ryr::table.row></x-ryr::table>');
        $x = $this->dom($html);
        $wrap = $x->query('//div[contains(@class,"ryr-table-wrap")]')->item(0);

        $this->assertSame('region', $wrap->getAttribute('role'));
        $this->assertSame('Solicitudes de pago', $wrap->getAttribute('aria-label'));
        $this->assertSame('0', $wrap->getAttribute('tabindex'));
        $this->assertSame('compact', $wrap->getAttribute('data-density'));
        $this->assertSame('ryr-table', $wrap->getAttribute('data-module'));
        $this->assertSame('table', $x->query('//table')->item(0)->getAttribute('role'));
        $this->assertSame('ryr-sr-only', $x->query('//caption')->item(0)->getAttribute('class'));
        $this->assertSame(2, $x->query('//*[@role="rowgroup"]')->length);
        $this->assertSame('col', $x->query('//th')->item(0)->getAttribute('scope'));
        $this->assertSame('columnheader', $x->query('//th')->item(0)->getAttribute('role'));
        $this->assertSame('end', $x->query('//th')->item(1)->getAttribute('data-align'));
        $this->assertSame('true', $x->query('//tbody/tr')->item(0)->getAttribute('aria-selected'));
        $this->assertSame('cell', $x->query('//td')->item(0)->getAttribute('role'));
        $this->assertSame('Monto', $x->query('//td')->item(1)->getAttribute('data-label'));
    }

    public function test_table_rejects_an_unknown_density(): void
    {
        $this->expectException(ViewException::class);
        $this->render('<x-ryr::table caption="X" density="dense" />');
    }

    public function test_pagination_renders_nothing_on_a_single_page(): void
    {
        $p = new LengthAwarePaginator([1, 2], 2, 10, 1, ['path' => '/clientes']);

        $this->assertSame('', trim($this->render('<x-ryr::pagination :paginator="$p" />', ['p' => $p])));
    }

    public function test_pagination_with_a_length_aware_paginator_keeps_the_query_string(): void
    {
        $this->app['request']->query->set('estado', 'mora');
        $p = new LengthAwarePaginator(range(1, 10), 35, 10, 1, ['path' => '/clientes']);
        $x = $this->dom($this->render('<x-ryr::pagination :paginator="$p" />', ['p' => $p]));

        $this->assertSame('Paginación', $x->query('//nav')->item(0)->getAttribute('aria-label'));
        $prev = $x->query('//span[@role="link"]')->item(0);
        $this->assertSame('true', $prev->getAttribute('aria-disabled'));
        $this->assertStringContainsString('Anterior', $prev->textContent);
        $next = $x->query('//a[@rel="next"]')->item(0);
        $this->assertStringContainsString('estado=mora', $next->getAttribute('href'));
        $this->assertStringContainsString('page=2', $next->getAttribute('href'));
        $this->assertSame('Página 1 de 4', trim($x->query('//p')->item(0)->textContent));
    }

    public function test_pagination_with_a_simple_paginator_has_no_page_count(): void
    {
        $p = new Paginator(range(1, 11), 10, 2, ['path' => '/clientes']);
        $x = $this->dom($this->render('<x-ryr::pagination :paginator="$p" />', ['p' => $p]));

        $this->assertSame(1, $x->query('//a[@rel="prev"]')->length);
        $this->assertSame(1, $x->query('//a[@rel="next"]')->length);
        $this->assertSame(0, $x->query('//p')->length);
    }

    public function test_pagination_needs_a_paginator(): void
    {
        $this->expectException(ViewException::class);
        $this->render('<x-ryr::pagination :paginator="[]" />');
    }

    public function test_upload_is_a_labelled_group_with_a_real_file_input_inside_its_label_and_a_camera(): void
    {
        $html = $this->render('<x-ryr::upload name="soportes[]" label="Soporte" mode="events" />', [], ['soportes.0' => ['El archivo debe ser PDF, JPG o PNG']]);
        $x = $this->dom($html);
        $group = $x->query('//div[contains(@class,"ryr-upload")]')->item(0);
        $input = $x->query('//input[@id="soportes"]')->item(0);

        $this->assertSame('group', $group->getAttribute('role'));
        $this->assertSame('soportes-label', $group->getAttribute('aria-labelledby'));
        $this->assertSame('ryr-upload', $group->getAttribute('data-module'));
        $this->assertSame('events', $group->getAttribute('data-mode'));
        $this->assertSame('10', $group->getAttribute('data-max-files'));
        $this->assertSame('file', $input->getAttribute('type'));
        $this->assertSame('soportes[]', $input->getAttribute('name'));
        $this->assertTrue($input->hasAttribute('multiple'));
        $this->assertSame('label', $input->parentNode->nodeName);
        $this->assertSame('soportes', $input->parentNode->getAttribute('for'));
        $this->assertSame('soportes-hint soportes-error', $input->getAttribute('aria-describedby'));
        $this->assertSame('true', $input->getAttribute('aria-invalid'));
        $camera = $x->query('//input[@capture]')->item(0);
        $this->assertSame('environment', $camera->getAttribute('capture'));
        $this->assertSame('image/*', $camera->getAttribute('accept'));
        $this->assertSame('status', $x->query('//p[contains(@class,"ryr-upload__live")]')->item(0)->getAttribute('role'));
        $this->assertStringContainsString('hasta 10 MB', $html);
    }

    public function test_upload_without_camera(): void
    {
        $this->assertSame(0, $this->dom($this->render('<x-ryr::upload name="doc" label="Contrato" :camera="false" :multiple="false" />'))->query('//input[@capture]')->length);
    }
}
