{{-- Una fila de producto. $i es el índice (o __INDICE__ en la plantilla para JS). --}}
@php
    $err = fn ($campo) => is_int($i) ? $errors->first("detalles.$i.$campo") : null;
@endphp
<tr data-linea>
    <td class="py-1 pr-2">
        <label for="detalles-{{ $i }}-producto" class="sr-only">Producto de la línea</label>
        <select id="detalles-{{ $i }}-producto" name="detalles[{{ $i }}][producto_id]" data-producto
                class="campo campo-compacto" @if ($err('producto_id')) aria-invalid="true" @endif>
            <option value="">— Producto —</option>
            @foreach ($productos as $producto)
                <option value="{{ $producto->id }}" @selected(($linea['producto_id'] ?? null) == $producto->id)>
                    {{ $producto->codigo }} · {{ $producto->nombre }} — hay {{ (float) $producto->existencia }} {{ $producto->unidadMedida?->abreviatura }}
                </option>
            @endforeach
        </select>
        @if ($err('producto_id'))<p class="campo-error">{{ $err('producto_id') }}</p>@endif
    </td>
    <td class="py-1 pr-2">
        <label for="detalles-{{ $i }}-cantidad" class="sr-only">Cantidad</label>
        <input id="detalles-{{ $i }}-cantidad" name="detalles[{{ $i }}][cantidad]" type="number" step="0.01" min="0.01"
               value="{{ $linea['cantidad'] ?? '' }}" data-cantidad
               class="campo campo-compacto text-right" @if ($err('cantidad')) aria-invalid="true" @endif>
        @if ($err('cantidad'))<p class="campo-error">{{ $err('cantidad') }}</p>@endif
    </td>
    <td class="py-1 pr-2">
        <label for="detalles-{{ $i }}-costo" class="sr-only">Costo unitario</label>
        <input id="detalles-{{ $i }}-costo" name="detalles[{{ $i }}][costo_unitario]" type="number" step="0.01" min="0"
               value="{{ $linea['costo_unitario'] ?? '' }}" data-precio
               class="campo campo-compacto text-right" @if ($err('costo_unitario')) aria-invalid="true" @endif>
        @if ($err('costo_unitario'))<p class="campo-error">{{ $err('costo_unitario') }}</p>@endif
    </td>
    <td class="py-1 pr-2 text-right font-mono" data-subtotal>—</td>
    <td class="py-1">
        <button type="button" data-quitar-linea class="tabla-accion hidden text-red-700">Quitar</button>
    </td>
</tr>
