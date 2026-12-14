{{-- Campos del encabezado de una compra (crear y editar). --}}
@php
    $fecha = old('fecha', ($compra->fecha ?? now())->format('Y-m-d\TH:i'));
@endphp

<div>
    <label for="numero_factura_proveedor" class="etiqueta">N.º de factura del proveedor <span class="text-red-600" aria-hidden="true">*</span></label>
    <input id="numero_factura_proveedor" name="numero_factura_proveedor" type="text" maxlength="19" required
           inputmode="numeric" placeholder="000-001-01-00001234" autocomplete="off"
           pattern="\d{3}-?\d{3}-?\d{2}-?\d{8}" title="Formato SAR: 000-001-01-00001234 (16 dígitos)"
           value="{{ old('numero_factura_proveedor', $compra->numero_factura_proveedor) }}"
           class="campo font-mono"
           aria-describedby="numero_factura_proveedor-ayuda @error('numero_factura_proveedor') numero_factura_proveedor-error @enderror"
           @error('numero_factura_proveedor') aria-invalid="true" @enderror>
    <p id="numero_factura_proveedor-ayuda" class="mt-1 text-xs text-tinta-suave">Como aparece en la factura: 000-001-01-00001234.</p>
    @error('numero_factura_proveedor')<p id="numero_factura_proveedor-error" class="campo-error">{{ $message }}</p>@enderror
</div>
<div>
    <label for="fecha" class="etiqueta">Fecha de recepción <span class="text-red-600" aria-hidden="true">*</span></label>
    <input id="fecha" name="fecha" type="datetime-local" required value="{{ $fecha }}" max="{{ now()->format('Y-m-d\TH:i') }}"
           class="campo"
           @error('fecha') aria-invalid="true" aria-describedby="fecha-error" @enderror>
    @error('fecha')<p id="fecha-error" class="campo-error">{{ $message }}</p>@enderror
</div>
<div class="md:col-span-2 xl:col-span-1">
    <label for="observacion" class="etiqueta">Observación</label>
    <input id="observacion" name="observacion" type="text" maxlength="255" value="{{ old('observacion', $compra->observacion) }}"
           class="campo"
           @error('observacion') aria-invalid="true" aria-describedby="observacion-error" @enderror>
    @error('observacion')<p id="observacion-error" class="campo-error">{{ $message }}</p>@enderror
</div>
