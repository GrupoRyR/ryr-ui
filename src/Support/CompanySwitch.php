<?php

namespace Ryr\Ui\Support;

use Illuminate\Contracts\Support\Arrayable;
use InvalidArgumentException;

/**
 * Options of <x-ryr::company-switch> and the brand marks it shows on a small white disc (marca-ryr patrones.md §6,
 * logos.md): the Segurex «E» (the three strokes of segurex-color.svg) and the SDC rhombus (the five paths of
 * sdc-color.svg), copied from the approved gallery. The Neutral option («Todas») has no company mark: it shows the
 * neutral layers glyph. The colours inside the marks are the logos' own, never tokens.
 */
final class CompanySwitch
{
    private const NAMES = ['segurex' => 'Segurex', 'derivados' => 'SDC', 'neutral' => 'Todas'];

    private const ALIASES = ['sgx' => 'segurex', 'sdc' => 'derivados', 'sydc' => 'derivados', 'one' => 'neutral', 'all' => 'neutral', 'todas' => 'neutral'];

    private const SEGUREX_VIEWBOX = '1495 0 263 347';

    private const SEGUREX = '<path d="M0 0 C72.93 0 145.86 0 221 0 C225.29 9.24 229.58 18.48 234 28 C237.49 35.37 240.98 42.74 244.5 50.1 C245.61 52.43 246.72 54.77 247.84 57.11 C248.15 57.77 248.47 58.43 248.8 59.11 C252.39 66.67 255.64 74.32 259 82 C173.53 82 88.06 82 0 82 C0 54.94 0 27.88 0 0 Z " fill="#FC6600" transform="translate(1497,265)"/> <path d="M0 0 C84.81 0 169.62 0 257 0 C246.69 22.91 246.69 22.91 243.32 29.93 C242.93 30.74 242.55 31.54 242.15 32.38 C240.96 34.88 239.76 37.38 238.56 39.88 C231.87 53.84 225.41 67.9 219 82 C146.73 82 74.46 82 0 82 C0 54.94 0 27.88 0 0 Z " fill="#FC6600" transform="translate(1499,0)"/> <path d="M0 0 C71.94 0 143.88 0 218 0 C218 27.06 218 54.12 218 82 C146.06 82 74.12 82 0 82 C0 54.94 0 27.88 0 0 Z " fill="#FC6600" transform="translate(1499,131)"/>';

    private const SDC_VIEWBOX = '0 0 105 133';

    private const SDC = '<path d="M0 0 C0.99 0 1.98 0 3 0 C3.57 1.02 4.14 2.03 4.72 3.08 C5.09 3.74 5.46 4.4 5.85 5.08 C6.66 6.53 7.47 7.99 8.28 9.44 C10.2 12.86 12.13 16.25 14.23 19.56 C15.2 21.11 15.2 21.11 16.19 22.69 C16.78 23.6 17.37 24.51 17.98 25.45 C19 28 19 28 18.49 30.27 C18 31.17 17.51 32.07 17 33 C16.64 33.66 16.29 34.33 15.92 35.01 C14.64 37.38 13.32 39.72 12 42.06 C11.1 43.66 10.21 45.25 9.31 46.85 C8.92 47.55 8.52 48.25 8.11 48.97 C7.02 50.96 6 52.97 5 55 C4.34 55 3.68 55 3 55 C2.79 55.78 2.59 56.57 2.38 57.38 C0.87 61.35 -1.12 64.67 -3.35 68.28 C-5.58 71.96 -7.64 75.73 -9.67 79.53 C-10.72 81.49 -11.85 83.41 -13 85.31 C-14.25 87.98 -14.25 87.98 -13.5 90.88 C-13.01 91.91 -12.51 92.94 -12 94 C-11.78 94.71 -11.56 95.42 -11.34 96.16 C-10.21 98.95 -9.47 100.22 -7 102 C-1.42 103.04 4.38 102.45 10 102 C10.98 100.23 11.96 98.46 12.94 96.69 C13.48 95.7 14.03 94.72 14.59 93.7 C16.08 91.01 16.08 91.01 17 88 C15.97 85.73 15.97 85.73 14.38 83.38 C12.24 79.97 10.15 76.57 8.19 73.06 C7.79 72.35 7.39 71.64 6.98 70.91 C6 69 6 69 5 66 C6.23 63.32 6.23 63.32 8.11 60.12 C8.44 59.56 8.77 58.99 9.11 58.41 C10.17 56.6 11.24 54.8 12.31 53 C13.02 51.79 13.73 50.57 14.44 49.36 C19.41 40.88 19.41 40.88 22 37 C22.66 37 23.32 37 24 37 C25.3 38.8 25.3 38.8 26.75 41.31 C27.55 42.7 27.55 42.7 28.37 44.11 C30.38 47.68 32.35 51.27 34.3 54.88 C36.34 58.62 38.41 62.35 40.5 66.06 C40.89 66.75 41.27 67.44 41.67 68.14 C43.85 72.02 46.1 75.84 48.44 79.62 C52.65 86.74 52.65 86.74 53 90 C52.15 91.91 52.15 91.91 50.89 94.07 C50.2 95.26 50.2 95.26 49.49 96.48 C49 97.31 48.51 98.14 48 99 C47.52 99.8 47.05 100.6 46.56 101.43 C45.07 103.92 43.57 106.4 42.06 108.88 C38.25 115.18 34.53 121.49 31.09 128 C30 130 30 130 28 133 C25.77 133.38 25.77 133.38 22.96 133.39 C21.38 133.4 21.38 133.4 19.77 133.42 C18.06 133.41 18.06 133.41 16.32 133.4 C15.15 133.4 13.98 133.4 12.78 133.41 C10.31 133.41 7.84 133.4 5.37 133.39 C1.58 133.38 -2.21 133.39 -5.99 133.41 C-8.39 133.41 -10.79 133.4 -13.18 133.4 C-14.32 133.4 -15.46 133.41 -16.63 133.42 C-17.69 133.41 -18.74 133.4 -19.83 133.39 C-20.75 133.39 -21.68 133.38 -22.64 133.38 C-25.44 132.93 -26.28 132.2 -28 130 C-28.86 128.57 -29.67 127.11 -30.44 125.62 C-33.57 119.75 -36.83 113.97 -40.12 108.19 C-40.64 107.28 -41.15 106.37 -41.69 105.44 C-44.82 99.95 -44.82 99.95 -48.37 94.74 C-50.33 91.45 -50.57 89.76 -50 86 C-48.68 83.39 -48.68 83.39 -46.88 80.81 C-44.52 77.31 -42.3 73.85 -40.31 70.12 C-32.65 55.83 -24.37 41.85 -16.17 27.86 C-13.33 23.01 -10.51 18.16 -7.77 13.26 C-7.27 12.37 -6.77 11.48 -6.25 10.56 C-5.31 8.89 -4.38 7.22 -3.46 5.53 C-2.39 3.64 -1.21 1.81 0 0 Z " fill="#02236A" transform="translate(50,0)"/> <path d="M0 0 C0.99 0 1.98 0 3 0 C3.57 1.02 4.14 2.03 4.72 3.08 C5.09 3.74 5.46 4.4 5.85 5.08 C6.66 6.53 7.47 7.99 8.28 9.44 C10.2 12.86 12.13 16.25 14.23 19.56 C15.2 21.11 15.2 21.11 16.19 22.69 C16.78 23.6 17.37 24.51 17.98 25.45 C19 28 19 28 18.49 30.27 C18 31.17 17.51 32.07 17 33 C16.64 33.66 16.29 34.33 15.92 35.01 C14.64 37.38 13.32 39.72 12 42.06 C11.1 43.66 10.21 45.25 9.31 46.85 C8.92 47.55 8.52 48.25 8.11 48.97 C7.02 50.96 6 52.97 5 55 C4.34 55 3.68 55 3 55 C2.79 55.78 2.59 56.57 2.38 57.38 C0.87 61.35 -1.12 64.67 -3.35 68.28 C-6.76 73.9 -9.92 79.69 -12.75 85.62 C-14 88 -14 88 -16 89 C-18.55 89.09 -21.08 89.12 -23.63 89.1 C-24.76 89.1 -24.76 89.1 -25.91 89.09 C-28.32 89.09 -30.72 89.08 -33.12 89.06 C-34.75 89.06 -36.38 89.05 -38.01 89.05 C-42.01 89.04 -46 89.02 -50 89 C-49.24 85.69 -48.13 83.33 -46.31 80.44 C-44.24 77.06 -42.25 73.68 -40.38 70.19 C-32.65 55.89 -24.39 41.87 -16.17 27.86 C-13.33 23.01 -10.51 18.16 -7.77 13.26 C-7.27 12.37 -6.77 11.48 -6.25 10.56 C-5.31 8.89 -4.38 7.22 -3.46 5.53 C-2.39 3.64 -1.21 1.81 0 0 Z " fill="#3B5CA4" transform="translate(50,0)"/> <path d="M0 0 C0.66 0 1.32 0 2 0 C3.3 1.8 3.3 1.8 4.75 4.31 C5.55 5.7 5.55 5.7 6.37 7.11 C8.38 10.68 10.35 14.27 12.3 17.88 C14.34 21.62 16.41 25.35 18.5 29.06 C18.88 29.75 19.27 30.44 19.66 31.14 C22.29 35.82 25.06 40.39 28 44.89 C29.19 47.41 29.07 49.24 29 52 C24.5 52.05 20 52.09 15.49 52.11 C13.96 52.12 12.43 52.13 10.9 52.15 C8.7 52.18 6.49 52.19 4.29 52.2 C3.61 52.21 2.92 52.22 2.22 52.23 C-1.43 52.23 -2.87 52.09 -6 50 C-7.03 48.14 -7.98 46.24 -8.88 44.31 C-10.66 40.57 -12.39 37.28 -15 34.06 C-15.66 33.05 -16.32 32.04 -17 31 C-15.69 26.1 -12.66 21.59 -10.19 17.19 C-9.76 16.42 -9.34 15.65 -8.9 14.86 C-6.75 11.01 -4.56 7.2 -2.3 3.43 C-1.91 2.77 -1.51 2.11 -1.11 1.43 C-0.74 0.96 -0.38 0.49 0 0 Z " fill="#688FE2" transform="translate(72,37)"/> <path d="M0 0 C0.66 0.99 1.32 1.98 2 3 C0.88 8.06 -1.71 12.19 -4.38 16.56 C-5.27 18.05 -6.16 19.54 -7.05 21.03 C-7.52 21.82 -7.99 22.62 -8.48 23.43 C-11.25 28.11 -13.93 32.84 -16.62 37.56 C-17.42 38.96 -17.42 38.96 -18.24 40.39 C-19.49 42.6 -20.75 44.8 -22 47 C-23.82 46.78 -23.82 46.78 -26 46 C-27.51 44.04 -27.51 44.04 -28.91 41.48 C-29.43 40.56 -29.94 39.64 -30.47 38.69 C-31 37.72 -31.52 36.75 -32.06 35.75 C-33.12 33.85 -34.17 31.95 -35.22 30.05 C-35.68 29.2 -36.15 28.35 -36.62 27.48 C-37.97 24.95 -37.97 24.95 -39.74 22.56 C-41.4 19.19 -40.99 17.58 -40 14 C-38.44 9.49 -36.62 6.16 -33 3 C-27.27 1.76 -21.86 2.27 -16.06 2.81 C-14.5 2.92 -12.95 3.01 -11.39 3.11 C-7.59 3.35 -3.79 3.65 0 4 C0 2.68 0 1.36 0 0 Z " fill="#173D91" transform="translate(101,85)"/> <path d="M0 0 C6.02 -0.57 12.23 -1.14 18 1 C22.11 4.61 24.03 9.93 26.08 14.89 C27.45 18.05 29.17 20.92 30.94 23.88 C31.48 24.82 32.03 25.77 32.59 26.74 C33.94 29.09 33.94 29.09 36 31 C18.51 31 1.02 31 -17 31 C-16.34 30.67 -15.68 30.34 -15 30 C-14.6 28.75 -14.6 28.75 -14.18 27.46 C-12.69 23.1 -10.46 19.48 -8.06 15.56 C-4.96 10.48 -2.21 5.53 0 0 Z " fill="#031D54" transform="translate(42,102)"/>';

    /**
     * @param  iterable<mixed>  $companies  arrays, Arrayable or objects: brand (segurex, derivados, neutral; aliases
     *                                      sgx, sdc, all), name (defaults: Segurex, SDC, Todas), action (the POST URL
     *                                      that switches the session), active (bool, at most one).
     * @return list<array{brand: string, name: string, action: string, active: bool}>
     */
    public static function options(iterable $companies): array
    {
        $out = [];
        foreach ($companies as $company) {
            $c = match (true) {
                is_array($company) => $company,
                $company instanceof Arrayable => $company->toArray(),
                is_object($company) => get_object_vars($company),
                default => throw new InvalidArgumentException('Each company of the switch is an array or an object.'),
            };
            $brand = strtolower(trim((string) ($c['brand'] ?? '')));
            $brand = self::ALIASES[$brand] ?? $brand;
            if (! isset(self::NAMES[$brand])) {
                throw new InvalidArgumentException("Unknown company brand [{$brand}]: use segurex, derivados or neutral.");
            }
            if (blank($c['action'] ?? null)) {
                throw new InvalidArgumentException("The company [{$brand}] needs the action URL that switches to it.");
            }
            $out[] = [
                'brand' => $brand,
                'name' => filled($c['name'] ?? null) ? (string) $c['name'] : self::NAMES[$brand],
                'action' => (string) $c['action'],
                'active' => (bool) ($c['active'] ?? false),
            ];
        }
        if (count(array_filter($out, fn (array $o) => $o['active'])) > 1) {
            throw new InvalidArgumentException('Only one company of the switch can be active.');
        }
        if (count($out) > 3) {
            throw new InvalidArgumentException('The company switch shows up to 3 options; 4 or more need a list (not in ryr/ui yet).');
        }

        return $out;
    }

    /** The decorative mark of an option (aria-hidden: the name is the accessible name). */
    public static function mark(string $brand): string
    {
        return match ($brand) {
            'segurex' => '<svg viewBox="'.self::SEGUREX_VIEWBOX.'" width="11" height="14" aria-hidden="true" focusable="false">'.self::SEGUREX.'</svg>',
            'derivados' => '<svg viewBox="'.self::SDC_VIEWBOX.'" width="12" height="15" aria-hidden="true" focusable="false">'.self::SDC.'</svg>',
            default => Icons::svg('layers', 16),
        };
    }
}
