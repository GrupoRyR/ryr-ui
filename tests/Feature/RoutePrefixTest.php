<?php

namespace Ryr\Ui\Tests\Feature;

use Ryr\Ui\AssetManager;
use Ryr\Ui\Tests\TestCase;

class RoutePrefixTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('ryr-ui.route.prefix', '/assets/ui/');
    }

    public function test_the_route_prefix_is_configurable(): void
    {
        $hash = app(AssetManager::class)->hash('ryr.js');

        $this->get('/assets/ui/ryr.js?id='.$hash)->assertOk();
        $this->get('/ryr-ui/ryr.js')->assertNotFound();
        $this->assertStringContainsString('src="/assets/ui/ryr.js?id='.$hash.'"', $this->render('@ryrScripts'));
    }
}
