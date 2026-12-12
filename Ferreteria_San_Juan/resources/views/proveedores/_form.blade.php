{{-- Formulario compartido de crear/editar: datos de la empresa y hasta 5 teléfonos. --}}
@php
    $campo = 'w-full rounded border px-3 py-2 focus:border-blue-500 focus:outline-none';
    $borde = fn ($nombre) => $errors->has($nombre) ? 'border-red-500' : 'border-gray-300';
    $empresa = $proveedor->empresa;
    $telefonos = old('telefonos', $empresa?->telefonos->pluck('numero')->all() ?? []);
    // Siempre 5 casillas; las vacías se ignoran (funciona sin JavaScript).
    $telefonos = array_pad(array_slice(array_values($telefonos), 0, 5), 5, '');
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    @foreach ([
        'razon_social' => ['Razón social', true, 150, ''],
        'rtn' => ['RTN (14 dígitos, sin guiones)', true, 14, 'numeric'],
        'correo' => ['Correo', false, 150, 'email'],
        'direccion' => ['Dirección', false, 255, ''],
    ] as $nombre => [$etiqueta, $requerido, $max, $modo])
        <div>
            <label for="{{ $nombre }}" class="mb-1 block text-sm font-medium">
                {{ $etiqueta }} @if ($requerido)<span class="text-red-600" aria-hidden="true">*</span>@endif
            </label>
            <input id="{{ $nombre }}" name="{{ $nombre }}" type="{{ $modo === 'email' ? 'email' : 'text' }}" maxlength="{{ $max }}"
                   value="{{ old($nombre, $empresa?->$nombre) }}" @if ($requerido) required @endif
                   @if ($modo === 'numeric') inputmode="numeric" @endif
                   class="{{ $campo }} {{ $borde($nombre) }}"
                   @error($nombre) aria-invalid="true" aria-describedby="{{ $nombre }}-error" @enderror>
            @error($nombre)<p id="{{ $nombre }}-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    @endforeach
</div>

@unless ($proveedor->exists)
    <p class="text-sm text-gray-500">Si el RTN ya pertenece a un cliente jurídico, se usa la misma empresa y se actualizan sus datos.</p>
@endunless

<fieldset>
    <legend class="mb-2 text-sm font-medium">Teléfonos de la empresa</legend>
    @error('telefonos')<p class="mb-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
    <div class="grid gap-3 sm:grid-cols-5">
        @foreach ($telefonos as $i => $numero)
            <div>
                <label for="telefonos-{{ $i }}" class="sr-only">Teléfono {{ $i + 1 }}</label>
                <input id="telefonos-{{ $i }}" name="telefonos[]" type="tel" maxlength="20" value="{{ $numero }}"
                       placeholder="2782-0000" class="{{ $campo }} {{ $borde("telefonos.$i") }}">
                @error("telefonos.$i")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        @endforeach
    </div>
</fieldset>
