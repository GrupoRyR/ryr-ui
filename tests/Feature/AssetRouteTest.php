<?php

namespace Ryr\Ui\Tests\Feature;

use Ryr\Ui\AssetManager;
use Ryr\Ui\Tests\TestCase;

class AssetRouteTest extends TestCase
{
    private function hash(string $file): string
    {
        return (string) app(AssetManager::class)->hash($file);
    }

    public function test_it_serves_the_css_byte_for_byte_with_immutable_caching_when_the_hash_matches(): void
    {
        $response = $this->get('/ryr-ui/ryr.css?id='.$this->hash('ryr.css'));

        $response->assertOk();
        $this->assertSame('text/css; charset=utf-8', $response->headers->get('Content-Type'));
        $cache = (string) $response->headers->get('Cache-Control');
        foreach (['public', 'max-age=31536000', 'immutable'] as $directive) {
            $this->assertStringContainsString($directive, $cache);
        }
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame(file_get_contents(__DIR__.'/../../dist/ryr.css'), $response->getContent());
    }

    public function test_it_serves_the_js_and_the_json_files_with_their_content_types(): void
    {
        $js = $this->get('/ryr-ui/ryr.js?id='.$this->hash('ryr.js'));
        $js->assertOk();
        $this->assertSame('text/javascript; charset=utf-8', $js->headers->get('Content-Type'));

        $json = $this->get('/ryr-ui/tokens.json?id='.$this->hash('tokens.json'));
        $json->assertOk();
        $this->assertSame('application/json; charset=utf-8', $json->headers->get('Content-Type'));
    }

    public function test_it_serves_the_svg_tab_icon_with_its_type_nosniff_and_a_locked_down_csp(): void
    {
        $response = $this->get('/ryr-ui/favicon-sgx-gastos.svg?id='.$this->hash('favicon-sgx-gastos.svg'));

        $response->assertOk();
        $this->assertSame('image/svg+xml', $response->headers->get('Content-Type'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame("default-src 'none'; style-src 'unsafe-inline'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('immutable', (string) $response->headers->get('Cache-Control'));
        $this->assertSame(file_get_contents(__DIR__.'/../../dist/favicon-sgx-gastos.svg'), $response->getContent());
    }

    public function test_it_serves_the_apple_touch_icon_png_byte_for_byte_without_the_svg_csp(): void
    {
        $response = $this->get('/ryr-ui/favicon-sgx-gastos-180.png?id='.$this->hash('favicon-sgx-gastos-180.png'));

        $response->assertOk();
        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertNull($response->headers->get('Content-Security-Policy'));
        $this->assertSame(file_get_contents(__DIR__.'/../../dist/favicon-sgx-gastos-180.png'), $response->getContent());
    }

    public function test_the_css_and_js_get_no_svg_csp(): void
    {
        $this->assertNull($this->get('/ryr-ui/ryr.css')->headers->get('Content-Security-Policy'));
    }

    public function test_the_hash_in_the_manifest_is_the_hash_of_the_file(): void
    {
        foreach (['ryr.css', 'ryr.js', 'tokens.json', 'tailwind-theme.css', 'favicon-sgx-gastos.svg', 'favicon-sgx-gastos-180.png'] as $file) {
            $this->assertSame(substr(hash_file('sha256', __DIR__.'/../../dist/'.$file), 0, 12), $this->hash($file), $file);
        }
    }

    public function test_a_missing_or_stale_id_is_revalidated_instead_of_cached_for_a_year(): void
    {
        foreach (['/ryr-ui/ryr.css', '/ryr-ui/ryr.css?id=old'] as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $this->assertStringContainsString('no-cache', (string) $response->headers->get('Cache-Control'));
            $this->assertStringNotContainsString('immutable', (string) $response->headers->get('Cache-Control'));
        }
    }

    public function test_it_answers_304_to_a_matching_etag(): void
    {
        $etag = '"'.$this->hash('ryr.js').'"';

        $this->get('/ryr-ui/ryr.js', ['If-None-Match' => $etag])->assertStatus(304);
    }

    public function test_only_files_of_the_manifest_are_served(): void
    {
        foreach (['manifest.json', 'missing.css', 'ryr.min.js', 'ryr.php', 'composer.json', 'favicon-otra-app.svg', 'logo.png', 'favicon-sgx-gastos.svgz'] as $file) {
            $this->get('/ryr-ui/'.$file)->assertNotFound();
        }
    }

    public function test_there_is_no_path_traversal(): void
    {
        foreach ([
            '/ryr-ui/../composer.json',
            '/ryr-ui/..%2Fcomposer.json',
            '/ryr-ui/%2e%2e%2fcomposer.json',
            '/ryr-ui/..%5Ccomposer.json',
            '/ryr-ui/dist%2Fryr.css',
            '/ryr-ui/.env',
            '/ryr-ui/ryr.css%00.js',
            '/ryr-ui/../x.svg',
            '/ryr-ui/..%2Fx.svg',
            '/ryr-ui/..%2Fresources%2Ficons%2Ffavicon-sgx-gastos.svg',
            '/ryr-ui/%2e%2e%2fx.png',
        ] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->assertFalse(app(AssetManager::class)->has('../composer.json'));
        $this->assertFalse(app(AssetManager::class)->has('dist/ryr.css'));
        $this->assertFalse(app(AssetManager::class)->has('../x.svg'));
    }

    public function test_the_route_sets_no_session_cookie(): void
    {
        $response = $this->get('/ryr-ui/ryr.css?id='.$this->hash('ryr.css'));

        $this->assertSame([], $response->headers->getCookies());
    }
}
