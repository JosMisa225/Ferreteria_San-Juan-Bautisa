{{-- Campos del vehículo (crear y editar). Marca y modelo sugieren los ya registrados. --}}
<div class="grid gap-4 sm:grid-cols-3">
    <div>
        <label for="placa" class="etiqueta">Placa <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="placa" name="placa" type="text" maxlength="15" required autocomplete="off"
               value="{{ old('placa', $vehiculo->placa) }}" placeholder="Ej.: HAA1234"
               class="campo font-mono uppercase placeholder:font-sans placeholder:normal-case"
               @error('placa') aria-invalid="true" aria-describedby="placa-error" @enderror>
        @error('placa')<p id="placa-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="tipo_vehiculo_id" class="etiqueta">Tipo <span class="text-red-600" aria-hidden="true">*</span></label>
        <select id="tipo_vehiculo_id" name="tipo_vehiculo_id" required
                class="campo"
                @error('tipo_vehiculo_id') aria-invalid="true" aria-describedby="tipo_vehiculo_id-error" @enderror>
            <option value="">— Seleccione —</option>
            @foreach ($tipos as $tipo)
                <option value="{{ $tipo->id }}" @selected(old('tipo_vehiculo_id', $vehiculo->tipo_vehiculo_id) == $tipo->id)>{{ $tipo->nombre }}</option>
            @endforeach
        </select>
        @error('tipo_vehiculo_id')<p id="tipo_vehiculo_id-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="anio" class="etiqueta">Año</label>
        <input id="anio" name="anio" type="number" min="1950" max="{{ now()->year + 1 }}" step="1"
               value="{{ old('anio', $vehiculo->anio) }}"
               class="campo"
               @error('anio') aria-invalid="true" aria-describedby="anio-error" @enderror>
        @error('anio')<p id="anio-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="marca" class="etiqueta">Marca <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="marca" name="marca" type="text" maxlength="50" required list="marcas-registradas"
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
        <input id="modelo" name="modelo" type="text" maxlength="50" required list="modelos-registrados"
               value="{{ old('modelo', $vehiculo->modelo?->nombre) }}" placeholder="Ej.: Hilux"
               class="campo"
               @error('modelo') aria-invalid="true" aria-describedby="modelo-error" @enderror>
        <datalist id="modelos-registrados">
            @foreach ($modelos as $modelo)
                <option value="{{ $modelo->nombre }}">{{ $modelo->marca?->nombre }}</option>
            @endforeach
        </datalist>
        @error('modelo')<p id="modelo-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="color" class="etiqueta">Color</label>
        <input id="color" name="color" type="text" maxlength="30"
               value="{{ old('color', $vehiculo->color) }}"
               class="campo"
               @error('color') aria-invalid="true" aria-describedby="color-error" @enderror>
        @error('color')<p id="color-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
</div>
<p class="text-sm text-tinta-suave">Elija una marca y un modelo sugeridos o escriba unos nuevos: se registran al guardar.</p>
