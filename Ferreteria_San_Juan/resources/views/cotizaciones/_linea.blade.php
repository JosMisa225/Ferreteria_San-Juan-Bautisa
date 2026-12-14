{{-- Una fila de producto. $elegidos: productos ya elegidos por id (BuscadorQuery::productosDeLineas). $i es el índice (o __INDICE__ en la plantilla para JS). --}}
@php
    $err = fn ($campo) => is_int($i) ? $errors->first("detalles.$i.$campo") : null;
@endphp
<tr data-linea>
    <td class="min-w-44 py-1 pr-2 align-top">
        <label for="detalles-{{ $i }}-producto" class="sr-only">Producto de la línea</label>
        <x-buscador name="detalles[{{ $i }}][producto_id]" id="detalles-{{ $i }}-producto" :url="route('buscar.productos')"
                    :elegido="$elegidos->get($linea['producto_id'] ?? '')" :error="$err('producto_id')" compacto
                    placeholder="Buscar por código o nombre…" data-producto />
    </td>
    <td class="py-1 pr-2 align-top">
        <label for="detalles-{{ $i }}-cantidad" class="sr-only">Cantidad</label>
        <input id="detalles-{{ $i }}-cantidad" name="detalles[{{ $i }}][cantidad]" type="text" inputmode="decimal" data-numero data-positivo
               value="{{ $linea['cantidad'] ?? '' }}" data-cantidad
               class="campo campo-compacto text-right" @if ($err('cantidad')) aria-invalid="true" @endif>
        @if ($err('cantidad'))<p class="campo-error">{{ $err('cantidad') }}</p>@endif
    </td>
    <td class="py-1 pr-2 align-top">
        <label for="detalles-{{ $i }}-precio" class="sr-only">Precio unitario</label>
        <input id="detalles-{{ $i }}-precio" name="detalles[{{ $i }}][precio_unitario]" type="text" inputmode="decimal" data-numero data-positivo
               value="{{ $linea['precio_unitario'] ?? '' }}" data-precio-manual
               class="campo campo-compacto text-right" @if ($err('precio_unitario')) aria-invalid="true" @endif>
        @if ($err('precio_unitario'))<p class="campo-error">{{ $err('precio_unitario') }}</p>@endif
    </td>
    <td class="py-1 pr-2 pt-3 align-top text-right font-mono" data-subtotal>—</td>
    <td class="py-1 pt-2 align-top">
        <button type="button" data-quitar-linea class="btn-icono hidden hover:bg-red-50 hover:text-red-700" title="Quitar"><x-icono nombre="papelera" /><span class="sr-only">Quitar</span></button>
    </td>
</tr>
