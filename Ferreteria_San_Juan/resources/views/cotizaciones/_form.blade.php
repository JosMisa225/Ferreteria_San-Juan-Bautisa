{{-- Formulario compartido de crear/editar. Variables: $cotizacion y $estados (solo editar). Cliente y productos se eligen con buscadores. --}}
@php
    $lineas = old('detalles', $cotizacion->relationLoaded('detalles')
        ? $cotizacion->detalles->map->only(['producto_id', 'cantidad', 'precio_unitario'])->all()
        : []);
    // Una fila vacía al final para seguir agregando (las vacías se ignoran).
    $filas = [...array_values($lineas), []];
    $elegidos = app(\App\Queries\BuscadorQuery::class)->productosDeLineas($filas);
@endphp

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="sm:col-span-2">
        <label for="cliente_id" class="etiqueta">Cliente <span class="text-red-600" aria-hidden="true">*</span></label>
        <x-buscador name="cliente_id" id="cliente_id" :url="route('buscar.clientes')" :elegido="app(\App\Queries\BuscadorQuery::class)->clientePorId(old('cliente_id', $cotizacion->cliente_id))" :error="$errors->first('cliente_id')" requerido
                    placeholder="Busque por nombre, DNI o RTN" />
        @can('usar', 'clientes.store')
            <button type="button" data-nuevo-cliente="cliente_id" class="enlace mt-1 inline-flex min-h-11 items-center gap-1 text-sm"><x-icono nombre="mas" class="size-4!" /> Nuevo cliente</button>
        @endcan
    </div>
    @foreach (['fecha' => 'Fecha', 'fecha_vencimiento' => 'Vence'] as $nombre => $etiqueta)
        <div>
            <label for="{{ $nombre }}" class="etiqueta">{{ $etiqueta }} <span class="text-red-600" aria-hidden="true">*</span></label>
            <input id="{{ $nombre }}" name="{{ $nombre }}" type="date" required
                   value="{{ old($nombre, $cotizacion->$nombre?->toDateString() ?? $cotizacion->$nombre) }}"
                   class="campo"
                   @error($nombre) aria-invalid="true" aria-describedby="{{ $nombre }}-error" @enderror>
            @error($nombre)<p id="{{ $nombre }}-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
    @endforeach

    @isset($estados)
        <div>
            <label for="estado_cotizacion_id" class="etiqueta">Estado <span class="text-red-600" aria-hidden="true">*</span></label>
            <select id="estado_cotizacion_id" name="estado_cotizacion_id" required class="campo" @error('estado_cotizacion_id') aria-invalid="true" @enderror>
                @foreach ($estados as $estado)
                    <option value="{{ $estado->id }}" @selected(old('estado_cotizacion_id', $cotizacion->estado_cotizacion_id) == $estado->id)>{{ $estado->nombre }}</option>
                @endforeach
            </select>
            @error('estado_cotizacion_id')<p class="campo-error">{{ $message }}</p>@enderror
            <p class="mt-1 text-sm text-tinta-suave">Al dejar de estar Pendiente ya no se podrá editar.</p>
        </div>
    @endisset

    <div class="sm:col-span-2 lg:col-span-4">
        <label for="observacion" class="etiqueta">Observación</label>
        <textarea id="observacion" name="observacion" rows="2" maxlength="2000" class="campo" @error('observacion') aria-invalid="true" @enderror>{{ old('observacion', $cotizacion->observacion) }}</textarea>
        @error('observacion')<p class="campo-error">{{ $message }}</p>@enderror
    </div>
</div>

<fieldset data-lineas>
    <legend class="mb-2 text-lg font-medium">Productos</legend>
    @error('detalles')<p class="mb-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror

    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="text-left text-tinta-suave">
                <tr>
                    <th scope="col" class="pb-1">Producto</th>
                    <th scope="col" class="w-32 pb-1 pr-2 text-right">Cantidad</th>
                    <th scope="col" class="w-36 pb-1 pr-2 text-right">Precio (L)</th>
                    <th scope="col" class="w-32 pb-1 pr-2 text-right">Subtotal</th>
                    <th scope="col" class="w-16 pb-1"><span class="sr-only">Quitar</span></th>
                </tr>
            </thead>
            <tbody data-cuerpo-lineas>
                @foreach ($filas as $i => $linea)
                    @include('cotizaciones._linea', ['i' => $i, 'linea' => $linea])
                @endforeach
            </tbody>
            <tfoot class="font-mono">
                <tr>
                    <td colspan="3" class="pt-3 text-right font-sans">Subtotal</td>
                    <td class="pt-3 text-right" data-total-subtotal>—</td><td></td>
                </tr>
                <tr>
                    <td colspan="3" class="text-right font-sans">ISV ({{ (float) config('ferreteria.isv') * 100 }} %)</td>
                    <td class="text-right" data-total-impuesto>—</td><td></td>
                </tr>
                <tr>
                    <td colspan="3" class="pt-1 text-right font-sans font-medium">Total</td>
                    <td class="pt-3 text-right font-mono text-lg font-semibold" data-total aria-live="polite">—</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <template data-plantilla-linea>
        @include('cotizaciones._linea', ['i' => '__INDICE__', 'linea' => []])
    </template>

    <button type="button" data-agregar-linea class="btn btn-secundario mt-2 hidden">+ Agregar producto</button>
    <p class="mt-1 text-sm text-tinta-suave">Las filas sin producto ni cantidad se ignoran. Al elegir un producto se propone su precio de venta.</p>
</fieldset>

@include('clientes._dialogo')
