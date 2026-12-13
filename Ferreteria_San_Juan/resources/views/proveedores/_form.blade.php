{{-- Formulario compartido de crear/editar: datos de la empresa y hasta 5 teléfonos. --}}
@php
    $empresa = $proveedor->empresa;
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    @foreach ([
        'razon_social' => ['Razón social', true, 150, ''],
        'rtn' => ['RTN (14 dígitos, sin guiones)', true, 14, 'numeric'],
        'correo' => ['Correo', false, 150, 'email'],
        'direccion' => ['Dirección', false, 255, ''],
    ] as $nombre => [$etiqueta, $requerido, $max, $modo])
        <div>
            <label for="{{ $nombre }}" class="etiqueta">
                {{ $etiqueta }} @if ($requerido)<span class="text-red-600" aria-hidden="true">*</span>@endif
            </label>
            <input id="{{ $nombre }}" name="{{ $nombre }}" type="{{ $modo === 'email' ? 'email' : 'text' }}" maxlength="{{ $max }}"
                   value="{{ old($nombre, $empresa?->$nombre) }}" @if ($requerido) required @endif
                   @if ($modo === 'numeric') inputmode="numeric" @endif
                   class="campo"
                   @error($nombre) aria-invalid="true" aria-describedby="{{ $nombre }}-error" @enderror>
            @error($nombre)<p id="{{ $nombre }}-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
    @endforeach
</div>

@unless ($proveedor->exists)
    <x-confirmar-registrado campo="rtn" etiqueta="Sí, es la misma empresa" />
@endunless

<x-telefonos :numeros="$empresa?->telefonos->pluck('numero')->all() ?? []" />

<div class="max-w-md">
    <label for="contacto" class="etiqueta">Persona de contacto</label>
    <input id="contacto" name="contacto" type="text" maxlength="100" autocomplete="off" placeholder="Nombre del agente de ventas (opcional)"
           value="{{ old('contacto', $proveedor->contacto) }}" class="campo"
           @error('contacto') aria-invalid="true" aria-describedby="contacto-error" @enderror>
    @error('contacto')<p id="contacto-error" class="campo-error">{{ $message }}</p>@enderror
</div>

@php
    $elegidas = collect(old('categorias', $proveedor->exists ? $proveedor->categorias->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
@endphp
<fieldset @error('categorias') aria-describedby="categorias-error" @enderror>
    <legend class="etiqueta">¿Qué surte? <span class="text-red-600" aria-hidden="true">*</span></legend>
    <p class="mb-2 text-sm text-tinta-suave">Al registrar una compra solo aparecerán productos de estas categorías.</p>
    <div class="grid gap-x-4 gap-y-1 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($categorias as $categoria)
            <label class="flex min-h-11 cursor-pointer items-center gap-2">
                <input type="checkbox" name="categorias[]" value="{{ $categoria->id }}" class="size-4 accent-marca"
                       @checked($elegidas->contains($categoria->id))>
                {{ $categoria->nombre }}
            </label>
        @endforeach
    </div>
    @error('categorias')<p id="categorias-error" class="campo-error">{{ $message }}</p>@enderror
    @error('categorias.*')<p class="campo-error">{{ $message }}</p>@enderror
</fieldset>
