<?php

namespace Ryr\Ui\Tests\Feature\Components;

use Illuminate\View\ViewException;
use InvalidArgumentException;
use Ryr\Ui\Tests\TestCase;

class CompanySwitchTest extends TestCase
{
    private const THREE = [
        ['brand' => 'segurex', 'action' => '/empresa/segurex', 'active' => true],
        ['brand' => 'sdc', 'action' => '/empresa/derivados'],
        ['brand' => 'all', 'action' => '/empresa/todas'],
    ];

    public function test_each_option_is_a_post_form_with_csrf_and_the_active_one_is_current(): void
    {
        session()->start();
        $x = $this->dom($this->render('<x-ryr::company-switch :companies="$c" />', ['c' => self::THREE]));
        $group = $x->query('//div[@role="group"]')->item(0);

        $this->assertSame('ryr-company', $group->getAttribute('class'));
        $this->assertSame('Empresa', $x->query('//span[@id="'.$group->getAttribute('aria-labelledby').'"]')->item(0)->textContent);
        $forms = $x->query('//form');
        $this->assertSame(3, $forms->length);
        $this->assertSame(['/empresa/segurex', '/empresa/derivados', '/empresa/todas'], array_map(fn ($f) => $f->getAttribute('action'), iterator_to_array($forms)));
        foreach ($forms as $form) {
            $this->assertSame('POST', $form->getAttribute('method'));
            $this->assertSame(csrf_token(), $x->query('.//input[@name="_token"]', $form)->item(0)->getAttribute('value'));
            $this->assertSame('submit', $x->query('.//button', $form)->item(0)->getAttribute('type'));
        }
        $buttons = $x->query('//button');
        $this->assertSame('true', $buttons->item(0)->getAttribute('aria-current'));
        $this->assertFalse($buttons->item(1)->hasAttribute('aria-current'));
        $this->assertSame(['Segurex', 'SDC', 'Todas'], array_map(fn ($b) => trim($b->textContent), iterator_to_array($buttons)));
    }

    public function test_marks_are_decorative_and_todas_has_no_company_mark(): void
    {
        $x = $this->dom($this->render('<x-ryr::company-switch :companies="$c" />', ['c' => self::THREE]));
        $svgs = $x->query('//span[@class="ryr-company__disc"]/svg');

        $this->assertSame(3, $svgs->length);
        foreach ($svgs as $svg) {
            $this->assertSame('true', $svg->getAttribute('aria-hidden'));
        }
        $this->assertSame('1495 0 263 347', $svgs->item(0)->getAttribute('viewbox'));
        $this->assertSame('0 0 105 133', $svgs->item(1)->getAttribute('viewbox'));
        // «Todas»: the neutral layers glyph in currentColor, no brand colour.
        $this->assertSame('0 0 24 24', $svgs->item(2)->getAttribute('viewbox'));
        $this->assertStringNotContainsString('#', $x->document->saveHTML($svgs->item(2)));
    }

    public function test_fewer_than_two_companies_render_nothing(): void
    {
        $this->assertSame('', trim($this->render('<x-ryr::company-switch :companies="$c" />', ['c' => [self::THREE[0]]])));
        $this->assertSame('', trim($this->render('<x-ryr::company-switch />')));
    }

    public function test_names_can_be_changed(): void
    {
        $html = $this->render('<x-ryr::company-switch :companies="$c" label="Compañía" />', ['c' => [
            ['brand' => 'segurex', 'name' => 'Segurex LATAM', 'action' => '/a'],
            ['brand' => 'neutral', 'name' => 'Ambas', 'action' => '/b', 'active' => true],
        ]]);

        $this->assertStringContainsString('Segurex LATAM', $html);
        $this->assertStringContainsString('Ambas', $html);
        $this->assertStringContainsString('Compañía', $html);
    }

    public function test_unknown_brand_missing_action_two_active_or_four_options_throw(): void
    {
        foreach ([
            [['brand' => 'acme', 'action' => '/a'], ['brand' => 'segurex', 'action' => '/b']],
            [['brand' => 'segurex'], ['brand' => 'sdc', 'action' => '/b']],
            [['brand' => 'segurex', 'action' => '/a', 'active' => true], ['brand' => 'sdc', 'action' => '/b', 'active' => true]],
            [...self::THREE, ['brand' => 'segurex', 'action' => '/d']],
        ] as $companies) {
            try {
                $this->render('<x-ryr::company-switch :companies="$c" />', ['c' => $companies]);
                $this->fail('Expected an exception for '.json_encode($companies));
            } catch (\Throwable $e) {
                $this->assertInstanceOf(ViewException::class, $e);
                while ($e->getPrevious()) {
                    $e = $e->getPrevious();
                }
                $this->assertInstanceOf(InvalidArgumentException::class, $e);
            }
        }
    }
}
