{{--
    Campos según el tipo. Solo se dibuja la sección del tipo elegido, así
    "rtn" y "correo" nunca se envían dos veces (funciona sin JavaScript).
    Variables: $tipo ('natural' | 'juridico'), $cliente.
--}}
@php
    $campo = 'w-full rounded border px-3 py-2 focus:border-blue-500 focus:outline-none';
    $borde = fn ($nombre) => $errors->has($nombre) ? 'border-red-500' : 'border-gray-300';
    $origen = $tipo === 'natural' ? $cliente->persona : $cliente->empresa;
    $valor = fn ($nombre) => old($nombre, $origen?->$nombre);
    $campos = $tipo === 'natural'
        ? [
            ['dni', 'DNI (13 dígitos)', 'text', 13, true, 'numeric'],
            ['rtn', 'RTN (14 dígitos)', 'text', 14, false, 'numeric'],
            ['nombre', 'Nombre', 'text', 100, true, null],
            ['apellido', 'Apellido', 'text', 100, true, null],
            ['correo', 'Correo', 'email', 150, false, null],
        ]
        : [
            ['razon_social', 'Razón social', 'text', 150, true, null],
            ['rtn', 'RTN (14 dígitos)', 'text', 14, true, 'numeric'],
            ['correo', 'Correo', 'email', 150, false, null],
            ['direccion', 'Dirección', 'text', 255, false, null],
        ];
@endphp

<input type="hidden" name="tipo" value="{{ $tipo }}">

<fieldset class="grid gap-4 sm:grid-cols-2">
    <legend class="mb-2 text-lg font-medium">{{ $tipo === 'natural' ? 'Datos de la persona' : 'Datos de la empresa' }}</legend>

    @foreach ($campos as [$nombre, $etiqueta, $tipoInput, $max, $requerido, $modo])
        <div>
            <label for="{{ $nombre }}" class="mb-1 block text-sm font-medium">{{ $etiqueta }} @if ($requerido)<span class="text-red-600" aria-hidden="true">*</span>@endif</label>
            <input id="{{ $nombre }}" name="{{ $nombre }}" type="{{ $tipoInput }}" maxlength="{{ $max }}" @required($requerido)
                   @if ($modo) inputmode="{{ $modo }}" @endif
                   value="{{ $valor($nombre) }}" class="{{ $campo }} {{ $borde($nombre) }}"
                   @error($nombre) aria-invalid="true" aria-describedby="{{ $nombre }}-error" @enderror>
            @error($nombre)<p id="{{ $nombre }}-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    @endforeach

    @if ($tipo === 'natural')
        <div>
            <label for="sexo" class="mb-1 block text-sm font-medium">Sexo</label>
            <select id="sexo" name="sexo" class="{{ $campo }} {{ $borde('sexo') }}">
                <option value="">Sin especificar</option>
                <option value="M" @selected($valor('sexo') === 'M')>Masculino</option>
                <option value="F" @selected($valor('sexo') === 'F')>Femenino</option>
            </select>
            @error('sexo')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    @endif
</fieldset>

@php
    // Siempre 5 casillas; las vacías se ignoran (funciona sin JavaScript).
    $telefonos = old('telefonos', $origen?->telefonos?->pluck('numero')->all() ?? []);
    $telefonos = array_pad(array_slice(array_values($telefonos), 0, 5), 5, '');
@endphp

<fieldset>
    <legend class="mb-2 text-lg font-medium">Teléfonos</legend>
    @if ($tipo === 'juridico')
        <p class="mb-2 text-xs text-gray-500">Son los teléfonos de la empresa: si también es proveedor, se comparten.</p>
    @endif
    @error('telefonos')<p class="mb-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
    <div class="grid gap-3 sm:grid-cols-5">
        @foreach ($telefonos as $i => $numero)
            <div>
                <label for="telefonos-{{ $i }}" class="sr-only">Teléfono {{ $i + 1 }}</label>
                <input id="telefonos-{{ $i }}" name="telefonos[]" type="tel" maxlength="20" value="{{ $numero }}"
                       placeholder="9999-0000" class="{{ $campo }} {{ $borde("telefonos.$i") }}">
                @error("telefonos.$i")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        @endforeach
    </div>
</fieldset>
