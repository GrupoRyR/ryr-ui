{{--
    <x-ryr::theme-toggle />: the sun / moon button of the top bar. The icon and the label say what a click does
    («Cambiar a modo oscuro» / «Cambiar a modo claro»). The choice is saved in this browser and restored before the
    first paint by the script @ryrStyles prints, so the page never flashes the other theme.
    action="{{ route('perfil.tema') }}": also POSTs theme=light|dark with the CSRF token, so the app can save it per
    user and print it with @ryrHtmlAttributes($brand, $user->theme); a theme printed by the server wins over this
    browser's. Without JS the button stays hidden and the page follows the operating system.
--}}
@props(['action' => null, 'id' => null])

<button {{ $attributes->class('ryr-btn ryr-btn--ghost ryr-btn--icon ryr-theme-toggle')->merge([
    'type' => 'button',
    'id' => $id,
    'aria-label' => 'Cambiar a modo oscuro',
    'data-module' => 'ryr-theme-toggle',
    'data-action' => filled($action) ? $action : null,
    'data-csrf' => filled($action) ? csrf_token() : null,
    'hidden' => true,
]) }}>{!! \Ryr\Ui\Support\Icons::svg('moon', 18, null, 'ryr-icon ryr-theme-toggle__moon') !!}{!! \Ryr\Ui\Support\Icons::svg('sun', 18, null, 'ryr-icon ryr-theme-toggle__sun') !!}</button>
