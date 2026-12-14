{{--
    Lista de teléfonos (telefonos[]): una casilla al inicio y el botón para añadir más (resources/js/telefonos.js).
    Con :contactos (proveedores) cada número lleva al lado el nombre de quien atiende (contactos[], mismo orden).
--}}
@props(['numeros' => [], 'ayuda' => null, 'contactos' => null])
@php
    $maximo = \App\Models\Telefono::MAXIMO;
    $conContacto = $contactos !== null;
    // Se omiten las vacías igual que al validar, para que cada error salga en su casilla.
    $oldNumeros = old('telefonos');
    $oldContactos = old('contactos', []);
    if (is_array($oldNumeros)) {
        $filas = [];
        foreach (array_values($oldNumeros) as $i => $n) {
            if (is_string($n) && trim($n) !== '') {
                $filas[] = [$n, $oldContactos[$i] ?? null];
            }
        }
    } else {
        $filas = array_map(fn ($n, $i) => [$n, $contactos[$i] ?? null], $numeros, array_keys($numeros));
    }
    $filas = $filas ?: [['', null]];
@endphp

<fieldset data-telefonos data-maximo="{{ $maximo }}" class="@container">
    <legend class="etiqueta mb-2">Teléfonos <span class="text-red-600" aria-hidden="true">*</span></legend>
    <p class="mb-2 text-sm text-tinta-suave">Al menos uno, de 8 dígitos. {{ $ayuda }}</p>
    @error('telefonos')<p class="mb-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror

    {{-- Columnas según el ancho de la tarjeta que lo contiene, no de la pantalla. --}}
    <div class="grid gap-3 {{ $conContacto ? '@2xl:grid-cols-2' : '@sm:grid-cols-2 @2xl:grid-cols-3' }}" data-lista>
        @foreach ($filas as $i => [$numero, $contacto])
            <div data-telefono>
                <div class="flex gap-2">
                    <input name="telefonos[]" type="tel" inputmode="tel" maxlength="15" value="{{ $numero }}" aria-label="Teléfono {{ $i + 1 }}"
                           placeholder="9999-0000" class="campo {{ $conContacto ? 'max-w-40' : '' }}" @error("telefonos.$i") aria-invalid="true" aria-describedby="telefonos-{{ $i }}-error" @enderror>
                    @if ($conContacto)
                        <input name="contactos[]" type="text" maxlength="100" autocomplete="off" value="{{ $contacto }}" aria-label="Contacto del teléfono {{ $i + 1 }}"
                               data-contacto placeholder="Contacto (opcional)" class="campo min-w-0 flex-1" @error("contactos.$i") aria-invalid="true" @enderror>
                    @endif
                    <button type="button" data-quitar hidden class="btn btn-secundario" aria-label="Quitar teléfono {{ $i + 1 }}">Quitar</button>
                </div>
                @error("telefonos.$i")<p id="telefonos-{{ $i }}-error" data-error class="campo-error">{{ $message }}</p>@enderror
                @error("contactos.$i")<p data-error class="campo-error">{{ $message }}</p>@enderror
            </div>
        @endforeach
    </div>

    <button type="button" data-anadir hidden class="btn btn-secundario mt-3"><x-icono nombre="mas" /> Añadir teléfono</button>
</fieldset>
