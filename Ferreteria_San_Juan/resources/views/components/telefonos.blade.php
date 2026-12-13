{{-- Lista de teléfonos (telefonos[]): una casilla al inicio y el botón para añadir más (resources/js/telefonos.js). --}}
@props(['numeros' => [], 'ayuda' => null])
@php
    $maximo = \App\Models\Telefono::MAXIMO;
    // Se omiten las vacías igual que al validar, para que cada error salga en su casilla.
    $numeros = array_values(array_filter(old('telefonos', $numeros), fn ($n) => is_string($n) && trim($n) !== '')) ?: [''];
@endphp

<fieldset data-telefonos data-maximo="{{ $maximo }}">
    <legend class="mb-2 text-lg font-medium">Teléfonos <span class="text-red-600" aria-hidden="true">*</span></legend>
    <p class="mb-2 text-sm text-tinta-suave">Al menos uno, de 8 dígitos. {{ $ayuda }}</p>
    @error('telefonos')<p class="mb-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3" data-lista>
        @foreach ($numeros as $i => $numero)
            <div data-telefono>
                <div class="flex gap-2">
                    <input name="telefonos[]" type="tel" inputmode="tel" maxlength="15" value="{{ $numero }}" aria-label="Teléfono {{ $i + 1 }}"
                           placeholder="9999-0000" class="campo" @error("telefonos.$i") aria-invalid="true" aria-describedby="telefonos-{{ $i }}-error" @enderror>
                    <button type="button" data-quitar hidden class="btn btn-secundario" aria-label="Quitar teléfono {{ $i + 1 }}">Quitar</button>
                </div>
                @error("telefonos.$i")<p id="telefonos-{{ $i }}-error" data-error class="campo-error">{{ $message }}</p>@enderror
            </div>
        @endforeach
    </div>

    <button type="button" data-anadir hidden class="btn btn-secundario mt-3"><x-icono nombre="mas" /> Añadir teléfono</button>
</fieldset>
