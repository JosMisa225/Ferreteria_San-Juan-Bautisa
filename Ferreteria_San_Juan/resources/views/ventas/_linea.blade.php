{{-- Una fila de producto. $i es el índice (o __INDICE__ en la plantilla para JS). El precio lo pone el servidor. --}}
@php
    $err = fn ($campo) => is_int($i) ? $errors->first("detalles.$i.$campo") : null;
    $campo = 'w-full rounded border px-2 py-1.5';
@endphp
<tr data-linea>
    <td class="py-1 pr-2">
        <label for="detalles-{{ $i }}-producto" class="sr-only">Producto de la línea</label>
        <select id="detalles-{{ $i }}-producto" name="detalles[{{ $i }}][producto_id]" data-producto
                class="{{ $campo }} {{ $err('producto_id') ? 'border-red-500' : 'border-gray-300' }}">
            <option value="">— Producto —</option>
            @foreach ($productos as $producto)
                <option value="{{ $producto->id }}" data-precio="{{ $producto->precio_venta }}" data-existencia="{{ (float) $producto->existencia }}"
                        @selected(($linea['producto_id'] ?? null) == $producto->id)>
                    {{ $producto->codigo }} · {{ $producto->nombre }} — L {{ number_format((float) $producto->precio_venta, 2) }} · hay {{ (float) $producto->existencia }} {{ $producto->unidadMedida?->abreviatura }}
                </option>
            @endforeach
        </select>
        @if ($err('producto_id'))<p class="mt-1 text-xs text-red-600">{{ $err('producto_id') }}</p>@endif
    </td>
    <td class="py-1 pr-2">
        <label for="detalles-{{ $i }}-cantidad" class="sr-only">Cantidad</label>
        <input id="detalles-{{ $i }}-cantidad" name="detalles[{{ $i }}][cantidad]" type="number" step="0.01" min="0.01"
               value="{{ $linea['cantidad'] ?? '' }}" data-cantidad
               class="{{ $campo }} text-right {{ $err('cantidad') ? 'border-red-500' : 'border-gray-300' }}">
        @if ($err('cantidad'))<p class="mt-1 text-xs text-red-600">{{ $err('cantidad') }}</p>@endif
        <p data-aviso-existencia class="mt-1 hidden text-xs text-amber-700" aria-live="polite"></p>
    </td>
    <td class="py-1 pr-2 text-right font-mono" data-precio-texto>—</td>
    <td class="py-1 pr-2 text-right font-mono" data-subtotal>—</td>
    <td class="py-1">
        <button type="button" data-quitar-linea class="hidden text-sm text-red-700 hover:underline">Quitar</button>
    </td>
</tr>
