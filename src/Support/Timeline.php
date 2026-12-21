<?php

namespace Ryr\Ui\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use InvalidArgumentException;

/**
 * Event kinds, round results and Bogotá times of <x-ryr::timeline>. Status is always icon + word, never colour
 * alone; the tone is one of the <x-ryr::status> tones (info is the neutral grey).
 */
final class Timeline
{
    public const TIMEZONE = 'America/Bogota';

    /** status => [tone, icon, word] */
    public const STATUSES = [
        'received' => ['info', 'file', 'Recibido'],
        'resubmitted' => ['info', 'send', 'Reenviado'],
        'step' => ['info', 'clock', 'Iniciado'],
        'approved' => ['ok', 'check', 'Aprobado'],
        'returned' => ['warn', 'bounce', 'Devuelto'],
        'rejected' => ['crit', 'x', 'Rechazado'],
        'withdrawn' => ['info', 'minus-circle', 'Retirado'],
        'delivered' => ['ok', 'check', 'Entregado'],
        'retrying' => ['warn', 'rotate', 'Reintentando'],
        'failed' => ['crit', 'alert', 'Falló'],
    ];

    /** The events that close a round, in the order a round result is looked for. */
    public const DECISIVE = ['approved', 'returned', 'rejected', 'withdrawn'];

    private const PENDING = ['info', 'clock', 'En curso'];

    private const MONTHS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sept', 'oct', 'nov', 'dic'];

    /** @return array{0: string, 1: string, 2: string} */
    public static function status(string $status): array
    {
        if (! isset(self::STATUSES[$status])) {
            throw new InvalidArgumentException("Unknown timeline status [{$status}]: use ".implode(', ', array_keys(self::STATUSES)).'.');
        }

        return self::STATUSES[$status];
    }

    /** A round's result pill: one of the decisive statuses, or «En curso» (null or "pending"). */
    public static function result(?string $result): array
    {
        if ($result === null || $result === 'pending') {
            return self::PENDING;
        }
        if (! in_array($result, self::DECISIVE, true)) {
            throw new InvalidArgumentException("Unknown round result [{$result}]: use pending, ".implode(', ', self::DECISIVE).'.');
        }

        return self::STATUSES[$result];
    }

    public static function moment(mixed $at, string $timezone = self::TIMEZONE): CarbonImmutable
    {
        $moment = $at instanceof DateTimeInterface ? CarbonImmutable::instance($at) : CarbonImmutable::parse((string) $at);

        return $moment->setTimezone($timezone);
    }

    /** «11 dic 2026, 3:42 p. m.» */
    public static function dateTime(mixed $at, string $timezone = self::TIMEZONE): string
    {
        $m = self::moment($at, $timezone);

        return $m->day.' '.self::MONTHS[$m->month - 1].' '.$m->year.', '.self::time($m);
    }

    /** The machine-readable value of <time datetime>, with its offset (-05:00). */
    public static function iso(mixed $at, string $timezone = self::TIMEZONE): string
    {
        return self::moment($at, $timezone)->toIso8601String();
    }

    /** «4 eventos · 2–3 dic», from a round's events (oldest first). */
    public static function meta(array $events, string $timezone = self::TIMEZONE): string
    {
        $n = count($events);
        $count = $n === 1 ? '1 evento' : "{$n} eventos";
        if ($n === 0) {
            return $count;
        }
        $a = self::moment($events[0]['at'], $timezone);
        $b = self::moment($events[$n - 1]['at'], $timezone);
        $range = match (true) {
            $a->isSameDay($b) => $a->day.' '.self::MONTHS[$a->month - 1],
            $a->month === $b->month && $a->year === $b->year => $a->day.'–'.$b->day.' '.self::MONTHS[$b->month - 1],
            default => $a->day.' '.self::MONTHS[$a->month - 1].' – '.$b->day.' '.self::MONTHS[$b->month - 1],
        };

        return "{$count} · {$range}";
    }

    /**
     * Rounds for the shortcut <x-ryr::timeline :rounds="…">: a list of rounds, each either a list of events or
     * ['result' => …, 'events' => […]]. Events are arrays, Arrayable or objects with snake_case keys: at, person,
     * on_behalf_of, action, status, status_label, reason, note, rule, rule_version. A round without a result takes
     * its last decisive event, or «En curso».
     *
     * @return list<array{number: int, result: ?string, events: list<array<string, mixed>>}>
     */
    public static function rounds(iterable $rounds): array
    {
        $out = [];
        $i = 0;
        foreach ($rounds as $round) {
            $round = self::toArray($round);
            $events = array_key_exists('events', $round) ? $round['events'] : $round;
            $events = array_values(array_map(self::event(...), is_iterable($events) ? [...$events] : []));
            $result = $round['result'] ?? null;
            if (! array_key_exists('events', $round) || $result === null) {
                $decisive = array_values(array_filter(array_reverse($events), fn (array $e) => in_array($e['status'], self::DECISIVE, true)));
                $result = $decisive[0]['status'] ?? null;
            }
            $out[] = ['number' => (int) ($round['number'] ?? ++$i), 'result' => $result, 'events' => $events];
            $i = max($i, $out[count($out) - 1]['number']);
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private static function event(mixed $event): array
    {
        $e = self::toArray($event);
        foreach (['at', 'action', 'status'] as $key) {
            if (blank($e[$key] ?? null)) {
                throw new InvalidArgumentException("A timeline event needs [{$key}].");
            }
        }
        self::status((string) $e['status']);

        return $e + ['person' => null, 'on_behalf_of' => null, 'status_label' => null, 'reason' => null, 'note' => null, 'rule' => null, 'rule_version' => null];
    }

    /** @return array<string|int, mixed> */
    private static function toArray(mixed $value): array
    {
        return match (true) {
            is_array($value) => $value,
            $value instanceof Arrayable => $value->toArray(),
            is_iterable($value) => [...$value],
            is_object($value) => get_object_vars($value),
            default => [],
        };
    }

    private static function time(CarbonImmutable $m): string
    {
        $hour = $m->hour % 12 === 0 ? 12 : $m->hour % 12;

        return $hour.':'.$m->format('i').' '.($m->hour < 12 ? 'a. m.' : 'p. m.');
    }
}
