<?php

namespace Ryr\Ui\Support;

use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/**
 * Names, ids and errors of form fields.
 * clientes[0][email] -> key clientes.0.email (validation, old input) and id clientes-0-email.
 */
final class Field
{
    public static function key(string $name): string
    {
        $key = str_replace(['[]', '[', ']'], ['', '.', ''], $name);

        return trim(preg_replace('/\.+/', '.', $key) ?? $key, '.');
    }

    public static function id(string $name, ?string $suffix = null): string
    {
        $id = preg_replace('/[^A-Za-z0-9_-]+/', '-', self::key($name).($suffix !== null && $suffix !== '' ? '-'.$suffix : '')) ?? '';

        return trim($id, '-');
    }

    /** First error of a key; a list field (soportes[]) also reports soportes.0, soportes.1… */
    public static function error(mixed $errors, ?string $key): ?string
    {
        if ($key === null || $key === '') {
            return null;
        }

        $bag = $errors instanceof ViewErrorBag ? $errors->getBag('default') : $errors;

        if (! $bag instanceof MessageBag) {
            return null;
        }

        return $bag->first($key) ?: ($bag->first($key.'.*') ?: null);
    }

    /** Old input after a failed submit, when the request has a session. */
    public static function old(?string $key, mixed $default = null): mixed
    {
        if ($key === null || $key === '' || ! app()->bound('request')) {
            return $default;
        }

        $request = request();

        return $request->hasSession() ? $request->old($key, $default) : $default;
    }

    public static function hasOldInput(): bool
    {
        $request = app()->bound('request') ? request() : null;

        return $request !== null && $request->hasSession() && $request->session()->hasOldInput();
    }

    /** @param  array<int, string|null>  $ids */
    public static function describedBy(array $ids): ?string
    {
        $tokens = preg_split('/\s+/', trim(implode(' ', array_filter($ids, fn ($id) => filled($id))))) ?: [];
        $value = implode(' ', array_unique(array_filter($tokens)));

        return $value === '' ? null : $value;
    }
}
