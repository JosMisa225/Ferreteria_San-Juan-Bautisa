{{--
    Campos de la ruta (crear y editar). Vehículo, conductor y repartidores se listan según la fecha: solo
    aparece lo libre ese día (lo que va en otra ruta abierta no se muestra), más lo ya elegido en esta ruta.
    Al cambiar la fecha, resources/js/ruta-form.js pide de nuevo la disponibilidad y CONSERVA lo elegido (si
    quedó ocupado se marca; el servidor lo rechaza al guardar). Los pedidos se agregan aquí, en la ruta: solo de una ciudad (RutaQuery::pedidosDisponibles).
--}}
@php
    $maximo = \App\Http\Requests\Ruta\StoreRutaRequest::MAX_REPARTIDORES;
    $consulta = app(\App\Queries\RutaQuery::class);
    $fecha = old('fecha', $ruta->fecha?->toDateString());
    $fechaValida = is_string($fecha) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) ? $fecha : null;
    $libres = $consulta->disponibilidad($fechaValida, $ruta->id);
    $conductorActual = $ruta->conductor()?->empleado_id;
    $vehiculoElegido = (string) old('vehiculo_id', $ruta->vehiculo_id);
    $conductorElegido = (string) old('conductor_id', $conductorActual);
    $repartidoresElegidos = old('repartidores', $ruta->personal->pluck('empleado_id')->reject(fn ($id) => $id === $conductorActual)->all());
    $pedidosElegidos = old('pedidos', $ruta->exists ? \App\Models\EntregaRuta::where('ruta_id', $ruta->id)->pendientes()->pluck('pedido_id')->all() : []);
    // Solo lo libre; lo ya elegido se conserva aunque esté ocupado (se marca y el servidor explica el choque al guardar).
    $etiqueta = fn ($item) => $item['texto'].($item['ocupado'] ? " — ocupado en {$item['ocupado']}" : '');
    $soloLibres = fn ($items, array $elegidos) => collect($items)
        ->filter(fn ($item) => ! $item['ocupado'] || in_array((string) $item['id'], $elegidos, true))->values();
    $vehiculos = $soloLibres($libres['vehiculos'], [$vehiculoElegido]);
    $conductores = $soloLibres($libres['conductores'], [$conductorElegido]);
    $repartidores = $soloLibres($libres['repartidores'], array_map('strval', (array) $repartidoresElegidos));
    $vacio = fn ($items) => $items->isEmpty() ? '— Ninguno libre ese día —' : '— Seleccione —';
@endphp

<x-seccion titulo="Programación" icono="mapa">
<div class="grid gap-4 sm:grid-cols-3" data-ruta-campos data-url="{{ route('rutas.disponibilidad') }}" data-ruta="{{ $ruta->id }}">
    <div>
        <label for="fecha" class="etiqueta">Fecha <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="fecha" name="fecha" type="date" required min="{{ today()->toDateString() }}"
               value="{{ $fecha }}" class="campo"
               @error('fecha') aria-invalid="true" aria-describedby="fecha-error" @enderror>
        @error('fecha')<p id="fecha-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label for="vehiculo_id" class="etiqueta">Vehículo <span class="text-red-600" aria-hidden="true">*</span></label>
        <select id="vehiculo_id" name="vehiculo_id" required class="campo" data-lista="vehiculos"
                @error('vehiculo_id') aria-invalid="true" aria-describedby="vehiculo_id-error" @enderror>
            <option value="">{{ $vacio($vehiculos) }}</option>
            @foreach ($vehiculos as $vehiculo)
                <option value="{{ $vehiculo['id'] }}" @selected($vehiculoElegido === (string) $vehiculo['id'])>{{ $etiqueta(['texto' => "{$vehiculo['texto']} ({$vehiculo['detalle']})"] + $vehiculo) }}</option>
            @endforeach
        </select>
        @error('vehiculo_id')<p id="vehiculo_id-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
</div>
<p class="mt-2 text-sm text-amber-800 empty:hidden" data-ruta-estado aria-live="polite"></p>
</x-seccion>

<x-seccion titulo="Personal" icono="personas">
<div class="grid gap-5 lg:grid-cols-2">
    <div>
        <label for="conductor_id" class="etiqueta">Conductor <span class="text-red-600" aria-hidden="true">*</span></label>
        <select id="conductor_id" name="conductor_id" class="campo" data-lista="conductores" data-vacio="— Seleccione —" required
                @error('conductor_id') aria-invalid="true" aria-describedby="conductor_id-error" @enderror>
            <option value="">{{ $vacio($conductores) }}</option>
            @foreach ($conductores as $empleado)
                <option value="{{ $empleado['id'] }}" @selected($conductorElegido === (string) $empleado['id'])>{{ $etiqueta($empleado) }}</option>
            @endforeach
        </select>
        @error('conductor_id')<p id="conductor_id-error" class="campo-error">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="repartidores" class="etiqueta">Repartidores <span class="text-red-600" aria-hidden="true">*</span> <span class="font-normal text-tinta-suave">(hasta {{ $maximo }})</span></label>
        <x-seleccion-lista name="repartidores" id="repartidores" data-lista="repartidores" :opciones="$repartidores" :elegidos="$repartidoresElegidos"
                           :maximo="$maximo" placeholder="Agregar repartidor…" vacio="Ningún repartidor elegido."
                           :error="$errors->first('repartidores') ?: $errors->first('repartidores.*')" />
    </div>
</div>
</x-seccion>

<x-seccion titulo="Pedidos" icono="pedido">
    <label for="pedidos" class="etiqueta">Pedidos que lleva <span class="font-normal text-tinta-suave">(de una sola ciudad)</span></label>
    <x-seleccion-lista name="pedidos" id="pedidos" grupo="ciudad" :opciones="$consulta->pedidosDisponibles($ruta->id)" :elegidos="$pedidosElegidos"
                       placeholder="Agregar pedido…" vacio="Sin pedidos todavía."
                       :error="$errors->first('pedidos') ?: $errors->first('pedidos.*')" />
</x-seccion>

<x-seccion titulo="Observación" icono="documento">
    <label for="observacion" class="sr-only">Observación</label>
    <textarea id="observacion" name="observacion" rows="2" maxlength="2000" class="campo" placeholder="Opcional"
              @error('observacion') aria-invalid="true" aria-describedby="observacion-error" @enderror>{{ old('observacion', $ruta->observacion) }}</textarea>
    @error('observacion')<p id="observacion-error" class="campo-error">{{ $message }}</p>@enderror
</x-seccion>
