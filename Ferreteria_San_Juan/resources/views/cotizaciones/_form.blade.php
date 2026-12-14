{{--
    Espacio de trabajo de crear/editar cotización: datos comerciales arriba en
    una franja compacta y, debajo, el catálogo y las líneas con el resumen fijo.
    Sin campos de pago: una cotización no se cobra (se cobra al convertirla).
    Variables: $cotizacion, $estados (solo editar), $boton (texto) y $cancelar (URL).
--}}
@php
    $lineas = old('detalles', $cotizacion->relationLoaded('detalles')
        ? $cotizacion->detalles->map->only(['producto_id', 'cantidad', 'precio_unitario'])->all()
        : []);
    // Una fila vacía al final para seguir agregando (las vacías se ignoran).
    $filas = [...array_values($lineas), []];
    $elegidos = app(\App\Queries\BuscadorQuery::class)->productosDeLineas($filas);
    $isv = config('ferreteria.isv');
@endphp

<section class="mb-5 rounded-xl border border-linea bg-superficie p-4 shadow-superficie" aria-labelledby="datos-cotizacion">
    <h2 id="datos-cotizacion" class="sr-only">Datos de la cotización</h2>
    <div class="grid gap-x-4 gap-y-3 md:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_repeat(2,minmax(0,11rem))_minmax(0,1fr)] @isset($estados) 2xl:grid-cols-[minmax(0,2fr)_repeat(3,minmax(0,11rem))_minmax(0,1fr)] @endisset">
        <div class="md:col-span-2 xl:col-span-1">
            <label for="cliente_id" class="etiqueta">Cliente <span class="text-red-600" aria-hidden="true">*</span></label>
            <x-buscador name="cliente_id" id="cliente_id" :url="route('buscar.clientes')" :elegido="app(\App\Queries\BuscadorQuery::class)->clientePorId(old('cliente_id', $cotizacion->cliente_id))" :error="$errors->first('cliente_id')" requerido
                        placeholder="Busque por nombre, DNI o RTN" />
            @can('usar', 'clientes.store')
                <button type="button" data-nuevo-cliente="cliente_id" class="enlace inline-flex min-h-8 items-center gap-1 text-sm"><x-icono nombre="mas" class="size-4!" /> Nuevo cliente</button>
            @endcan
        </div>
        @foreach (['fecha' => 'Fecha de emisión', 'fecha_vencimiento' => 'Vence'] as $nombre => $etiqueta)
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
                <select id="estado_cotizacion_id" name="estado_cotizacion_id" required class="campo" aria-describedby="estado-ayuda" @error('estado_cotizacion_id') aria-invalid="true" @enderror>
                    @foreach ($estados as $estado)
                        <option value="{{ $estado->id }}" @selected(old('estado_cotizacion_id', $cotizacion->estado_cotizacion_id) == $estado->id)>{{ $estado->nombre }}</option>
                    @endforeach
                </select>
                @error('estado_cotizacion_id')<p class="campo-error">{{ $message }}</p>@enderror
                <p id="estado-ayuda" class="mt-1 text-xs text-tinta-suave">Fuera de Pendiente ya no se edita.</p>
            </div>
        @endisset
        <div class="md:col-span-2 xl:col-span-1">
            <label for="observacion" class="etiqueta">Observación</label>
            <textarea id="observacion" name="observacion" rows="1" maxlength="2000" class="campo min-h-11" @error('observacion') aria-invalid="true" @enderror>{{ old('observacion', $cotizacion->observacion) }}</textarea>
            @error('observacion')<p class="campo-error">{{ $message }}</p>@enderror
        </div>
    </div>
</section>

<x-espacio-comercial titulo="Productos cotizados">
    <x-slot:catalogo>@include('ventas._catalogo', ['destino' => 'cotizacion'])</x-slot:catalogo>

    @include('ventas._lineas', ['fila' => 'cotizaciones._linea'])
    <button type="button" data-agregar-linea class="btn btn-secundario mt-3 hidden"><x-icono nombre="mas" class="size-4" /> Agregar línea</button>
    <p class="mt-2 text-xs text-tinta-suave">Al elegir un producto se propone su precio de venta; puede ajustarlo. Las filas vacías se ignoran.</p>

    <x-slot:pie>
        <x-resumen-documento :isv="$isv" etiqueta-total="Total cotizado" />
        <div class="mt-4 flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primario flex-1">{{ $boton }}</button>
            <a href="{{ $cancelar }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </x-slot:pie>
</x-espacio-comercial>

@include('clientes._dialogo')
