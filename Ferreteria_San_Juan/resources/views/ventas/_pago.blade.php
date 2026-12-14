{{--
    Cobro de una venta: método y, según el método, con cuánto paga (efectivo,
    muestra el cambio) o la referencia (tarjeta o transferencia).
    Variables: $metodos; opcionales $venta (editar) y $total (si no, se lee del
    total del formulario: data-total).
--}}
@php
    $metodoElegido = old('metodo_pago_id', $venta?->metodo_pago_id ?? $metodos->firstWhere('nombre', \App\Models\MetodoPago::EFECTIVO)?->id);
@endphp
<div class="grid gap-4 sm:grid-cols-2" data-pago @isset($total) data-pago-total="{{ $total }}" @endisset>
    <div>
        <label for="metodo_pago_id" class="etiqueta">Método de pago <span class="text-red-600" aria-hidden="true">*</span></label>
        <select id="metodo_pago_id" name="metodo_pago_id" required class="campo" data-pago-metodo
                @error('metodo_pago_id') aria-invalid="true" aria-describedby="metodo_pago_id-error" @enderror>
            @foreach ($metodos as $metodo)
                <option value="{{ $metodo->id }}" data-efectivo="{{ $metodo->esEfectivo() ? '1' : '0' }}" @selected($metodoElegido == $metodo->id)>{{ $metodo->nombre }}</option>
            @endforeach
        </select>
        @error('metodo_pago_id')<p id="metodo_pago_id-error" class="campo-error">{{ $message }}</p>@enderror
    </div>

    <div data-pago-efectivo>
        <div class="flex items-end justify-between gap-2">
            <label for="monto_recibido" class="etiqueta">Paga con (L) <span class="text-red-600" aria-hidden="true">*</span></label>
            <button type="button" data-pago-exacto class="enlace mb-1 hidden min-h-8 text-sm">Monto exacto</button>
        </div>
        <input id="monto_recibido" name="monto_recibido" type="text" inputmode="decimal" data-numero data-positivo
               value="{{ old('monto_recibido', $venta?->monto_recibido) }}" class="campo font-mono"
               aria-describedby="monto_recibido-cambio @error('monto_recibido') monto_recibido-error @enderror"
               @error('monto_recibido') aria-invalid="true" @enderror>
        <p id="monto_recibido-cambio" class="mt-1 text-sm font-medium" data-pago-cambio aria-live="polite"></p>
        @error('monto_recibido')<p id="monto_recibido-error" class="campo-error">{{ $message }}</p>@enderror
    </div>

    <div data-pago-referencia>
        <label for="referencia_pago" class="etiqueta">Referencia <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="referencia_pago" name="referencia_pago" type="text" maxlength="60" autocomplete="off"
               value="{{ old('referencia_pago', $venta?->referencia_pago) }}" class="campo font-mono uppercase"
               aria-describedby="referencia_pago-ayuda @error('referencia_pago') referencia_pago-error @enderror"
               @error('referencia_pago') aria-invalid="true" @enderror>
        <p id="referencia_pago-ayuda" class="mt-1 text-sm text-tinta-suave">Número del voucher o de la transferencia.</p>
        @error('referencia_pago')<p id="referencia_pago-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
</div>
