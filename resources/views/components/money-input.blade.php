{{--
    <x-ryr::money-input name="valor" label="Valor prometido" hint="Saldo abierto: $ 7.599.750." :max="$saldo" />
    <x-ryr::money-input name="abono" label="Abono" :decimals="2" :value="1215500.5" />
    Colombian pesos: thousands «.» while typing, decimal «,», 0 to 2 decimals (default 0, a typed comma is then
    ignored wherever it is typed). value is the clean number (1215500.5); a fraction longer than the field's
    decimals is rounded half up when shown (1215500.5 with 0 decimals shows «1.215.501» and sends 1215501), and
    the max warning compares that rounded value. The «$» prefix sits outside the editable text.
    Without JS the visible input carries the name and the typed digits reach the server as typed; with JS the
    plain number travels in a hidden input with the name. Validate on the server either way.
    :max is the clean number; a formatted string («7.599.750» or «7.599.750,5») is read in that notation and
    anything still not numeric is ignored. It only warns next to the field («Supera el saldo abierto
    ($ 7.599.750).», or max-message); it never blocks the submit. A minus sign is refused with a message. Errors follow <x-ryr::input>.
--}}
@props([
    'name',
    'label' => null,
    'hint' => null,
    'error' => null,
    'value' => null,
    'decimals' => 0,
    'max' => null,
    'maxMessage' => null,
    'prefix' => '$',
    'id' => null,
])

@use('Ryr\Ui\Support\Field')
@php
    $decimals = max(0, min(2, (int) $decimals));
    // Plain notation for numbers (never 1.0E+15 or a locale comma): 4000000.0 -> 4000000, 1215500.50 -> 1215500.5.
    $plain = fn ($n) => is_float($n) ? rtrim(rtrim(sprintf('%.2F', $n), '0'), '.') : (filled($n) ? trim((string) $n) : null);
    $key = Field::key($name);
    $id ??= Field::id($name);
    $message = $error === false ? null : (is_string($error) ? $error : Field::error($errors ?? null, $key));
    $value = $plain(Field::old($key, $value));
    // A formatted max («7.599.750», dots as thousands, comma decimal) would reach the script as 7.599.
    $max = $plain($max);
    if ($max !== null && ! is_numeric($max)) {
        $max = str_replace(['.', ','], ['', '.'], str_replace(' ', '', $max));
        $max = is_numeric($max) ? $max : null;
    }
    // Half up to the field's decimals on the digit string, like money.js (no float on the way).
    $round = function (string $n) use ($decimals): string {
        if (! preg_match('/^(\d*)\.(\d+)$/', $n, $m) || strlen($m[2]) <= $decimals) return $n;
        $digits = $m[1].substr($m[2], 0, $decimals);
        if ($m[2][$decimals] >= '5') {
            for ($i = strlen($digits) - 1; $i >= 0 && $digits[$i] === '9'; $i--) $digits[$i] = '0';
            $digits = $i < 0 ? '1'.$digits : substr_replace($digits, (string) ((int) $digits[$i] + 1), $i, 1);
        }
        $cut = strlen($digits) - $decimals;
        return ($cut > 0 ? substr($digits, 0, $cut) : '0').($decimals > 0 ? '.'.substr($digits, $cut) : '');
    };
    $hintId = filled($hint) ? "{$id}-hint" : null;
    $warnId = "{$id}-warn";
    $errorId = filled($message) ? "{$id}-error" : null;

    // The warning also shows without JS when the printed value is over the max (same text the script writes).
    $warning = null;
    if (is_numeric($max) && (float) $max > 0 && is_numeric($value) && (float) $round($value) > (float) $max) {
        [$integer, $fraction] = array_pad(explode('.', $round($max), 2), 2, '');
        $shown = number_format((float) $integer, 0, ',', '.').($fraction !== '' ? ",{$fraction}" : '');
        $warning = $maxMessage ?: 'Supera el saldo abierto ('.(filled($prefix) ? "{$prefix} " : '').$shown.').';
    }

    $control = $attributes->except(['aria-describedby'])->class(['ryr-input', 'ryr-input--num', 'ryr-money__input'])->merge([
        'type' => 'text',
        'id' => $id,
        'name' => $name,
        'value' => $value,
        'inputmode' => $decimals > 0 ? 'decimal' : 'numeric',
        'autocomplete' => 'off',
        'aria-invalid' => filled($message) ? 'true' : null,
        'aria-describedby' => Field::describedBy([$attributes->get('aria-describedby'), $hintId, $warnId, $errorId]),
    ]);
@endphp

<div class="ryr-field" @if (filled($message)) data-error @endif>
    @if (filled($label))
    <label class="ryr-label" for="{{ $id }}">{{ $label }}</label>
    @endif
    <div class="ryr-money" data-module="ryr-money-input" data-decimals="{{ $decimals }}" data-prefix="{{ $prefix }}" data-prefix-length="{{ min(4, mb_strlen((string) $prefix)) }}" @if ($max !== null) data-max="{{ $max }}" @endif @if (filled($maxMessage)) data-max-message="{{ $maxMessage }}" @endif>
        @if (filled($prefix))
        <span class="ryr-money__prefix" aria-hidden="true">{{ $prefix }}</span>
        @endif
        <input {{ $control }}>
    </div>
    @if ($hintId)
    <p class="ryr-hint" id="{{ $hintId }}">{{ $hint }}</p>
    @endif
    <p class="ryr-money__warn" id="{{ $warnId }}" role="status">@if ($warning){!! \Ryr\Ui\Support\Icons::svg('alert', 16) !!}<span>{{ $warning }}</span>@endif</p>
    @if (filled($message))
    <p class="ryr-error" id="{{ $errorId }}">{!! \Ryr\Ui\Support\Icons::svg('alert', 16) !!}<span><span class="ryr-sr-only">Error: </span>{{ $message }}</span></p>
    @endif
</div>
