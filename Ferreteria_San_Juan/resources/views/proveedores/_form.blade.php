{{-- Formulario compartido de crear/editar: datos de la empresa y hasta 5 teléfonos. --}}
@php
    $empresa = $proveedor->empresa;
@endphp

<div class="grid gap-5 xl:grid-cols-2 xl:items-start">
<x-seccion titulo="Datos de la empresa" icono="empresa" descripcion="Razón social, RTN y datos de contacto.">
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
    <x-confirmar-registrado campo="rtn" etiqueta="Sí, es la misma empresa" class="mt-4" />
@endunless
</x-seccion>

<x-seccion titulo="Teléfonos y contactos" icono="usuario" descripcion="A quién llamar para pedir mercadería.">

<x-telefonos :numeros="$empresa?->telefonos->pluck('numero')->all() ?? []"
             :contactos="$empresa?->telefonos->pluck('contacto')->all() ?? []"
             ayuda="Junto a cada número puede anotar a quién se llama (ej. «Carlos, ventas»)." />
</x-seccion>
</div>

<x-seccion titulo="Qué surte" icono="producto" descripcion="Categorías y marcas que se le compran.">
<div class="space-y-5">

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

@php
    $marcasElegidas = collect(old('marcas', $proveedor->exists ? $proveedor->marcas->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
@endphp
<fieldset>
    <legend class="etiqueta">Marcas que distribuye <span class="font-normal text-tinta-suave">(opcional)</span></legend>
    @if ($marcas->isEmpty())
        <p class="text-sm text-tinta-suave">Todavía no hay marcas registradas.</p>
    @else
        <div class="grid gap-x-4 gap-y-1 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($marcas as $marca)
                <label class="flex min-h-11 cursor-pointer items-center gap-2">
                    <input type="checkbox" name="marcas[]" value="{{ $marca->id }}" class="size-4 accent-marca"
                           @checked($marcasElegidas->contains($marca->id))>
                    {{ $marca->nombre }}
                </label>
            @endforeach
        </div>
    @endif
    @can('usar', 'marcas.create')
        <a href="{{ route('marcas.create') }}" class="enlace mt-1 inline-flex min-h-11 items-center gap-1 text-sm" target="_blank"><x-icono nombre="mas" class="size-4!" /> Registrar una marca nueva</a>
    @endcan
    @error('marcas.*')<p class="campo-error">{{ $message }}</p>@enderror
</fieldset>
</div>
</x-seccion>
