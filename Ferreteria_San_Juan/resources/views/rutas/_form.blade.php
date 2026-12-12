{{-- Campos de la ruta (crear y editar). Siempre 5 filas de personal; las vacías se ignoran (funciona sin JavaScript). --}}
@php
    $maximo = \App\Http\Requests\Ruta\StoreRutaRequest::MAX_PERSONAL;
    $personal = old('personal', $ruta->personal->map->only(['empleado_id', 'rol_ruta_id'])->all());
    $personal = array_pad(array_slice(array_values($personal), 0, $maximo), $maximo, []);
@endphp

<div class="grid gap-4 sm:grid-cols-3">
    <div class="sm:col-span-2">
        <label for="vehiculo_id" class="etiqueta">Vehículo <span class="text-red-600" aria-hidden="true">*</span></label>
        <select id="vehiculo_id" name="vehiculo_id" required class="campo"
                @error('vehiculo_id') aria-invalid="true" aria-describedby="vehiculo_id-error" @enderror>
            <option value="">— Seleccione —</option>
            @foreach ($vehiculos as $vehiculo)
                <option value="{{ $vehiculo->id }}" @selected(old('vehiculo_id', $ruta->vehiculo_id) == $vehiculo->id)>{{ $vehiculo->descripcion() }}</option>
            @endforeach
        </select>
        @error('vehiculo_id')<p id="vehiculo_id-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="fecha" class="etiqueta">Fecha <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="fecha" name="fecha" type="date" required min="{{ today()->toDateString() }}"
               value="{{ old('fecha', $ruta->fecha?->toDateString()) }}" class="campo"
               @error('fecha') aria-invalid="true" aria-describedby="fecha-error" @enderror>
        @error('fecha')<p id="fecha-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
</div>

<fieldset>
    <legend class="mb-1 text-lg font-medium">Personal</legend>
    <p class="mb-3 text-sm text-tinta-suave">Un conductor y hasta {{ $maximo - 1 }} ayudantes. Deje sin empleado las filas que no use.</p>
    @error('personal')<p class="mb-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
    <div class="space-y-5 sm:space-y-3">
        @foreach ($personal as $i => $fila)
            @php
                // Propone conductor en la primera fila y ayudante en las demás.
                $rolElegido = $fila['rol_ruta_id'] ?? $roles->get($i === 0 ? 0 : 1)?->id;
            @endphp
            <div class="grid gap-1 sm:grid-cols-3 sm:gap-3">
                <div class="sm:col-span-2">
                    <label for="personal-{{ $i }}-empleado" class="sr-only">Empleado {{ $i + 1 }}</label>
                    <select id="personal-{{ $i }}-empleado" name="personal[{{ $i }}][empleado_id]" class="campo"
                            @error("personal.$i.empleado_id") aria-invalid="true" aria-describedby="personal-{{ $i }}-empleado-error" @enderror>
                        <option value="">— Sin asignar —</option>
                        @foreach ($empleados as $empleado)
                            <option value="{{ $empleado->id }}" @selected(($fila['empleado_id'] ?? null) == $empleado->id)>
                                {{ $empleado->persona?->nombre }} {{ $empleado->persona?->apellido }} · {{ $empleado->cargo?->nombre }}
                            </option>
                        @endforeach
                    </select>
                    @error("personal.$i.empleado_id")<p id="personal-{{ $i }}-empleado-error" class="campo-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="personal-{{ $i }}-rol" class="sr-only">Rol del empleado {{ $i + 1 }}</label>
                    <select id="personal-{{ $i }}-rol" name="personal[{{ $i }}][rol_ruta_id]" class="campo"
                            @error("personal.$i.rol_ruta_id") aria-invalid="true" aria-describedby="personal-{{ $i }}-rol-error" @enderror>
                        @foreach ($roles as $rol)
                            <option value="{{ $rol->id }}" @selected($rolElegido == $rol->id)>{{ $rol->nombre }}</option>
                        @endforeach
                    </select>
                    @error("personal.$i.rol_ruta_id")<p id="personal-{{ $i }}-rol-error" class="campo-error">{{ $message }}</p>@enderror
                </div>
            </div>
        @endforeach
    </div>
</fieldset>

<div>
    <label for="observacion" class="etiqueta">Observación</label>
    <textarea id="observacion" name="observacion" rows="2" maxlength="2000" class="campo"
              @error('observacion') aria-invalid="true" aria-describedby="observacion-error" @enderror>{{ old('observacion', $ruta->observacion) }}</textarea>
    @error('observacion')<p id="observacion-error" class="campo-error">{{ $message }}</p>@enderror
</div>
