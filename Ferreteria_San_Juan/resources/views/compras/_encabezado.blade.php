{{-- Campos del encabezado de una compra (crear y editar). --}}
@php
    $campo = 'w-full rounded border px-3 py-2 focus:border-blue-500 focus:outline-none';
    $borde = fn ($nombre) => $errors->has($nombre) ? 'border-red-500' : 'border-gray-300';
    $fecha = old('fecha', ($compra->fecha ?? now())->format('Y-m-d\TH:i'));
@endphp

<div>
    <label for="numero_factura_proveedor" class="mb-1 block text-sm font-medium">N.º de factura del proveedor <span class="text-red-600" aria-hidden="true">*</span></label>
    <input id="numero_factura_proveedor" name="numero_factura_proveedor" type="text" maxlength="30" required
           value="{{ old('numero_factura_proveedor', $compra->numero_factura_proveedor) }}"
           class="{{ $campo }} {{ $borde('numero_factura_proveedor') }} font-mono uppercase"
           @error('numero_factura_proveedor') aria-invalid="true" aria-describedby="numero_factura_proveedor-error" @enderror>
    @error('numero_factura_proveedor')<p id="numero_factura_proveedor-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
<div>
    <label for="fecha" class="mb-1 block text-sm font-medium">Fecha de recepción <span class="text-red-600" aria-hidden="true">*</span></label>
    <input id="fecha" name="fecha" type="datetime-local" required value="{{ $fecha }}" max="{{ now()->format('Y-m-d\TH:i') }}"
           class="{{ $campo }} {{ $borde('fecha') }}"
           @error('fecha') aria-invalid="true" aria-describedby="fecha-error" @enderror>
    @error('fecha')<p id="fecha-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
<div class="sm:col-span-full">
    <label for="observacion" class="mb-1 block text-sm font-medium">Observación</label>
    <input id="observacion" name="observacion" type="text" maxlength="255" value="{{ old('observacion', $compra->observacion) }}"
           class="{{ $campo }} {{ $borde('observacion') }}"
           @error('observacion') aria-invalid="true" aria-describedby="observacion-error" @enderror>
    @error('observacion')<p id="observacion-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
