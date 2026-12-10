{{--
    <x-ryr::upload name="soportes[]" label="Soporte" />
    A real <input type="file"> inside its <label> (keyboard and no-JS work), «Elegir archivos» and, on touch
    or phones, «Tomar foto» (the only input with capture). Limits are said before choosing. Validate again on
    the server: 'soportes.*' => 'file|mimes:jpg,jpeg,png,pdf|max:10240'.
    With JS: list with thumbnails, photos reduced to JPEG 0.8 (longest side 1600 px) before upload, GOV.UK
    errors. mode="form" (default): the reduced files travel with the form. mode="events": the app uploads
    each file on "ryr-upload-file" and reports el.ryrUpload.progress(id, %) / done(id) / fail(id, msg).
--}}
@props([
    'name',
    'label',
    'hint' => 'PDF, JPG o PNG, hasta 10 MB cada uno y máximo 10 archivos. Las fotos se reducen antes de subir.',
    'error' => null,
    'accept' => 'application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png',
    'types' => 'application/pdf,image/jpeg,image/png',
    'multiple' => true,
    'camera' => true,
    'maxFiles' => 10,
    'maxBytes' => 10485760,
    'mode' => 'form',
    'id' => null,
])

@use('Ryr\Ui\Support\Field')
@php
    $key = Field::key($name);
    $id ??= Field::id($name);
    $message = $error === false ? null : (is_string($error) ? $error : Field::error($errors ?? null, $key));
    $titleId = "{$id}-label";
    $hintId = filled($hint) ? "{$id}-hint" : null;
    $errorId = filled($message) ? "{$id}-error" : null;
    $describedBy = Field::describedBy([$hintId, $errorId]);
@endphp

<div class="ryr-field" @if (filled($message)) data-error @endif>
    <span class="ryr-label" id="{{ $titleId }}">{{ $label }}</span>
    <div {{ $attributes->class('ryr-upload')->merge([
        'id' => "{$id}-upload",
        'role' => 'group',
        'aria-labelledby' => $titleId,
        'data-module' => 'ryr-upload',
        'data-mode' => $mode === 'events' ? 'events' : 'form',
        'data-max-files' => $maxFiles,
        'data-max-bytes' => $maxBytes,
        'data-types' => $types,
        'data-invalid' => filled($message) ? true : null,
    ]) }}>
        @if ($hintId)
        <p class="ryr-hint" id="{{ $hintId }}">{{ $hint }}</p>
        @endif
        @if (filled($message))
        <p class="ryr-error" id="{{ $errorId }}">{!! \Ryr\Ui\Support\Icons::svg('alert', 16) !!}<span><span class="ryr-sr-only">Error: </span>{{ $message }}</span></p>
        @endif
        <label class="ryr-upload__zone" for="{{ $id }}">
            <input class="ryr-upload__input ryr-sr-only" id="{{ $id }}" type="file" name="{{ $name }}" accept="{{ $accept }}" @if ($multiple) multiple @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif @if (filled($message)) aria-invalid="true" @endif>
            {!! \Ryr\Ui\Support\Icons::svg('file', 26) !!}
            <span class="ryr-upload__drag">Arrastra los archivos aquí, o</span>
            <span class="ryr-btn ryr-btn--secondary ryr-ctrl ryr-upload__button">Elegir archivos</span>
        </label>
        @if ($camera)
        <div class="ryr-upload__ways">
            <label class="ryr-btn ryr-btn--secondary ryr-ctrl ryr-upload__camera-btn" for="{{ $id }}-camera">
                <input class="ryr-upload__camera ryr-sr-only" id="{{ $id }}-camera" type="file" name="{{ $name }}" accept="image/*" capture="environment" @if ($hintId) aria-describedby="{{ $hintId }}" @endif>
                {!! \Ryr\Ui\Support\Icons::svg('camera', 18) !!}Tomar foto
            </label>
        </div>
        @endif
        <p class="ryr-upload__notice" hidden></p>
        <ul class="ryr-upload__list" aria-label="Archivos de {{ \Illuminate\Support\Str::lower($label) }}"></ul>
        <p class="ryr-sr-only ryr-upload__live" role="status" aria-live="polite"></p>
    </div>
</div>
