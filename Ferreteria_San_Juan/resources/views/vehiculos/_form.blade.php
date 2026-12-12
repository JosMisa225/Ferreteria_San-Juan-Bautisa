{{-- Campos del vehículo (crear y editar). Marca y modelo sugieren los ya registrados. --}}
@php
    $campo = 'w-full rounded border px-3 py-2 focus:border-blue-500 focus:outline-none';
    $borde = fn ($nombre) => $errors->has($nombre) ? 'border-red-500' : 'border-gray-300';
@endphp

<div class="grid gap-4 sm:grid-cols-3">
    <div>
        <label for="placa" class="mb-1 block text-sm font-medium">Placa <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="placa" name="placa" type="text" maxlength="15" required autocomplete="off"
               value="{{ old('placa', $vehiculo->placa) }}" placeholder="Ej.: HAA1234"
               class="{{ $campo }} uppercase placeholder:normal-case {{ $borde('placa') }}"
               @error('placa') aria-invalid="true" aria-describedby="placa-error" @enderror>
        @error('placa')<p id="placa-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="tipo_vehiculo_id" class="mb-1 block text-sm font-medium">Tipo <span class="text-red-600" aria-hidden="true">*</span></label>
        <select id="tipo_vehiculo_id" name="tipo_vehiculo_id" required
                class="{{ $campo }} {{ $borde('tipo_vehiculo_id') }}"
                @error('tipo_vehiculo_id') aria-invalid="true" aria-describedby="tipo_vehiculo_id-error" @enderror>
            <option value="">— Seleccione —</option>
            @foreach ($tipos as $tipo)
                <option value="{{ $tipo->id }}" @selected(old('tipo_vehiculo_id', $vehiculo->tipo_vehiculo_id) == $tipo->id)>{{ $tipo->nombre }}</option>
            @endforeach
        </select>
        @error('tipo_vehiculo_id')<p id="tipo_vehiculo_id-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="anio" class="mb-1 block text-sm font-medium">Año</label>
        <input id="anio" name="anio" type="number" min="1950" max="{{ now()->year + 1 }}" step="1"
               value="{{ old('anio', $vehiculo->anio) }}"
               class="{{ $campo }} {{ $borde('anio') }}"
               @error('anio') aria-invalid="true" aria-describedby="anio-error" @enderror>
        @error('anio')<p id="anio-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="marca" class="mb-1 block text-sm font-medium">Marca <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="marca" name="marca" type="text" maxlength="50" required list="marcas-registradas"
               value="{{ old('marca', $vehiculo->modelo?->marca?->nombre) }}" placeholder="Ej.: Toyota"
               class="{{ $campo }} {{ $borde('marca') }}"
               @error('marca') aria-invalid="true" aria-describedby="marca-error" @enderror>
        <datalist id="marcas-registradas">
            @foreach ($marcas as $marca)
                <option value="{{ $marca->nombre }}">
            @endforeach
        </datalist>
        @error('marca')<p id="marca-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="modelo" class="mb-1 block text-sm font-medium">Modelo <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="modelo" name="modelo" type="text" maxlength="50" required list="modelos-registrados"
               value="{{ old('modelo', $vehiculo->modelo?->nombre) }}" placeholder="Ej.: Hilux"
               class="{{ $campo }} {{ $borde('modelo') }}"
               @error('modelo') aria-invalid="true" aria-describedby="modelo-error" @enderror>
        <datalist id="modelos-registrados">
            @foreach ($modelos as $modelo)
                <option value="{{ $modelo->nombre }}">{{ $modelo->marca?->nombre }}</option>
            @endforeach
        </datalist>
        @error('modelo')<p id="modelo-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="color" class="mb-1 block text-sm font-medium">Color</label>
        <input id="color" name="color" type="text" maxlength="30"
               value="{{ old('color', $vehiculo->color) }}"
               class="{{ $campo }} {{ $borde('color') }}"
               @error('color') aria-invalid="true" aria-describedby="color-error" @enderror>
        @error('color')<p id="color-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
</div>
<p class="text-sm text-gray-600">Elija una marca y un modelo sugeridos o escriba unos nuevos: se registran al guardar.</p>
