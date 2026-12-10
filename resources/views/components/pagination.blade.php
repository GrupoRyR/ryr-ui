{{--
    <x-ryr::pagination :paginator="$clientes" />: «Anterior» / «Siguiente» for any Laravel paginator
    (paginate(), simplePaginate(), cursorPaginate()); a length-aware one also says «Página X de Y».
    Keeps the current query string (search, filters, sort). Renders nothing when everything fits.
--}}
@props(['paginator', 'label' => 'Paginación'])

@use('Illuminate\Contracts\Pagination\CursorPaginator')
@use('Illuminate\Contracts\Pagination\LengthAwarePaginator')
@use('Illuminate\Contracts\Pagination\Paginator')
@php
    if (! $paginator instanceof Paginator && ! $paginator instanceof CursorPaginator) {
        throw new InvalidArgumentException('The pagination component needs a Laravel paginator.');
    }
    $pageName = method_exists($paginator, 'getPageName') ? $paginator->getPageName() : (method_exists($paginator, 'getCursorName') ? $paginator->getCursorName() : 'page');
    if (app()->bound('request')) {
        $paginator->appends(\Illuminate\Support\Arr::except(request()->query(), [$pageName]));
    }
    $hasPages = $paginator instanceof CursorPaginator
        ? ($paginator->previousPageUrl() !== null || $paginator->nextPageUrl() !== null)
        : $paginator->hasPages();
    $prev = $paginator->previousPageUrl();
    $next = $paginator->nextPageUrl();
@endphp

@if ($hasPages)
<nav {{ $attributes->class('ryr-pagination')->merge(['aria-label' => $label]) }}>
    @if ($prev)
    <a class="ryr-btn ryr-btn--secondary ryr-ctrl" href="{{ $prev }}" rel="prev">{!! \Ryr\Ui\Support\Icons::svg('chevron-left', 18) !!}Anterior</a>
    @else
    <span class="ryr-btn ryr-btn--secondary ryr-ctrl" role="link" aria-disabled="true">{!! \Ryr\Ui\Support\Icons::svg('chevron-left', 18) !!}Anterior</span>
    @endif

    @if ($paginator instanceof LengthAwarePaginator)
    <p class="ryr-pagination__status">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</p>
    @endif

    @if ($next)
    <a class="ryr-btn ryr-btn--secondary ryr-ctrl" href="{{ $next }}" rel="next">Siguiente{!! \Ryr\Ui\Support\Icons::svg('chevron-right', 18) !!}</a>
    @else
    <span class="ryr-btn ryr-btn--secondary ryr-ctrl" role="link" aria-disabled="true">Siguiente{!! \Ryr\Ui\Support\Icons::svg('chevron-right', 18) !!}</span>
    @endif
</nav>
@endif
