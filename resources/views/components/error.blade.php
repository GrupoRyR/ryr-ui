{{--
    <x-ryr::error name="email" />: the inline error of a field, read from $errors by name (or a message).
    Its id is "<field id>-error", the id the control lists in aria-describedby. A visually hidden «Error:»
    prefix tells screen readers what it is. Renders nothing without a message.
--}}
@props(['name' => null, 'message' => null, 'id' => null])
@php
    $key = $name !== null ? \Ryr\Ui\Support\Field::key($name) : null;
    $message ??= \Ryr\Ui\Support\Field::error($errors ?? null, $key);
    $id ??= $name !== null ? \Ryr\Ui\Support\Field::id($name).'-error' : null;
@endphp
@if (filled($message))
<p {{ $attributes->class('ryr-error')->merge(['id' => $id]) }}>{!! \Ryr\Ui\Support\Icons::svg('alert', 16) !!}<span><span class="ryr-sr-only">Error: </span>{{ $message }}</span></p>
@endif
