{{--
    Campo con búsqueda en el servidor (resources/js/buscador.js). Envía el id
    en un campo oculto; el texto solo sirve para buscar.
    $elegido: resultado ya elegido ({id, texto, detalle, datos}) o null.
    Los atributos extra (p. ej. data-producto) van en el campo oculto.
    $con: nombre de otro campo del formulario cuyo valor se envía al buscar
    (p. ej. proveedor_id para ver solo lo que surte ese proveedor).
--}}
@props(['name', 'id', 'url', 'elegido' => null, 'placeholder' => 'Escriba para buscar…', 'requerido' => false, 'error' => null, 'compacto' => false, 'con' => null])

<div data-buscador data-url="{{ $url }}" @if ($con) data-con="{{ $con }}" @endif class="relative">
    <input type="hidden" name="{{ $name }}" value="{{ $elegido['id'] ?? '' }}" {{ $attributes }}
           @foreach (($elegido['datos'] ?? []) as $clave => $valor) data-{{ $clave }}="{{ $valor }}" @endforeach>
    <div class="relative">
        <x-icono nombre="buscar" class="pointer-events-none absolute left-3 top-1/2 size-4! -translate-y-1/2 text-tinta-suave" />
        <input id="{{ $id }}" type="text" data-buscador-texto role="combobox" aria-autocomplete="list" aria-expanded="false"
               aria-controls="{{ $id }}-lista" autocomplete="off" spellcheck="false" maxlength="100"
               value="{{ $elegido['texto'] ?? '' }}" placeholder="{{ $placeholder }}" @required($requerido)
               class="campo {{ $compacto ? 'campo-compacto' : '' }} pl-9"
               @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
    </div>
    <ul id="{{ $id }}-lista" role="listbox" hidden data-buscador-lista
        class="fixed z-50 max-h-72 overflow-y-auto rounded-md border border-slate-200 bg-white py-1 text-sm shadow-lg"></ul>
    <p data-buscador-detalle class="mt-1 min-h-4 text-xs text-tinta-suave">{{ $elegido['detalle'] ?? '' }}</p>
    @if ($error)<p id="{{ $id }}-error" class="campo-error">{{ $error }}</p>@endif
</div>
