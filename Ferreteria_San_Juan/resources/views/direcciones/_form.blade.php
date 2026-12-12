{{-- Campos de la dirección (crear y editar). La ciudad sugiere las ya registradas. --}}
@php
    $campo = 'w-full rounded border px-3 py-2 focus:border-blue-500 focus:outline-none';
    $borde = fn ($nombre) => $errors->has($nombre) ? 'border-red-500' : 'border-gray-300';
@endphp

<div class="grid gap-4 sm:grid-cols-3">
    <div class="sm:col-span-2">
        <label for="direccion" class="mb-1 block text-sm font-medium">Dirección <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="direccion" name="direccion" type="text" maxlength="255" required
               value="{{ old('direccion', $direccion->direccion) }}" placeholder="Barrio, colonia, calle, número de casa"
               class="{{ $campo }} {{ $borde('direccion') }}"
               @error('direccion') aria-invalid="true" aria-describedby="direccion-error" @enderror>
        @error('direccion')<p id="direccion-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="ciudad" class="mb-1 block text-sm font-medium">Ciudad <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="ciudad" name="ciudad" type="text" maxlength="100" required list="ciudades-registradas"
               value="{{ old('ciudad', $direccion->ciudad ?? 'Choluteca') }}"
               class="{{ $campo }} {{ $borde('ciudad') }}"
               @error('ciudad') aria-invalid="true" aria-describedby="ciudad-error" @enderror>
        <datalist id="ciudades-registradas">
            @foreach ($ciudades as $ciudad)
                <option value="{{ $ciudad }}">
            @endforeach
        </datalist>
        @error('ciudad')<p id="ciudad-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-3">
        <label for="referencia" class="mb-1 block text-sm font-medium">Referencia</label>
        <input id="referencia" name="referencia" type="text" maxlength="255"
               value="{{ old('referencia', $direccion->referencia) }}" placeholder="Ej.: frente al parque, portón verde"
               class="{{ $campo }} {{ $borde('referencia') }}"
               @error('referencia') aria-invalid="true" aria-describedby="referencia-error" @enderror>
        @error('referencia')<p id="referencia-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
</div>
