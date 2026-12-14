{{--
    Líneas del documento (venta, cotización, pedido) sin resumen: el resumen va
    aparte en x-resumen-documento. Variables: $filas, $elegidos y $fila (vista de
    cada fila: ventas._linea con precio del servidor o cotizaciones._linea con
    precio editable).
--}}
@php($fila ??= 'ventas._linea')
<fieldset data-lineas>
    <legend class="sr-only">Productos</legend>
    @error('detalles')<p class="mb-2 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
    <div class="-mx-4 overflow-x-auto px-4">
        <table class="min-w-full text-sm">
            <thead class="text-left text-xs font-semibold tracking-wide text-tinta-suave uppercase">
                <tr>
                    <th scope="col" class="pb-2">Producto</th>
                    <th scope="col" class="w-24 pr-2 pb-2 text-right">Cantidad</th>
                    <th scope="col" class="w-24 pr-2 pb-2 text-right">Precio (L)</th>
                    <th scope="col" class="w-24 pr-2 pb-2 text-right">Subtotal</th>
                    <th scope="col" class="w-10 pb-2"><span class="sr-only">Quitar</span></th>
                </tr>
            </thead>
            <tbody data-cuerpo-lineas>
                @foreach ($filas as $i => $linea)
                    @include($fila, ['i' => $i, 'linea' => $linea])
                @endforeach
            </tbody>
        </table>
    </div>
    <template data-plantilla-linea>
        @include($fila, ['i' => '__INDICE__', 'linea' => []])
    </template>
</fieldset>
