<?php

namespace Ryr\Ui;

use Illuminate\Foundation\Vite;
use RuntimeException;

/**
 * Serves dist/ through the package route and prints the tags for it.
 * Only the files listed in dist/manifest.json exist for the route.
 */
class AssetManager
{
    public const VERSION = '2.1.4';

    public const BRANDS = ['segurex', 'derivados', 'neutral'];

    public const THEMES = ['light', 'dark'];

    private const BRAND_ALIASES = ['sgx' => 'segurex', 'sdc' => 'derivados', 'sydc' => 'derivados', 'one' => 'neutral'];

    private const CONTENT_TYPES = [
        'css' => 'text/css; charset=utf-8',
        'js' => 'text/javascript; charset=utf-8',
        'json' => 'application/json; charset=utf-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
    ];

    /**
     * Runs before the first paint: restores the «Transparencia» choice (no flash of glass) and the theme chosen with
     * <x-ryr::theme-toggle> (no flash of the other theme). A theme the server printed (@ryrHtmlAttributes with
     * $theme) wins; without a stored choice the page follows the operating system. «g-theme» is the 1.9 key.
     */
    private const ANTI_FLASH = "try{var d=document.documentElement,s=localStorage,t=s.getItem('ryr:tema')||s.getItem('g-theme');if(s.getItem('ryr:transparencia')==='reducida')d.dataset.transparencia='reducida';if((t==='light'||t==='dark')&&!d.hasAttribute('data-theme'))d.dataset.theme=t}catch(e){}";

    private ?array $manifest = null;

    public function __construct(private readonly string $distPath, private readonly array $config = [])
    {
    }

    public function version(): string
    {
        return self::VERSION;
    }

    /** @return array{version: string, files: array<string, array{hash: string, bytes: int, gzip: int}>} */
    public function manifest(): array
    {
        if ($this->manifest !== null) {
            return $this->manifest;
        }

        $file = $this->distPath.DIRECTORY_SEPARATOR.'manifest.json';

        if (! is_file($file)) {
            throw new RuntimeException('ryr/ui: dist/manifest.json is missing. Reinstall the package.');
        }

        return $this->manifest = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    }

    /** Whitelist: only files of the manifest, never a path. */
    public function has(string $file): bool
    {
        return isset($this->manifest()['files'][$file]) && basename($file) === $file;
    }

    public function hash(string $file): ?string
    {
        return $this->manifest()['files'][$file]['hash'] ?? null;
    }

    public function path(string $file): string
    {
        if (! $this->has($file)) {
            throw new RuntimeException("ryr/ui: [{$file}] is not a package asset.");
        }

        return $this->distPath.DIRECTORY_SEPARATOR.$file;
    }

    public function contentType(string $file): string
    {
        return self::CONTENT_TYPES[pathinfo($file, PATHINFO_EXTENSION)] ?? 'application/octet-stream';
    }

    public function url(string $file): string
    {
        $path = route('ryr-ui.asset', ['file' => $file, 'id' => $this->hash($file)], false);
        $base = rtrim((string) ($this->config['asset_url'] ?? ''), '/');

        return $base.$path;
    }

    /** @param  array{nonce?: string|null}  $options */
    public function styles(array $options = []): string
    {
        $nonce = $this->nonceAttribute($options);
        $href = e($this->url('ryr.css'));

        return <<<HTML
            <link rel="stylesheet" href="{$href}" data-navigate-track{$nonce}>
            <script{$nonce}>{$this->antiFlash()}</script>
            HTML;
    }

    /** @param  array{nonce?: string|null}  $options */
    public function scripts(array $options = []): string
    {
        $nonce = $this->nonceAttribute($options);
        $src = e($this->url('ryr.js'));

        return "<script src=\"{$src}\" defer data-navigate-once{$nonce}></script>";
    }

    /**
     * Tab icon and apple-touch-icon of an app whose icons ship in the package
     * (favicon-{app}.svg and favicon-{app}-180.png in dist/).
     */
    public function favicons(string $app): string
    {
        if (preg_match('/\A[a-z0-9-]+\z/', $app) !== 1) {
            throw new RuntimeException("ryr/ui: [{$app}] is not a valid app name (lowercase letters, digits and hyphens).");
        }

        $svg = "favicon-{$app}.svg";
        $png = "favicon-{$app}-180.png";

        if (! $this->has($svg) || ! $this->has($png)) {
            throw new RuntimeException("ryr/ui: [{$app}] has no tab icon in the package.");
        }

        $icon = e($this->url($svg));
        $touch = e($this->url($png));

        return <<<HTML
            <link rel="icon" type="image/svg+xml" href="{$icon}">
            <link rel="apple-touch-icon" sizes="180x180" href="{$touch}">
            HTML;
    }

    /**
     * data-brand, data-theme and data-ryr-ui for <html>. An unknown brand is neutral;
     * without a theme the page follows the operating system.
     */
    public function htmlAttributes(?string $brand = null, ?string $theme = null): string
    {
        $attributes = ['data-brand' => $this->brand($brand)];

        if ($theme !== null && in_array(strtolower($theme), self::THEMES, true)) {
            $attributes['data-theme'] = strtolower($theme);
        }

        $attributes['data-ryr-ui'] = self::VERSION;

        return collect($attributes)->map(fn (string $v, string $k) => $k.'="'.e($v).'"')->implode(' ');
    }

    public function brand(?string $brand): string
    {
        $brand = strtolower(trim((string) $brand));
        $brand = self::BRAND_ALIASES[$brand] ?? $brand;

        return in_array($brand, self::BRANDS, true) ? $brand : 'neutral';
    }

    public function antiFlash(): string
    {
        return self::ANTI_FLASH;
    }

    /** CSP nonce: the one passed to the directive, else Vite's when the app set one. */
    public function nonce(array $options = []): ?string
    {
        if (array_key_exists('nonce', $options)) {
            return $options['nonce'] !== null ? (string) $options['nonce'] : null;
        }

        if (class_exists(Vite::class) && app()->bound(Vite::class)) {
            return app(Vite::class)->cspNonce();
        }

        return null;
    }

    private function nonceAttribute(array $options): string
    {
        $nonce = $this->nonce($options);

        return filled($nonce) ? ' nonce="'.e($nonce).'"' : '';
    }
}
