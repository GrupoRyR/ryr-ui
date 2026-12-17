<?php

namespace Ryr\Ui\Http\Controllers;

use Illuminate\Http\Request;
use Ryr\Ui\AssetManager;
use Symfony\Component\HttpFoundation\Response;

/**
 * GET /ryr-ui/{file}?id={hash}: a file of dist/, byte for byte. Immutable for a year
 * when the id is the current hash; revalidated otherwise (an old or missing id).
 */
class AssetController
{
    public function __invoke(Request $request, AssetManager $assets, string $file): Response
    {
        if (! $assets->has($file) || ! is_file($path = $assets->path($file))) {
            abort(404);
        }

        $hash = (string) $assets->hash($file);
        $etag = '"'.$hash.'"';
        $headers = [
            'Content-Type' => $assets->contentType($file),
            'Cache-Control' => $request->query('id') === $hash
                ? 'public, max-age=31536000, immutable'
                : 'public, no-cache',
            'ETag' => $etag,
            'Last-Modified' => gmdate('D, d M Y H:i:s', (int) filemtime($path)).' GMT',
            'X-Content-Type-Options' => 'nosniff',
        ];

        // An SVG opened on its own is a document: no scripts, no fetches, only its inline styles.
        if (pathinfo($file, PATHINFO_EXTENSION) === 'svg') {
            $headers['Content-Security-Policy'] = "default-src 'none'; style-src 'unsafe-inline'";
        }

        if (trim((string) $request->headers->get('If-None-Match')) === $etag) {
            return response('', 304, $headers);
        }

        return response((string) file_get_contents($path), 200, $headers);
    }
}
