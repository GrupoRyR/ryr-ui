<?php

namespace Ryr\Ui\Tests\Feature\Components;

use Ryr\Ui\Support\ViewerFiles;
use Ryr\Ui\Tests\TestCase;

class ViewerTest extends TestCase
{
    private const TAG = '<x-ryr::viewer :files="$files" label="Archivos del soporte #1041" summary="Ferretería El Ejemplo S.A.S. · $ 7.599.750 · pagado el 4 dic 2026" id="visor" />';

    private const FILES = [
        ['url' => 'https://r2.example.test/1041/recibo.jpg?sig=a', 'name' => 'recibo.jpg', 'label' => 'Foto del recibo', 'download' => 'https://r2.example.test/1041/recibo.jpg?sig=a&dl=1'],
        ['url' => 'https://r2.example.test/1041/comprobante.png?sig=b', 'name' => 'comprobante.png', 'type' => 'image'],
        ['url' => 'https://r2.example.test/1041/extracto.pdf?sig=c', 'name' => 'extracto.pdf', 'label' => 'Extracto bancario'],
    ];

    private function nodes(\DOMXPath $x, string $xpath): int
    {
        return $x->query($xpath)->length;
    }

    public function test_the_first_photo_renders_on_the_server_with_its_name_and_count(): void
    {
        $html = $this->render(self::TAG, ['files' => self::FILES]);
        $x = $this->dom($html);
        $root = $this->first($html, '//div[@id="visor"]');

        $this->assertSame('ryr-viewer', $root->getAttribute('class'));
        $this->assertSame('region', $root->getAttribute('role'));
        $this->assertSame('Archivos del soporte #1041', $root->getAttribute('aria-label'));
        $this->assertSame('ryr-viewer', $root->getAttribute('data-module'));
        $this->assertSame('Ferretería El Ejemplo S.A.S. · $ 7.599.750 · pagado el 4 dic 2026', $root->getAttribute('data-summary'));
        $this->assertSame(ViewerFiles::from(self::FILES), json_decode($root->getAttribute('data-files'), true));

        $this->assertSame('recibo.jpg', trim($x->query('//span[@class="ryr-viewer__file"]')->item(0)->textContent));
        $this->assertSame('1 de 3', $x->query('//span[@class="ryr-viewer__count"]')->item(0)->textContent);

        $stage = $this->first($html, '//div[@class="ryr-viewer__stage"]');
        $this->assertSame('0', $stage->getAttribute('tabindex'));
        $this->assertSame('group', $stage->getAttribute('role'));
        $this->assertSame('Archivo 1 de 3: recibo.jpg', $stage->getAttribute('aria-label'));
        $this->assertSame('image', $stage->getAttribute('data-type'));
        $this->assertSame(1, $this->nodes($x, '//p[@id="'.$stage->getAttribute('aria-describedby').'"]'), 'the key help exists');

        $img = $this->first($html, '//div[@class="ryr-viewer__stage"]/img');
        $this->assertSame('https://r2.example.test/1041/recibo.jpg?sig=a', $img->getAttribute('src'));
        $this->assertSame('Foto del recibo (recibo.jpg)', $img->getAttribute('alt'));
        $this->assertSame(['async', 'lazy', '0'], [$img->getAttribute('decoding'), $img->getAttribute('loading'), $img->getAttribute('data-index')]);
        $this->assertSame(0, $this->nodes($x, '//object'), 'a PDF loads only when the person reaches it');

        $download = $this->first($html, '//a[contains(@class, "ryr-viewer__download")]');
        $this->assertSame('https://r2.example.test/1041/recibo.jpg?sig=a&dl=1', $download->getAttribute('href'));
        $this->assertSame('recibo.jpg', $download->getAttribute('download'));
        $this->assertSame('Descargar original: recibo.jpg', $download->getAttribute('aria-label'));
        $this->assertTrue($this->first($html, '//p[contains(@class, "ryr-viewer__note")]')->hasAttribute('hidden'));

        $live = $this->first($html, '//p[@role="status"]');
        $this->assertSame(['polite', ''], [$live->getAttribute('aria-live'), $live->textContent]);
    }

    public function test_without_js_every_file_has_a_link_and_the_script_only_controls_stay_hidden(): void
    {
        $html = $this->render(self::TAG, ['files' => self::FILES]);
        $x = $this->dom($html);

        $links = [];
        foreach ($x->query('//ul[@class="ryr-viewer__list"]/li/a') as $a) {
            $links[$a->textContent] = $a->getAttribute('href');
        }
        $this->assertSame(array_combine(array_column(self::FILES, 'name'), array_column(self::FILES, 'url')), $links);

        $buttons = [];
        foreach ($x->query('//button[@data-action]') as $b) {
            $buttons[$b->getAttribute('data-action')] = $b->getAttribute('aria-label');
            $this->assertSame('button', $b->getAttribute('type'));
        }
        $this->assertSame([
            'prev' => 'Archivo anterior', 'next' => 'Archivo siguiente', 'fullscreen' => 'Pantalla completa',
            'out' => 'Alejar', 'in' => 'Acercar', 'fit' => 'Ver completo', 'width' => 'Ajustar al ancho', 'rotate' => 'Rotar 90 grados',
        ], $buttons);
        foreach (['prev', 'next', 'fullscreen'] as $action) {
            $b = $x->query("//button[@data-action='{$action}']")->item(0);
            $this->assertTrue($b->hasAttribute('hidden') && $b->hasAttribute('data-js'), "{$action} waits for the script");
        }
        $tools = $this->first($html, '//span[@class="ryr-viewer__img-tools"]');
        $this->assertTrue($tools->hasAttribute('hidden') && $tools->hasAttribute('data-js'));
        $this->assertSame('true', $x->query('//button[@data-action="prev"]')->item(0)->getAttribute('aria-disabled'));
        $this->assertSame('ArrowRight', $x->query('//button[@data-action="next"]')->item(0)->getAttribute('aria-keyshortcuts'));
        $this->assertSame(['-', '+', '0', 'W', 'R'], array_map(fn ($b) => $b->getAttribute('aria-keyshortcuts'), iterator_to_array($x->query('//span[@class="ryr-viewer__img-tools"]/button'))));

        $this->assertSame(0, $this->nodes($x, '//*[@style]'), 'no inline style: strict CSP');
        $this->assertSame(0, $this->nodes($x, '//svg[not(@aria-hidden="true")]'), 'icons are decorative');
    }

    public function test_a_pdf_first_renders_an_object_with_its_download_fallback(): void
    {
        $html = $this->render('<x-ryr::viewer :files="$files" label="Extracto" id="pdf" />', ['files' => [self::FILES[2]]]);
        $x = $this->dom($html);

        $object = $this->first($html, '//div[@class="ryr-viewer__stage"]/object');
        $this->assertSame('https://r2.example.test/1041/extracto.pdf?sig=c', $object->getAttribute('data'));
        $this->assertSame('application/pdf', $object->getAttribute('type'));
        $this->assertSame('Extracto bancario', $object->getAttribute('aria-label'));
        $fallback = $this->first($html, '//object/p[@class="ryr-viewer__fallback"]/a');
        $this->assertSame(['https://r2.example.test/1041/extracto.pdf?sig=c', 'extracto.pdf', 'Descárgalo'], [$fallback->getAttribute('href'), $fallback->getAttribute('download'), $fallback->textContent]);
        $this->assertSame('pdf', $this->first($html, '//div[@class="ryr-viewer__stage"]')->getAttribute('data-type'));
        $this->assertFalse($this->first($html, '//p[contains(@class, "ryr-viewer__note")]')->hasAttribute('hidden'));

        // One file: no file buttons and no list, «1 de 1».
        $this->assertSame(0, $this->nodes($x, '//button[@data-action="prev" or @data-action="next"]'));
        $this->assertSame(0, $this->nodes($x, '//ul[@class="ryr-viewer__list"]'));
        $this->assertSame('1 de 1', $x->query('//span[@class="ryr-viewer__count"]')->item(0)->textContent);
        $this->assertSame(0, $this->nodes($x, '//img'));
    }

    public function test_fullscreen_can_be_turned_off_and_two_viewers_get_their_own_ids(): void
    {
        $html = $this->render('<x-ryr::viewer :files="$files" label="Uno" :fullscreen="false" /><x-ryr::viewer :files="$files" label="Dos" />', ['files' => self::FILES]);
        $x = $this->dom($html);

        $roots = $x->query('//div[@data-module="ryr-viewer"]');
        $this->assertSame(2, $roots->length);
        $this->assertFalse($roots->item(0)->hasAttribute('data-fullscreen'), 'the missing button is the switch');
        $this->assertFalse($roots->item(1)->hasAttribute('data-fullscreen'));
        $this->assertSame(1, $this->nodes($x, '//button[@data-action="fullscreen"]'));

        $ids = array_map(fn ($n) => $n->getAttribute('id'), iterator_to_array($x->query('//*[@id]')));
        $this->assertSame($ids, array_unique($ids), 'every id is unique');
        $this->assertMatchesRegularExpression('/^ryr-viewer-[a-z0-9]{8}$/', $roots->item(0)->getAttribute('id'));
        $this->assertNotSame($roots->item(0)->getAttribute('id'), $roots->item(1)->getAttribute('id'));
    }

    public function test_names_are_escaped_and_unsafe_entries_are_left_out(): void
    {
        $files = [
            ['url' => 'javascript:alert(1)', 'name' => 'malo.jpg'],
            ['name' => 'sin-url.jpg'],
            ['url' => 'https://r2.example.test/a.jpg', 'name' => '<script>alert(1)</script>.jpg', 'label' => '"><b>x</b>'],
        ];
        $html = $this->render('<x-ryr::viewer :files="$files" label="Soporte" id="v" />', ['files' => $files]);
        $x = $this->dom($html);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<b>x</b>', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertSame('1 de 1', $x->query('//span[@class="ryr-viewer__count"]')->item(0)->textContent);
        $this->assertSame('"><b>x</b> (<script>alert(1)</script>.jpg)', $this->first($html, '//img')->getAttribute('alt'));
    }

    public function test_no_files_render_a_message_without_the_script(): void
    {
        $html = $this->render('<x-ryr::viewer :files="[]" label="Soporte" id="vacio" />');
        $root = $this->first($html, '//div[@id="vacio"]');

        $this->assertFalse($root->hasAttribute('data-module'));
        $this->assertFalse($root->hasAttribute('data-files'));
        $this->assertSame('No hay archivos para mostrar.', trim($root->textContent));
    }
}
