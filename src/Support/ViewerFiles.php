<?php

namespace Ryr\Ui\Support;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;
use Stringable;

/**
 * The files of <x-ryr::viewer>, normalised for the server render and for the script (data-files).
 * Each entry is an array, Arrayable, JsonSerializable or plain object with url (required), name, type
 * (image | pdf; inferred from the extension when absent), label (the accessible name) and download (the URL of
 * «Descargar original», for example a signed URL with Content-Disposition: attachment). Entries without a usable
 * http(s) or relative URL are left out, so a javascript: or data: URL never reaches an href.
 */
final class ViewerFiles
{
    public const TYPES = ['image', 'pdf'];

    /** @return list<array{url: string, name: string, type: string, label: string, download: string}> */
    public static function from(mixed $files): array
    {
        $files = match (true) {
            $files instanceof Arrayable => $files->toArray(),
            is_iterable($files) => $files,
            default => [],
        };

        $out = [];
        foreach ($files as $file) {
            if ($entry = self::entry($file)) {
                $out[] = $entry;
            }
        }

        return $out;
    }

    /** «pdf» when the name or the URL path ends in .pdf, otherwise «image». */
    public static function infer(string $name, string $url): string
    {
        foreach ([$name, (string) parse_url($url, PHP_URL_PATH)] as $candidate) {
            if (strtolower(pathinfo($candidate, PATHINFO_EXTENSION)) === 'pdf') {
                return 'pdf';
            }
        }

        return 'image';
    }

    private static function entry(mixed $file): ?array
    {
        $file = match (true) {
            is_array($file) => $file,
            $file instanceof Arrayable => $file->toArray(),
            $file instanceof JsonSerializable => (array) $file->jsonSerialize(),
            is_object($file) => get_object_vars($file),
            default => null,
        };
        $url = self::url($file['url'] ?? null);
        if ($url === null) {
            return null;
        }

        $name = self::text($file['name'] ?? null) ?? (rawurldecode(basename((string) parse_url($url, PHP_URL_PATH))) ?: 'archivo');
        $type = strtolower((string) self::text($file['type'] ?? null));

        return [
            'url' => $url,
            'name' => $name,
            'type' => in_array($type, self::TYPES, true) ? $type : self::infer($name, $url),
            'label' => self::text($file['label'] ?? null) ?? $name,
            'download' => self::url($file['download'] ?? null) ?? $url,
        ];
    }

    private static function text(mixed $value): ?string
    {
        $value = is_scalar($value) || $value instanceof Stringable ? trim((string) $value) : '';

        return $value === '' ? null : $value;
    }

    /**
     * http, https or relative only, trimmed. Control characters (which browsers strip from schemes) reject it; a plain
     * space in a file name («recibo de pago.jpg») is percent-encoded instead.
     */
    private static function url(mixed $value): ?string
    {
        $value = self::text($value);
        if ($value === null || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            return null;
        }
        $value = str_replace(' ', '%20', $value);
        $parts = parse_url($value);
        if ($parts === false) {
            return null;
        }
        $scheme = strtolower($parts['scheme'] ?? '');

        return $scheme === '' || $scheme === 'http' || $scheme === 'https' ? $value : null;
    }
}
