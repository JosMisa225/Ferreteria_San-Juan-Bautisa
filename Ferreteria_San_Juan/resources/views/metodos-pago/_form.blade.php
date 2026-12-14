@php($esEfectivo = $metodo->exists && $metodo->esEfectivo())
<x-seccion titulo="Datos del método de pago" icono="tarjeta" descripcion="Cómo se identifica al cobrar.">
<div class="max-w-md">
    <label for="nombre" class="etiqueta">Nombre <span class="text-red-600" aria-hidden="true">*</span></label>
    <input id="nombre" name="nombre" type="text" maxlength="50" required autofocus autocomplete="off" @readonly($esEfectivo)
           value="{{ old('nombre', $metodo->nombre) }}" placeholder="Ej. Tarjeta de crédito, Depósito bancario" class="campo"
           aria-describedby="nombre-ayuda" @error('nombre') aria-invalid="true" @enderror>
    @error('nombre')<p class="campo-error">{{ $message }}</p>@enderror
    <p id="nombre-ayuda" class="mt-2 text-sm text-tinta-suave">
        @if ($esEfectivo)
            «Efectivo» no se renombra: el cobro lo usa para pedir con cuánto paga el cliente y calcular el cambio.
        @else
            Al cobrar con este método se pide el número de referencia del voucher o de la transferencia.
        @endif
    </p>
</div>
</x-seccion>
