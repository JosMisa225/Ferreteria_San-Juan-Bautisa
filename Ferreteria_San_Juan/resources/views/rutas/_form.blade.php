{{--
    Campos de la ruta (crear y editar). Vehículo, conductor y repartidores se
    muestran según la fecha: lo que ya va en otra ruta programada o en curso ese
    día aparece como ocupado y no se puede elegir. Al cambiar la fecha,
    resources/js/ruta-form.js pide de nuevo la disponibilidad al servidor.
--}}
@php
    $maximo = \App\Http\Requests\Ruta\StoreRutaRequest::MAX_REPARTIDORES;
    $fecha = old('fecha', $ruta->fecha?->toDateString());
    $fechaValida = is_string($fecha) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) ? $fecha : null;
    $libres = app(\App\Queries\RutaQuery::class)->disponibilidad($fechaValida, $ruta->id);
    $conductorActual = $ruta->conductor()?->empleado_id;
    $vehiculoElegido = (string) old('vehiculo_id', $ruta->vehiculo_id);
    $conductorElegido = (string) old('conductor_id', $conductorActual);
    $repartidoresElegidos = array_map('strval', (array) old('repartidores', $ruta->personal->pluck('empleado_id')->reject(fn ($id) => $id === $conductorActual)->all()));
    // Lo ya elegido queda habilitado aunque esté ocupado: el servidor explica el choque al guardar.
    $etiqueta = fn ($item) => $item['texto'].($item['ocupado'] ? " — ocupado en {$item['ocupado']}" : '');
@endphp

<x-seccion titulo="Programación" icono="mapa" descripcion="Fecha del viaje y vehículo disponible ese día.">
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
            <option value="">— Seleccione —</option>
            @foreach ($libres['vehiculos'] as $vehiculo)
                <option value="{{ $vehiculo['id'] }}" @selected($vehiculoElegido === (string) $vehiculo['id'])
                        @disabled($vehiculo['ocupado'] && $vehiculoElegido !== (string) $vehiculo['id'])>{{ $etiqueta(['texto' => "{$vehiculo['texto']} ({$vehiculo['detalle']})"] + $vehiculo) }}</option>
            @endforeach
        </select>
        @error('vehiculo_id')<p id="vehiculo_id-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
</div>
<p class="mt-2 text-sm text-tinta-suave" data-ruta-estado aria-live="polite">
    Se muestra lo libre para el {{ $fechaValida ? \Illuminate\Support\Carbon::parse($fechaValida)->format('d/m/Y') : 'día elegido' }}.
</p>
</x-seccion>

<x-seccion titulo="Personal" icono="personas" descripcion="Quién maneja y quién entrega.">
<div class="grid gap-5 lg:grid-cols-2">
    <fieldset>
        <legend class="etiqueta">Conductor <span class="text-red-600" aria-hidden="true">*</span></legend>
        <label for="conductor_id" class="sr-only">Conductor</label>
        <select id="conductor_id" name="conductor_id" class="campo" data-lista="conductores" data-vacio="— Seleccione —" required
                @error('conductor_id') aria-invalid="true" aria-describedby="conductor_id-error" @enderror>
            <option value="">— Seleccione —</option>
            @foreach ($libres['conductores'] as $empleado)
                <option value="{{ $empleado['id'] }}" @selected($conductorElegido === (string) $empleado['id'])
                        @disabled($empleado['ocupado'] && $conductorElegido !== (string) $empleado['id'])>{{ $etiqueta($empleado) }}</option>
            @endforeach
        </select>
        @error('conductor_id')<p id="conductor_id-error" class="campo-error">{{ $message }}</p>@enderror
        <p class="mt-2 text-sm text-tinta-suave">Empleados con cargo {{ implode(' o ', config('ferreteria.rutas.cargos_conductor')) }}. Obligatorio: sin conductor no hay viaje.</p>
    </fieldset>

    <fieldset aria-describedby="repartidores-ayuda" class="lg:border-l lg:border-linea lg:pl-5">
        <legend class="etiqueta">Repartidores y ayudantes <span class="text-red-600" aria-hidden="true">*</span></legend>
        <p id="repartidores-ayuda" class="mb-2 text-sm text-tinta-suave">
            Al menos uno y hasta {{ $maximo }}. Empleados con cargo {{ implode(' o ', config('ferreteria.rutas.cargos_repartidor')) }}; el ayudante va a cargar y descargar, sin acceso al sistema.
        </p>
        @error('repartidores')<p class="mb-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
        @foreach ($errors->get('repartidores.*') as $mensajes)
            <p class="mb-2 text-sm text-red-600" role="alert">{{ $mensajes[0] }}</p>
        @endforeach
        <div class="space-y-1" data-lista="repartidores" data-maximo="{{ $maximo }}">
            @forelse ($libres['repartidores'] as $empleado)
                @php($marcado = in_array((string) $empleado['id'], $repartidoresElegidos, true))
                <label class="flex min-h-11 items-center gap-3 rounded px-2 hover:bg-slate-50 @if ($empleado['ocupado'] && ! $marcado) text-tinta-suave @endif">
                    <input type="checkbox" name="repartidores[]" value="{{ $empleado['id'] }}" class="size-5" @checked($marcado)
                           @if ($empleado['ocupado']) data-ocupado="{{ $empleado['ocupado'] }}" @endif
                           @disabled($empleado['ocupado'] && ! $marcado)>
                    <span>{{ $etiqueta($empleado) }} <span class="text-xs text-tinta-suave">· {{ $empleado['detalle'] }}</span></span>
                </label>
            @empty
                <p class="text-sm text-tinta-suave">No hay empleados con esos cargos.</p>
            @endforelse
        </div>
    </fieldset>
</div>

<div class="mt-5 border-t border-linea pt-4">
    <label for="observacion" class="etiqueta">Observación</label>
    <textarea id="observacion" name="observacion" rows="2" maxlength="2000" class="campo"
              @error('observacion') aria-invalid="true" aria-describedby="observacion-error" @enderror>{{ old('observacion', $ruta->observacion) }}</textarea>
    @error('observacion')<p id="observacion-error" class="campo-error">{{ $message }}</p>@enderror
</div>
</x-seccion>
