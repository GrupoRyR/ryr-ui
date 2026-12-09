<?php

namespace Ryr\Ui\Tests\Unit;

use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;
use Ryr\Ui\Support\ViewerFiles;
use Ryr\Ui\Tests\TestCase;

class ViewerFilesTest extends TestCase
{
    public function test_a_complete_entry_keeps_its_values(): void
    {
        $this->assertSame([[
            'url' => 'https://r2.example.test/soportes/1041/recibo.jpg?X-Amz-Signature=abc',
            'name' => 'recibo.jpg',
            'type' => 'image',
            'label' => 'Foto del comprobante de pago',
            'download' => 'https://r2.example.test/soportes/1041/recibo.jpg?response-content-disposition=attachment',
        ]], ViewerFiles::from([[
            'url' => 'https://r2.example.test/soportes/1041/recibo.jpg?X-Amz-Signature=abc',
            'name' => ' recibo.jpg ',
            'type' => 'image',
            'label' => 'Foto del comprobante de pago',
            'download' => 'https://r2.example.test/soportes/1041/recibo.jpg?response-content-disposition=attachment',
        ]]));
    }

    public function test_name_type_label_and_download_have_defaults(): void
    {
        [$file] = ViewerFiles::from([['url' => '/storage/soportes/extracto%20banco.PDF?expires=1']]);

        $this->assertSame('extracto banco.PDF', $file['name'], 'the name comes from the URL path, decoded');
        $this->assertSame('pdf', $file['type'], 'the type is inferred from the extension, any case');
        $this->assertSame('extracto banco.PDF', $file['label'], 'the accessible name falls back to the file name');
        $this->assertSame('/storage/soportes/extracto%20banco.PDF?expires=1', $file['download']);
    }

    public function test_the_type_is_inferred_from_the_name_or_the_url_and_validated(): void
    {
        $this->assertSame('pdf', ViewerFiles::infer('extracto.pdf', 'https://x.test/a'));
        $this->assertSame('pdf', ViewerFiles::infer('extracto', 'https://x.test/a/b.pdf?sig=1'));
        $this->assertSame('image', ViewerFiles::infer('foto.heic', 'https://x.test/a/b.jpg'));

        $types = array_column(ViewerFiles::from([
            ['url' => 'a.jpg', 'type' => 'PDF'],
            ['url' => 'b.pdf', 'type' => 'video'],
            ['url' => 'c.png', 'type' => 'image'],
        ]), 'type');
        $this->assertSame(['pdf', 'pdf', 'image'], $types, 'an unknown type falls back to the inferred one');
    }

    public function test_entries_without_a_safe_url_are_left_out(): void
    {
        $files = ViewerFiles::from([
            ['name' => 'sin-url.jpg'],
            ['url' => '   '],
            ['url' => 'javascript:alert(1)', 'name' => 'x.jpg'],
            ['url' => 'JaVaScRiPt:alert(1)'],
            ['url' => "java\tscript:alert(1)"],
            ['url' => 'data:image/png;base64,AAAA'],
            ['url' => 'https://r2.example.test/ok.jpg', 'download' => 'javascript:alert(1)'],
            'no es un archivo',
            null,
        ]);

        $this->assertCount(1, $files);
        $this->assertSame('https://r2.example.test/ok.jpg', $files[0]['download'], 'an unsafe download URL falls back to the view URL');
    }

    public function test_a_plain_space_in_the_url_is_encoded_and_only_control_characters_reject_it(): void
    {
        $files = ViewerFiles::from([
            ['url' => '  /storage/soportes/recibo de pago.jpg  '],
            ['url' => 'https://r2.example.test/a b.pdf', 'download' => 'https://r2.example.test/a b.pdf?dl=1'],
            ['url' => "/storage/a
b.jpg"],
            ['url' => "/storage/ab.jpg"],
            ['url' => 'javascript :alert(1)'],
        ]);

        $this->assertSame('/storage/soportes/recibo%20de%20pago.jpg', $files[0]['url']);
        $this->assertSame('recibo de pago.jpg', $files[0]['name']);
        $this->assertSame(['https://r2.example.test/a%20b.pdf', 'https://r2.example.test/a%20b.pdf?dl=1', 'pdf'], [$files[1]['url'], $files[1]['download'], $files[1]['type']]);
        $this->assertSame('javascript%20:alert(1)', $files[2]['url'] ?? null, 'a space before the colon makes it a relative path, never a scheme');
        $this->assertCount(3, $files, 'newline and DEL reject the entry');
    }

    public function test_it_accepts_collections_models_and_plain_objects(): void
    {
        $object = new \stdClass;
        $object->url = 'https://r2.example.test/b.png';
        $files = ViewerFiles::from(new Collection([
            new Fluent(['url' => 'https://r2.example.test/a.jpg', 'name' => 'a.jpg']),
            $object,
        ]));

        $this->assertSame(['a.jpg', 'b.png'], array_column($files, 'name'));
        $this->assertSame([], ViewerFiles::from(null));
        $this->assertSame([], ViewerFiles::from('https://r2.example.test/a.jpg'));
    }
}
