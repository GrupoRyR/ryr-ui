<?php

namespace Ryr\Ui\Tests\Feature;

use Illuminate\Foundation\Vite;
use Ryr\Ui\AssetManager;
use Ryr\Ui\Tests\TestCase;

class DirectivesTest extends TestCase
{
    private function hash(string $file): string
    {
        return (string) app(AssetManager::class)->hash($file);
    }

    public function test_ryr_styles_prints_a_hashed_stylesheet_and_the_anti_flash_script(): void
    {
        $html = $this->render('@ryrStyles');
        $link = $this->first($html, '//link');

        $this->assertSame('stylesheet', $link->getAttribute('rel'));
        $this->assertSame('/ryr-ui/ryr.css?id='.$this->hash('ryr.css'), $link->getAttribute('href'));
        $this->assertTrue($link->hasAttribute('data-navigate-track'));
        $this->assertStringContainsString("localStorage.getItem('ryr:transparencia')", $html);
        $this->assertStringNotContainsString('nonce=', $html);
    }

    public function test_ryr_scripts_prints_a_hashed_deferred_script_loaded_once_by_wire_navigate(): void
    {
        $script = $this->first($this->render('@ryrScripts'), '//script');

        $this->assertSame('/ryr-ui/ryr.js?id='.$this->hash('ryr.js'), $script->getAttribute('src'));
        $this->assertTrue($script->hasAttribute('data-navigate-once'));
        $this->assertTrue($script->hasAttribute('defer'));
    }

    public function test_the_directives_take_an_explicit_nonce(): void
    {
        $html = $this->render("@ryrStyles(['nonce' => 'n0nce'])@ryrScripts(['nonce' => 'n0nce'])");

        $this->assertSame(3, substr_count($html, 'nonce="n0nce"'));
    }

    public function test_the_directives_use_the_vite_csp_nonce_when_the_app_set_one(): void
    {
        app(Vite::class)->useCspNonce('from-vite');

        $html = $this->render('@ryrStyles @ryrScripts');

        $this->assertSame(3, substr_count($html, 'nonce="from-vite"'));
    }

    public function test_the_asset_url_config_prefixes_the_urls(): void
    {
        config(['ryr-ui.asset_url' => 'https://cdn.example.test/']);
        $this->app->forgetInstance(AssetManager::class);

        $html = $this->render('@ryrScripts');

        $this->assertStringContainsString('src="https://cdn.example.test/ryr-ui/ryr.js?id=', $html);
    }

    public function test_html_attributes_print_brand_theme_and_version(): void
    {
        $html = $this->render("<html @ryrHtmlAttributes('segurex', 'dark')></html>");

        $this->assertStringContainsString('data-brand="segurex" data-theme="dark" data-ryr-ui="'.AssetManager::VERSION.'"', $html);
    }

    public function test_html_attributes_accept_variables_and_brand_aliases(): void
    {
        $html = $this->render('<html @ryrHtmlAttributes($brand, $theme)></html>', ['brand' => 'SDC', 'theme' => 'LIGHT']);

        $this->assertStringContainsString('data-brand="derivados" data-theme="light"', $html);
    }

    public function test_html_attributes_fall_back_to_neutral_and_follow_the_os_without_a_theme(): void
    {
        $html = $this->render("<html @ryrHtmlAttributes('\"><script>x</script>', 'sepia')></html>");

        $this->assertStringContainsString('data-brand="neutral" data-ryr-ui=', $html);
        $this->assertStringNotContainsString('data-theme', $html);
        $this->assertStringNotContainsString('<script>x', $html);
    }

    public function test_html_attributes_work_without_arguments(): void
    {
        $this->assertStringContainsString('data-brand="neutral"', $this->render('<html @ryrHtmlAttributes()></html>'));
    }
}
