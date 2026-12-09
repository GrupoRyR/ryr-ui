{{--
    <x-ryr::icon name="check" />: an inline 24 x 24 stroke icon in currentColor.
    Decorative (aria-hidden) unless it gets a label, then it is an image with that name.
--}}
@props(['name', 'size' => 20, 'label' => null])

{!! \Ryr\Ui\Support\Icons::svg($name, (int) $size, $label, trim('ryr-icon '.$attributes->get('class'))) !!}
