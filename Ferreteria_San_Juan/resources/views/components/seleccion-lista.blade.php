{{--
    Varios elegidos de una lista desplegable (resources/js/seleccion-lista.js): se elige en la lista, igual que
    el conductor, y cada uno queda como etiqueta con su botón para quitarlo; envía {name}[]. Sirve cuando las
    opciones ya se conocen (repartidores libres ese día, pedidos que puede llevar una ruta).
    Props:
      name, id, opciones: lista de {id, texto, detalle?, ocupado?, grupo?, ciudad?}, elegidos: ids elegidos,
      placeholder, vacio (texto sin elegidos), maximo (0 = sin límite), error,
      grupo: si se da (ej. «ciudad»), al elegir uno solo quedan disponibles los del mismo grupo.
--}}
@props(['name', 'id', 'opciones' => [], 'elegidos' => [], 'placeholder' => 'Agregar…', 'vacio' => 'Ninguno elegido.', 'maximo' => 0, 'error' => null, 'grupo' => null])
@php
    $opciones = collect($opciones);
    $elegidos = array_map('strval', (array) $elegidos);
    $chips = $opciones->filter(fn ($o) => in_array((string) $o['id'], $elegidos, true))->values();
@endphp

<div data-lista-chips data-name="{{ $name }}[]" data-maximo="{{ $maximo }}" @if ($grupo) data-grupo="{{ $grupo }}" @endif {{ $attributes }}>
    {{-- Vacío a propósito: si se quitan todos, el servidor recibe «ninguno» (no «sin cambios»). --}}
    <input type="hidden" name="{{ $name }}" value="">
    <select id="{{ $id }}" class="campo" data-seleccion-opciones aria-describedby="{{ $id }}-elegidos @if ($error) {{ $id }}-error @endif"
            @if ($error) aria-invalid="true" @endif>
        <option value="">{{ $placeholder }}</option>
        @foreach ($opciones as $o)
            <option value="{{ $o['id'] }}" data-texto="{{ $o['texto'] }}" data-grupo="{{ $o['grupo'] ?? '' }}" data-ciudad="{{ $o['ciudad'] ?? '' }}"
                    @if (! empty($o['ocupado'])) data-ocupado="{{ $o['ocupado'] }}" @endif
                    @disabled(! empty($o['ocupado']) || in_array((string) $o['id'], $elegidos, true))>{{ $o['texto'] }}{{ ! empty($o['detalle']) ? ' · '.$o['detalle'] : '' }}{{ ! empty($o['ocupado']) ? ' — ocupado en '.$o['ocupado'] : '' }}</option>
        @endforeach
    </select>
    @if ($error)<p id="{{ $id }}-error" class="campo-error" role="alert">{{ $error }}</p>@endif

    <ul id="{{ $id }}-elegidos" class="mt-2 flex flex-wrap gap-2" data-seleccion-elegidos aria-label="Elegidos" aria-live="polite">
        @foreach ($chips as $o)
            <li class="inline-flex min-h-9 items-center gap-1 rounded-full border border-linea bg-superficie-2 py-1 pr-1 pl-3 text-sm" data-seleccion-item data-id="{{ $o['id'] }}" data-grupo="{{ $o['grupo'] ?? '' }}">
                <input type="hidden" name="{{ $name }}[]" value="{{ $o['id'] }}">
                <span>{{ $o['texto'] }}</span>
                <button type="button" data-seleccion-quitar class="grid size-7 cursor-pointer place-items-center rounded-full text-tinta-suave transition-colors hover:bg-red-50 hover:text-red-700 focus-visible:outline-2 focus-visible:outline-marca"
                        aria-label="Quitar {{ $o['texto'] }}"><x-icono nombre="cerrar" class="size-3.5" /></button>
            </li>
        @endforeach
    </ul>
    <p data-seleccion-vacio class="mt-1 text-sm text-tinta-suave" @if ($chips->isNotEmpty()) hidden @endif>{{ $vacio }}</p>
</div>
