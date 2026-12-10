<?php

namespace Ryr\Ui\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Ryr\Ui\AssetManager;
use Ryr\Ui\Tests\TestCase;

class ServiceProviderTest extends TestCase
{
    public function test_it_registers_the_asset_manager_as_a_singleton(): void
    {
        $this->assertInstanceOf(AssetManager::class, app(AssetManager::class));
        $this->assertSame(app(AssetManager::class), app(AssetManager::class));
    }

    public function test_it_merges_the_default_config(): void
    {
        $this->assertSame('ryr-ui', config('ryr-ui.route.prefix'));
        $this->assertSame([], config('ryr-ui.route.middleware'));
    }

    public function test_it_registers_the_named_asset_route(): void
    {
        $this->assertTrue(Route::has('ryr-ui.asset'));
        $this->assertSame('/ryr-ui/ryr.css?id=abc', route('ryr-ui.asset', ['file' => 'ryr.css', 'id' => 'abc'], false));
    }

    public function test_it_registers_the_ryr_anonymous_component_namespace(): void
    {
        $html = $this->render('<x-ryr::backing>Hola</x-ryr::backing>');

        $this->assertStringContainsString('class="ryr-backing"', $html);
        $this->assertStringContainsString('Hola', $html);
    }

    public function test_composer_auto_discovers_the_provider(): void
    {
        $composer = json_decode((string) file_get_contents(__DIR__.'/../../composer.json'), true);

        $this->assertContains('Ryr\\Ui\\RyrUiServiceProvider', $composer['extra']['laravel']['providers']);
    }

    public function test_the_version_matches_the_build(): void
    {
        $manifest = json_decode((string) file_get_contents(__DIR__.'/../../dist/manifest.json'), true);
        $package = json_decode((string) file_get_contents(__DIR__.'/../../package.json'), true);

        $this->assertSame(AssetManager::VERSION, $manifest['version']);
        $this->assertSame(AssetManager::VERSION, $package['version']);
    }
}
