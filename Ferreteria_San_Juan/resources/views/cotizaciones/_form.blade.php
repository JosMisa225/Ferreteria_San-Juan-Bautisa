{{-- Formulario compartido de crear/editar. Variables: $cotizacion, $clientes, $productos, $estados (solo editar). --}}
@php
    $campo = 'w-full rounded border px-3 py-2 focus:border-blue-500 focus:outline-none';
    $borde = fn ($nombre) => $errors->has($nombre) ? 'border-red-500' : 'border-gray-300';
    $lineas = old('detalles', $cotizacion->relationLoaded('detalles')
        ? $cotizacion->detalles->map->only(['producto_id', 'cantidad', 'precio_unitario'])->all()
        : []);
    // Filas de reserva vacías para trabajar sin JavaScript (las vacías se ignoran).
    $filas = array_merge(array_values($lineas), array_fill(0, 3, []));
@endphp

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="sm:col-span-2">
        <label for="cliente_id" class="mb-1 block text-sm font-medium">Cliente <span class="text-red-600" aria-hidden="true">*</span></label>
        <select id="cliente_id" name="cliente_id" required class="{{ $campo }} {{ $borde('cliente_id') }}"
                @error('cliente_id') aria-invalid="true" aria-describedby="cliente_id-error" @enderror>
            <option value="">Seleccione…</option>
            @foreach ($clientes as $cliente)
                <option value="{{ $cliente->id }}" @selected(old('cliente_id', $cotizacion->cliente_id) == $cliente->id)>
                    {{ $cliente->nombreMostrar() }} · {{ $cliente->documento() }}
                </option>
            @endforeach
        </select>
        @error('cliente_id')<p id="cliente_id-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    @foreach (['fecha' => 'Fecha', 'fecha_vencimiento' => 'Vence'] as $nombre => $etiqueta)
        <div>
            <label for="{{ $nombre }}" class="mb-1 block text-sm font-medium">{{ $etiqueta }} <span class="text-red-600" aria-hidden="true">*</span></label>
            <input id="{{ $nombre }}" name="{{ $nombre }}" type="date" required
                   value="{{ old($nombre, $cotizacion->$nombre?->toDateString() ?? $cotizacion->$nombre) }}"
                   class="{{ $campo }} {{ $borde($nombre) }}"
                   @error($nombre) aria-invalid="true" aria-describedby="{{ $nombre }}-error" @enderror>
            @error($nombre)<p id="{{ $nombre }}-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    @endforeach

    @isset($estados)
        <div>
            <label for="estado_cotizacion_id" class="mb-1 block text-sm font-medium">Estado <span class="text-red-600" aria-hidden="true">*</span></label>
            <select id="estado_cotizacion_id" name="estado_cotizacion_id" required class="{{ $campo }} {{ $borde('estado_cotizacion_id') }}">
                @foreach ($estados as $estado)
                    <option value="{{ $estado->id }}" @selected(old('estado_cotizacion_id', $cotizacion->estado_cotizacion_id) == $estado->id)>{{ $estado->nombre }}</option>
                @endforeach
            </select>
            @error('estado_cotizacion_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            <p class="mt-1 text-xs text-gray-500">Al dejar de estar Pendiente ya no se podrá editar.</p>
        </div>
    @endisset

    <div class="sm:col-span-2 lg:col-span-4">
        <label for="observacion" class="mb-1 block text-sm font-medium">Observación</label>
        <textarea id="observacion" name="observacion" rows="2" maxlength="2000" class="{{ $campo }} {{ $borde('observacion') }}">{{ old('observacion', $cotizacion->observacion) }}</textarea>
        @error('observacion')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
</div>

<fieldset data-lineas>
    <legend class="mb-2 text-lg font-medium">Productos</legend>
    @error('detalles')<p class="mb-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror

    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="text-left text-gray-600">
                <tr>
                    <th scope="col" class="pb-1">Producto</th>
                    <th scope="col" class="w-32 pb-1 text-right">Cantidad</th>
                    <th scope="col" class="w-36 pb-1 text-right">Precio (L)</th>
                    <th scope="col" class="w-32 pb-1 text-right">Subtotal</th>
                    <th scope="col" class="w-16 pb-1"><span class="sr-only">Quitar</span></th>
                </tr>
            </thead>
            <tbody data-cuerpo-lineas>
                @foreach ($filas as $i => $linea)
                    @include('cotizaciones._linea', ['i' => $i, 'linea' => $linea])
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="pt-3 text-right font-medium">Total</td>
                    <td class="pt-3 text-right font-mono text-lg font-semibold" data-total aria-live="polite">—</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <template data-plantilla-linea>
        @include('cotizaciones._linea', ['i' => '__INDICE__', 'linea' => []])
    </template>

    <button type="button" data-agregar-linea class="mt-2 hidden rounded border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-50">+ Agregar producto</button>
    <p class="mt-1 text-xs text-gray-500">Las filas sin producto ni cantidad se ignoran. Al elegir un producto se propone su precio de venta.</p>
</fieldset>
