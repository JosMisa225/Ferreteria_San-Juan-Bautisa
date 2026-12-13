{{--
    Campos del vehículo (crear y editar). La marca filtra los modelos sugeridos
    y el modelo define el tipo: solo se elige tipo para un modelo nuevo
    (resources/js/vehiculo-form.js). Sin JavaScript, el servidor ignora el tipo
    de un modelo ya registrado.
--}}
@php
    $catalogoModelos = $modelos->map(fn ($m) => [
        'marca' => $m->marca?->nombre, 'modelo' => $m->nombre, 'tipo' => $m->tipo_vehiculo_id,
    ])->values();
    $tipoElegido = old('tipo_vehiculo_id', $vehiculo->modelo?->tipo_vehiculo_id);
    $colorElegido = old('color', $vehiculo->color);
    $anioElegido = old('anio', $vehiculo->anio);
@endphp
<div class="grid gap-4 sm:grid-cols-3" data-form-vehiculo data-modelos='@json($catalogoModelos)'>
    <div>
        <label for="placa" class="etiqueta">Placa <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="placa" name="placa" type="text" maxlength="15" required autocomplete="off"
               value="{{ old('placa', $vehiculo->placa) }}" placeholder="Ej.: HAA1234"
               class="campo font-mono uppercase placeholder:font-sans placeholder:normal-case"
               @error('placa') aria-invalid="true" aria-describedby="placa-error" @enderror>
        @error('placa')<p id="placa-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="marca" class="etiqueta">Marca <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="marca" name="marca" type="text" maxlength="50" required list="marcas-registradas" autocomplete="off"
               value="{{ old('marca', $vehiculo->modelo?->marca?->nombre) }}" placeholder="Ej.: Toyota"
               class="campo"
               @error('marca') aria-invalid="true" aria-describedby="marca-error" @enderror>
        <datalist id="marcas-registradas">
            @foreach ($marcas as $marca)
                <option value="{{ $marca->nombre }}">
            @endforeach
        </datalist>
        @error('marca')<p id="marca-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="modelo" class="etiqueta">Modelo <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="modelo" name="modelo" type="text" maxlength="50" required list="modelos-registrados" autocomplete="off"
               value="{{ old('modelo', $vehiculo->modelo?->nombre) }}" placeholder="Ej.: Hilux"
               class="campo"
               @error('modelo') aria-invalid="true" aria-describedby="modelo-error" @enderror>
        {{-- Sin JavaScript sugiere todos; con JavaScript, solo los de la marca escrita. --}}
        <datalist id="modelos-registrados">
            @foreach ($modelos as $modelo)
                <option value="{{ $modelo->nombre }}">{{ $modelo->marca?->nombre }}</option>
            @endforeach
        </datalist>
        @error('modelo')<p id="modelo-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="tipo_vehiculo_id" class="etiqueta">Tipo <span class="text-red-600" aria-hidden="true">*</span></label>
        <select id="tipo_vehiculo_id" name="tipo_vehiculo_id" class="campo" aria-describedby="tipo-ayuda"
                @error('tipo_vehiculo_id') aria-invalid="true" @enderror>
            <option value="">— Seleccione —</option>
            @foreach ($tipos as $tipo)
                <option value="{{ $tipo->id }}" @selected($tipoElegido == $tipo->id)>{{ $tipo->nombre }}</option>
            @endforeach
        </select>
        <p id="tipo-ayuda" data-tipo-ayuda class="mt-1 text-xs text-tinta-suave">Lo define el modelo; elíjalo solo si el modelo es nuevo.</p>
        @error('tipo_vehiculo_id')<p id="tipo_vehiculo_id-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="anio" class="etiqueta">Año</label>
        <input id="anio" name="anio" type="number" inputmode="numeric" step="1"
               min="{{ \App\Models\Vehiculo::ANIO_MINIMO }}" max="{{ now()->year + 1 }}" placeholder="Ej. {{ now()->year - 8 }}"
               value="{{ $anioElegido }}" class="campo font-mono"
               aria-describedby="anio-ayuda @error('anio') anio-error @enderror" @error('anio') aria-invalid="true" @enderror>
        <p id="anio-ayuda" class="mt-1 text-xs text-tinta-suave">4 dígitos, de {{ \App\Models\Vehiculo::ANIO_MINIMO }} a {{ now()->year + 1 }}. Opcional.</p>
        @error('anio')<p id="anio-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="color" class="etiqueta">Color</label>
        <select id="color" name="color" class="campo"
                @error('color') aria-invalid="true" aria-describedby="color-error" @enderror>
            <option value="">Sin especificar</option>
            @foreach (\App\Models\Vehiculo::COLORES as $color)
                <option value="{{ $color }}" @selected($colorElegido === $color)>{{ $color }}</option>
            @endforeach
            @if ($colorElegido && ! in_array($colorElegido, \App\Models\Vehiculo::COLORES, true))
                <option value="{{ $colorElegido }}" selected>{{ $colorElegido }} (anterior, elija otro)</option>
            @endif
        </select>
        @error('color')<p id="color-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
</div>
<p class="text-sm text-tinta-suave">Elija una marca y un modelo sugeridos o escriba unos nuevos: se registran al guardar.</p>
