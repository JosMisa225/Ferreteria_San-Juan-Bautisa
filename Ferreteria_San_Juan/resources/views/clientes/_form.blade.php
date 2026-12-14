{{--
    Campos según el tipo. Solo se dibuja la sección del tipo elegido, así
    "rtn" y "correo" nunca se envían dos veces (funciona sin JavaScript).
    Variables: $tipo ('natural' | 'juridico'), $cliente.
--}}
@php
    $origen = $tipo === 'natural' ? $cliente->persona : $cliente->empresa;
    $valor = fn ($nombre) => old($nombre, $origen?->$nombre instanceof \DateTimeInterface ? $origen->$nombre->format('Y-m-d') : $origen?->$nombre);
    $campos = $tipo === 'natural'
        ? [
            ['dni', 'DNI (13 dígitos)', 'text', 13, true, 'numeric'],
            ['rtn', 'RTN (14 dígitos)', 'text', 14, false, 'numeric'],
            ['primer_nombre', 'Primer nombre', 'text', 50, true, null],
            ['segundo_nombre', 'Segundo nombre', 'text', 50, false, null],
            ['primer_apellido', 'Primer apellido', 'text', 50, true, null],
            ['segundo_apellido', 'Segundo apellido', 'text', 50, false, null],
            ['fecha_nacimiento', 'Fecha de nacimiento', 'date', 10, true, null],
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

<div class="grid gap-5 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] xl:items-start">
<x-seccion :titulo="$tipo === 'natural' ? 'Datos de la persona' : 'Datos de la empresa'" :icono="$tipo === 'natural' ? 'usuario' : 'empresa'"
           :descripcion="$tipo === 'natural' ? 'Identidad y datos personales del cliente.' : 'Datos fiscales de la empresa.'">
<div class="grid gap-4 sm:grid-cols-2">

    @foreach ($campos as [$nombre, $etiqueta, $tipoInput, $max, $requerido, $modo])
        <div>
            <label for="{{ $nombre }}" class="etiqueta">{{ $etiqueta }} @if ($requerido)<span class="text-red-600" aria-hidden="true">*</span>@endif</label>
            <input id="{{ $nombre }}" name="{{ $nombre }}" type="{{ $tipoInput }}" maxlength="{{ $max }}" @required($requerido)
                   @if ($tipoInput === 'date') min="1900-01-01" max="{{ now()->subYears(\App\Models\Persona::EDAD_MINIMA)->toDateString() }}" @endif
                   @if ($modo) inputmode="{{ $modo }}" @endif
                   value="{{ $valor($nombre) }}" class="campo"
                   @error($nombre) aria-invalid="true" aria-describedby="{{ $nombre }}-error" @enderror>
            @error($nombre)<p id="{{ $nombre }}-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
    @endforeach

    @if ($tipo === 'natural')
        <div>
            <label for="sexo" class="etiqueta">Sexo</label>
            <select id="sexo" name="sexo" class="campo" @error('sexo') aria-invalid="true" @enderror>
                <option value="">Sin especificar</option>
                <option value="M" @selected($valor('sexo') === 'M')>Masculino</option>
                <option value="F" @selected($valor('sexo') === 'F')>Femenino</option>
            </select>
            @error('sexo')<p class="campo-error">{{ $message }}</p>@enderror
        </div>
    @endif

    @unless ($cliente->exists)
        <x-confirmar-registrado :campo="$tipo === 'natural' ? 'dni' : 'rtn'" :etiqueta="$tipo === 'natural' ? 'Sí, es la misma persona' : 'Sí, es la misma empresa'" class="sm:col-span-2" />
    @endunless
</div>
</x-seccion>

<x-seccion titulo="Contacto" icono="correo" descripcion="Al menos un teléfono.">
<x-telefonos :numeros="$origen?->telefonos?->pluck('numero')->all() ?? []"
             :ayuda="$tipo === 'juridico' ? 'Son los de la empresa: si también es proveedor, se comparten.' : null" />
</x-seccion>
</div>
