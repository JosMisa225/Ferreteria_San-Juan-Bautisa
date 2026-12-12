{{-- Formulario compartido de crear/editar. Con facturas emitidas, los datos fiscales quedan de solo lectura. --}}
@php
    $campo = 'w-full rounded border px-3 py-2 focus:border-blue-500 focus:outline-none read-only:bg-gray-100';
    $borde = fn ($nombre) => $errors->has($nombre) ? 'border-red-500' : 'border-gray-300';
    $bloqueado = $cai->exists && $cai->tieneFacturas();
    $campos = [
        'codigo' => ['Código CAI', 'text', 'sm:col-span-2 lg:col-span-4', ['maxlength' => 40, 'placeholder' => 'Ej. 35A1B2-C3D4E5-F6A7B8-C9D0E1-F2A3B4-C5'], true],
        'establecimiento' => ['Establecimiento', 'text', '', ['maxlength' => 3, 'inputmode' => 'numeric', 'placeholder' => '000'], true],
        'punto_emision' => ['Punto de emisión', 'text', '', ['maxlength' => 3, 'inputmode' => 'numeric', 'placeholder' => '001'], true],
        'tipo_documento' => ['Tipo de documento', 'text', '', ['maxlength' => 2, 'inputmode' => 'numeric', 'placeholder' => '01'], true],
        'fecha_limite_emision' => ['Fecha límite de emisión', 'date', '', [], false],
        'rango_inicial' => ['Rango inicial', 'number', '', ['min' => 1, 'max' => 99999999], true],
        'rango_final' => ['Rango final', 'number', '', ['min' => 1, 'max' => 99999999], false],
    ];
@endphp

@if ($bloqueado)
    <p class="rounded border border-amber-300 bg-amber-50 px-4 py-2 text-sm text-amber-900">
        Este CAI ya tiene facturas (último correlativo {{ $cai->ultimoCorrelativo() }}): solo se pueden cambiar la fecha límite,
        el rango final (desde {{ $cai->ultimoCorrelativo() }}) y si está activo.
    </p>
@endif

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach ($campos as $nombre => [$etiqueta, $tipo, $columnas, $extra, $fijo])
        @php
            $valor = old($nombre, $nombre === 'fecha_limite_emision' ? $cai->fecha_limite_emision?->toDateString() : $cai->$nombre);
        @endphp
        <div class="{{ $columnas }}">
            <label for="{{ $nombre }}" class="mb-1 block text-sm font-medium">{{ $etiqueta }} <span class="text-red-600" aria-hidden="true">*</span></label>
            <input id="{{ $nombre }}" name="{{ $nombre }}" type="{{ $tipo }}" value="{{ $valor }}" required
                   @foreach ($extra as $atributo => $v) {{ $atributo }}="{{ $v }}" @endforeach
                   @if ($bloqueado && $fijo) readonly @endif
                   class="{{ $campo }} {{ $borde($nombre) }} {{ in_array($nombre, ['codigo', 'establecimiento', 'punto_emision', 'tipo_documento']) ? 'font-mono uppercase' : '' }}"
                   @error($nombre) aria-invalid="true" aria-describedby="{{ $nombre }}-error" @enderror>
            @error($nombre)<p id="{{ $nombre }}-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    @endforeach

    <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-4">
        <input id="activo" name="activo" type="checkbox" value="1" @checked(old('activo', $cai->activo)) class="h-4 w-4">
        <label for="activo" class="text-sm">Activo: las nuevas facturas usarán este CAI (el activo actual se desactivará)</label>
    </div>
    @error('activo')<p class="text-sm text-red-600 sm:col-span-2 lg:col-span-4" role="alert">{{ $message }}</p>@enderror
</div>
