{{--
    Selección de varios registros con un buscador (resources/js/seleccion-multiple.js):
    cada elegido queda como una etiqueta con su botón para quitarlo y envía {name}[].
    Props: name (ej. marcas), id, url (/buscar/...), elegidos (lista de {id, texto}),
    placeholder, vacio (texto cuando no hay ninguno), error.
--}}
@props(['name', 'id', 'url', 'elegidos' => [], 'placeholder' => 'Escriba para buscar…', 'vacio' => 'Ninguno elegido.', 'error' => null])

<div data-seleccion-multiple data-name="{{ $name }}[]" {{ $attributes }}>
    {{-- Vacío a propósito: si se quitan todos, el servidor recibe «ninguno» (no «sin cambios»). --}}
    <input type="hidden" name="{{ $name }}" value="">
    <x-buscador name="" :id="$id" :url="$url" :placeholder="$placeholder" :error="$error" />

    <ul class="-mt-3 flex flex-wrap gap-2" data-seleccion-lista aria-label="Elegidos" aria-live="polite">
        @foreach ($elegidos as $item)
            <li class="inline-flex min-h-9 items-center gap-1 rounded-full border border-linea bg-superficie-2 py-1 pl-3 pr-1 text-sm" data-seleccion-item>
                <input type="hidden" name="{{ $name }}[]" value="{{ $item['id'] }}">
                <span>{{ $item['texto'] }}</span>
                <button type="button" data-seleccion-quitar class="grid size-7 cursor-pointer place-items-center rounded-full text-tinta-suave transition-colors hover:bg-red-50 hover:text-red-700 focus-visible:outline-2 focus-visible:outline-marca"
                        aria-label="Quitar {{ $item['texto'] }}"><x-icono nombre="cerrar" class="size-3.5" /></button>
            </li>
        @endforeach
    </ul>
    <p data-seleccion-vacio class="-mt-3 text-sm text-tinta-suave" @if (count($elegidos)) hidden @endif>{{ $vacio }}</p>
</div>
