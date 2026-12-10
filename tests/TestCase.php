<?php

namespace Ryr\Ui\Tests;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Orchestra\Testbench\TestCase as Orchestra;
use Ryr\Ui\RyrUiServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [RyrUiServiceProvider::class];
    }

    /** Renders a Blade string with an optional error bag shared like ShareErrorsFromSession does. */
    protected function render(string $blade, array $data = [], array $errors = []): string
    {
        $bag = new ViewErrorBag;
        $bag->put('default', new MessageBag($errors));
        view()->share('errors', $bag);

        return Blade::render($blade, $data, deleteCachedView: true);
    }

    /** Parses rendered HTML so tests assert on attributes, not on whitespace. */
    protected function dom(string $html): \DOMXPath
    {
        $doc = new \DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><!DOCTYPE html><html><body>'.$html.'</body></html>');
        libxml_clear_errors();

        return new \DOMXPath($doc);
    }

    protected function first(string $html, string $xpath): \DOMElement
    {
        $node = $this->dom($html)->query($xpath)->item(0);
        $this->assertInstanceOf(\DOMElement::class, $node, "Nothing matches {$xpath} in:\n{$html}");

        return $node;
    }
}
