{{--
    <x-ryr::error-summary />: GOV.UK error summary at the top of the form. Lists every error of $errors
    with a link to its field (id from the field name: clientes.0.email -> #clientes-0-email; map other ids
    with :fields="['email' => 'correo']"). It takes focus when the page loads. Renders nothing without
    errors. Also prefix the page title: <title>{{ $errors->any() ? 'Error: ' : '' }}Nueva solicitud</title>.
--}}
@props(['errors' => null, 'fields' => [], 'title' => null, 'id' => 'ryr-error-summary'])

@php
    $bag = $errors ?? ($__env->shared('errors') ?? null);
    $bag = $bag instanceof \Illuminate\Support\ViewErrorBag ? $bag->getBag('default') : $bag;
    $items = [];
    if ($bag instanceof \Illuminate\Support\MessageBag) {
        foreach ($bag->getMessages() as $key => $messages) {
            $items[] = ['href' => '#'.($fields[$key] ?? \Ryr\Ui\Support\Field::id($key)), 'message' => $messages[0]];
        }
    }
    $count = count($items);
    $title ??= $count === 1 ? 'Revisa 1 dato antes de enviar' : "Revisa {$count} datos antes de enviar";
@endphp

@if ($count > 0)
<div {{ $attributes->class(['ryr-alert', 'ryr-alert--crit', 'ryr-error-summary'])->merge([
    'id' => $id,
    'tabindex' => '-1',
    'aria-labelledby' => "{$id}-title",
    'data-module' => 'ryr-error-summary',
]) }}>
    {!! \Ryr\Ui\Support\Icons::svg('alert', 20) !!}
    <div class="ryr-alert__body" role="alert">
        <h2 class="ryr-alert__title" id="{{ $id }}-title">{{ $title }}</h2>
        <ul class="ryr-error-summary__list">
            @foreach ($items as $item)
            <li><a href="{{ $item['href'] }}">{{ $item['message'] }}</a></li>
            @endforeach
        </ul>
    </div>
</div>
@endif
