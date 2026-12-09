<?php

namespace Ryr\Ui\Support;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use JsonSerializable;

/**
 * The state of a bulk mail run, as <x-ryr::bulk-progress> renders it and as its poll endpoint returns it:
 * return response()->json(BulkRun::from($envio)). from() turns an array, Arrayable, JsonSerializable or plain
 * object into one snake_case shape with ISO 8601 times, so the server render and the JSON the script reads are
 * the same data. texts() builds the copy; resources/js/bulk-progress.js builds the same strings in the browser.
 */
final class BulkRun
{
    public const STATUSES = ['scheduled', 'sending', 'finished'];

    public const COUNTS = ['pending', 'sending', 'sent', 'bounced', 'failed', 'no_email', 'excluded'];

    /**
     * @return array{title: string, status: string, started_at: ?string, finished_at: ?string, started_by: ?string,
     *     retries: int, counts: array<string, int>, failures: list<array{client: string, email: string, reason: string, kind: string}>}
     */
    public static function from(mixed $run): array
    {
        $run = self::toArray($run);
        $status = $run['status'] ?? 'scheduled';
        if (! in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Unknown bulk run status ['.(is_scalar($status) ? $status : gettype($status)).']: use '.implode(', ', self::STATUSES).'.');
        }

        $counts = self::toArray($run['counts'] ?? []);
        $failures = [];
        foreach ($run['failures'] ?? [] as $failure) {
            $failure = self::toArray($failure);
            $failures[] = [
                'client' => (string) ($failure['client'] ?? ''),
                'email' => (string) ($failure['email'] ?? ''),
                'reason' => (string) ($failure['reason'] ?? ''),
                'kind' => ($failure['kind'] ?? 'failed') === 'bounced' ? 'bounced' : 'failed',
            ];
        }
        // Failed first (they can be retried), then bounced; usort keeps the app's order inside each group.
        usort($failures, fn ($a, $b) => ($a['kind'] === 'failed' ? 0 : 1) <=> ($b['kind'] === 'failed' ? 0 : 1));

        return [
            'title' => (string) ($run['title'] ?? ''),
            'status' => $status,
            'started_at' => self::iso($run['started_at'] ?? null),
            'finished_at' => self::iso($run['finished_at'] ?? null),
            'started_by' => filled($run['started_by'] ?? null) ? (string) $run['started_by'] : null,
            'retries' => max(0, (int) ($run['retries'] ?? 0)),
            'counts' => array_combine(self::COUNTS, array_map(fn ($key) => max(0, (int) ($counts[$key] ?? 0)), self::COUNTS)),
            'failures' => $failures,
        ];
    }

    /**
     * Figures of the bar: excluded clients and clients without an e-mail are never mails to send.
     *
     * @return array{to_send: int, done: int, left: int, clients: int, ratio: float}
     */
    public static function totals(array $run): array
    {
        $c = $run['counts'];
        $toSend = $c['pending'] + $c['sending'] + $c['sent'] + $c['bounced'] + $c['failed'];
        $done = $c['sent'] + $c['bounced'] + $c['failed'];

        return [
            'to_send' => $toSend,
            'done' => $done,
            'left' => $toSend - $done,
            'clients' => $toSend + $c['no_email'] + $c['excluded'],
            'ratio' => $toSend > 0 ? $done / $toSend : 0.0,
        ];
    }

    /** «5:00 p. m.» in the app timezone, the same string Intl.DateTimeFormat('es-CO') gives in the browser. */
    public static function time(?string $iso, ?string $timezone = null): ?string
    {
        return $iso === null ? null : Carbon::parse($iso)->setTimezone($timezone ?? config('app.timezone', 'UTC'))->locale('es')->isoFormat('h:mm a');
    }

    /** 1234 -> «1.234» (Intl's Spanish locales would print «1234»). */
    public static function number(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }

    /** Every sentence the component shows, keyed like the script's texts(). */
    public static function texts(array $run, int $perMinute = 0, ?string $timezone = null): array
    {
        $t = self::totals($run);
        $n = fn (int $value) => self::number($value);
        $start = self::time($run['started_at'], $timezone);
        $end = self::time($run['finished_at'], $timezone);
        $by = $run['started_by'];
        $failed = $run['counts']['failed'];
        // «p. m.» already ends in a dot: a sentence that ends on a time takes no second one.
        $stop = fn (string $sentence) => str_ends_with($sentence, '.') ? $sentence : "{$sentence}.";

        [$when, $notice] = match ($run['status']) {
            'scheduled' => [$start ? "Sale a las {$start}" : null, $start ? $stop("Este envío sale solo a las {$start}") : null],
            'sending' => [
                $start ? "Empezó a las {$start}" : null,
                $by ? $stop("{$by} empezó este envío".($start ? " a las {$start}" : '')).' Lo ves en vivo: se actualiza sin recargar.' : null,
            ],
            'finished' => [
                $start && $end ? "Empezó a las {$start} y terminó a las {$end}" : ($end ? "Terminó a las {$end}" : ($start ? "Empezó a las {$start}" : null)),
                $by ? $stop("{$by} empezó este envío".($start ? " a las {$start}" : '').($end ? " y terminó a las {$end}" : '')) : null,
            ],
        };
        $rate = $run['status'] !== 'finished' && $perMinute > 0 ? "a {$n($perMinute)} por minuto" : null;

        return [
            'meta' => implode(' · ', array_filter([$when, $n($t['clients']).($t['clients'] === 1 ? ' cliente' : ' clientes'), $rate])),
            'notice' => $notice,
            'state' => $run['status'] === 'finished' ? ($failed > 0 ? 'finished-failed' : 'finished') : $run['status'],
            'left' => $t['left'] === 0 ? 'No falta ninguno' : ($t['left'] === 1 ? 'Falta 1' : "Faltan {$n($t['left'])}"),
            'value' => "{$n($t['done'])} de {$n($t['to_send'])} correos procesados",
            'out' => "No se envían {$n($run['counts']['excluded'])} excluidos ni {$n($run['counts']['no_email'])} sin correo.",
            'heading' => $run['failures'] ? 'Fallidos y rebotados ('.$n(count($run['failures'])).')' : 'Fallidos y rebotados',
            'empty' => $run['status'] === 'scheduled' ? 'Todavía no sale ningún correo.' : 'Ningún correo falló ni rebotó.',
            'retry' => "Reintentar fallidos ({$n($failed)})",
        ];
    }

    private static function iso(mixed $value): ?string
    {
        return blank($value) ? null : Carbon::parse($value)->toIso8601String();
    }

    private static function toArray(mixed $value): array
    {
        return match (true) {
            is_array($value) => $value,
            $value instanceof Arrayable => $value->toArray(),
            $value instanceof JsonSerializable => (array) $value->jsonSerialize(),
            is_object($value) => get_object_vars($value),
            default => [],
        };
    }
}
