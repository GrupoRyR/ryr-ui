{{--
    <x-ryr::company-switch :companies="[
        ['brand' => 'segurex', 'action' => route('empresa.cambiar', 'segurex'), 'active' => $empresa === 'segurex'],
        ['brand' => 'derivados', 'action' => route('empresa.cambiar', 'derivados'), 'active' => $empresa === 'derivados'],
        ['brand' => 'neutral', 'name' => 'Todas', 'action' => route('empresa.cambiar', 'todas'), 'active' => $empresa === 'todas'],
    ]" />
    In the top bar, only for people with 2 or more companies: with fewer options it renders nothing. Each option is
    a form that POSTs with the CSRF token to its action and reloads the session, never a colour change in the browser.
    The active option is the selected pill in the page's brand (the app prints data-brand of the active company;
    «Todas» is Neutral). Brand mark on a white disc + the name; phones show the marks only and the name stays the
    accessible name. Up to 3 options. No glass of its own: the top bar already is glass.
--}}
@props(['companies' => [], 'label' => 'Empresa', 'id' => 'ryr-empresa'])

@php $options = \Ryr\Ui\Support\CompanySwitch::options($companies); @endphp

@if (count($options) >= 2)
<div {{ $attributes->class('ryr-company')->merge(['id' => $id, 'role' => 'group', 'aria-labelledby' => "{$id}-label"]) }}>
    <span class="ryr-sr-only" id="{{ $id }}-label">{{ $label }}</span>
    <div class="ryr-seg ryr-company__seg">
        @foreach ($options as $option)
        <form method="POST" action="{{ $option['action'] }}" class="ryr-company__form">
            <input type="hidden" name="_token" value="{{ csrf_token() }}" autocomplete="off">
            <button type="submit" class="ryr-seg__opt ryr-company__opt" data-brand-option="{{ $option['brand'] }}" @if ($option['active']) aria-current="true" @endif><span class="ryr-company__disc">{!! \Ryr\Ui\Support\CompanySwitch::mark($option['brand']) !!}</span><span class="ryr-company__name">{{ $option['name'] }}</span></button>
        </form>
        @endforeach
    </div>
</div>
@endif
