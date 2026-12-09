{{--
    <x-ryr::button variant="primary|secondary|ghost|danger" size="s|m|l" icon="plus" icon:trailing="chevron-right">
    One primary per screen (opaque company fill). Secondary is a glass control. With href it renders <a>.
    Icon only: no slot text, then label (or aria-label) names it. type="submit" gets the loading state
    automatically (spinner + «Enviando…», aria-disabled, polite message); :loading="false" turns it off and
    loading="Guardando…" changes the text. No outer margins.
--}}
@props([
    'variant' => 'secondary',
    'size' => 'm',
    'icon' => null,
    'href' => null,
    'type' => 'button',
    'loading' => null,
    'disabled' => false,
    'label' => null,
    'block' => false,
])

@php
    if (! in_array($variant, ['primary', 'secondary', 'ghost', 'danger'], true)) {
        throw new InvalidArgumentException("Unknown button variant [{$variant}]: use primary, secondary, ghost or danger.");
    }
    if (! in_array($size, ['s', 'm', 'l'], true)) {
        throw new InvalidArgumentException("Unknown button size [{$size}]: use s, m or l.");
    }

    $trailing = $attributes->get('icon:trailing') ?? $attributes->get('icon-trailing');
    $iconOnly = filled($icon) && $slot->isEmpty();
    $name = $label ?? $attributes->get('aria-label');

    if ($iconOnly && blank($name)) {
        throw new InvalidArgumentException('An icon-only button needs a label (or aria-label) that names it.');
    }
    if (! $iconOnly && $slot->isEmpty() && blank($name)) {
        throw new InvalidArgumentException('A button needs text.');
    }

    $isLink = filled($href);
    $isSubmit = ! $isLink && $type === 'submit';
    $auto = $loading === null ? $isSubmit : ($loading !== false && $isSubmit);
    $loadingText = is_string($loading) && $loading !== '' ? $loading : null;

    $classes = [
        'ryr-btn',
        "ryr-btn--{$variant}",
        'ryr-ctrl' => $variant === 'secondary',
        "ryr-btn--{$size}" => $size !== 'm',
        'ryr-btn--icon' => $iconOnly,
        'ryr-btn--block' => (bool) $block,
    ];
    $attributes = $attributes->except(['icon:trailing', 'icon-trailing', 'aria-label'])->class($classes);
    $iconSize = $size === 'l' ? 20 : 18;
@endphp

@if ($isLink && ! $disabled)
<a {{ $attributes->merge(['href' => $href, 'aria-label' => $iconOnly ? $name : null]) }}>
@elseif ($isLink)
<a {{ $attributes->merge(['role' => 'link', 'aria-disabled' => 'true', 'aria-label' => $iconOnly ? $name : null]) }}>
@else
<button {{ $attributes->merge([
    'type' => $type,
    'disabled' => (bool) $disabled,
    'aria-label' => $iconOnly ? $name : null,
    'data-module' => $auto ? 'ryr-submit' : null,
    'data-loading-text' => $auto ? $loadingText : null,
]) }}>
@endif
@if (filled($icon))
{!! \Ryr\Ui\Support\Icons::svg($icon, $iconSize) !!}
@endif
@unless ($iconOnly)
{{ $slot->isEmpty() ? $name : $slot }}
@endunless
@if (filled($trailing))
{!! \Ryr\Ui\Support\Icons::svg($trailing, $iconSize) !!}
@endif
@if ($isLink)
</a>
@else
</button>
@endif
