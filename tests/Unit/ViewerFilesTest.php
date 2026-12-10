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

    public function test_scheme_like_and_protocol_relative_urls_are_left_out(): void
    {
        $unsafe = [
            // parse_url() reads these as host «javascript», port 1 and path /alert(1), with no scheme.
            'javascript:1/alert(1)',
            'JAVASCRIPT:1/alert(1)',
            'vbscript:1/x',
            // A colon in the first segment is a scheme for the browser, whatever parse_url() says.
            'javascript:1?x',
            'javascript:1#x',
            'javascript%20:alert(1)',
            'mailto:a@b.test',
            'http:relative.jpg',
            'https:/one-slash.jpg',
            // Protocol-relative: another host.
            '//otro-host.test/a.jpg',
            '/\\otro-host.test/a.jpg',
            '\\\\otro-host.test/a.jpg',
            '\\/otro-host.test/a.jpg',
            'https:///no-host.jpg',
            'https://\\otro-host.test/a.jpg',
        ];

        foreach ($unsafe as $url) {
            $this->assertSame([], ViewerFiles::from([['url' => $url]]), "{$url} must be left out");
            $this->assertSame('https://r2.example.test/ok.jpg', ViewerFiles::from([['url' => 'https://r2.example.test/ok.jpg', 'download' => $url]])[0]['download'], "{$url} must not be the download URL");
        }
    }

    public function test_http_https_root_relative_and_path_relative_urls_are_kept(): void
    {
        $safe = [
            'https://r2.example.test/a.jpg',
            'HTTP://r2.example.test/a.jpg',
            '/storage/a.jpg',
            '/storage/a:b.jpg',
            '/a:b/c.jpg',
            'fixtures/viewer/a.png',
            'a.jpg?v=1:2',
            'a.jpg#p:3',
            './a.jpg',
            '../a.jpg',
        ];

        foreach ($safe as $url) {
            $this->assertSame($url, ViewerFiles::from([['url' => $url]])[0]['url'] ?? null, "{$url} must be kept");
        }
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
        $this->assertCount(2, $files, 'newline and DEL reject the entry, and a colon in the first segment too');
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
