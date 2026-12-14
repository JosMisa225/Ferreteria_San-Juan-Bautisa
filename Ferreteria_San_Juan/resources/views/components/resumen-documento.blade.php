{{--
    Resumen financiero de un documento en edición. Los importes los escribe
    cotizacion-lineas.js en [data-total-subtotal], [data-total-impuesto] y [data-total];
    aquí solo se presentan. Prop: isv (tasa), etiquetaTotal. Ranura: extra (filas
    informativas que NO suman al total, p. ej. el envío de un pedido).
--}}
@props(['isv', 'etiquetaTotal' => 'Total'])
<dl class="space-y-1 text-sm">
    <div class="flex justify-between gap-4"><dt class="text-tinta-suave">Subtotal</dt><dd class="font-mono" data-total-subtotal>—</dd></div>
    <div class="flex justify-between gap-4"><dt class="text-tinta-suave">ISV ({{ (float) $isv * 100 }} %)</dt><dd class="font-mono" data-total-impuesto>—</dd></div>
    <div class="flex items-baseline justify-between gap-4 border-t border-linea pt-2">
        <dt class="font-semibold">{{ $etiquetaTotal }}</dt>
        <dd class="font-mono text-2xl font-semibold tabular-nums" data-total aria-live="polite">—</dd>
    </div>
    {{ $extra ?? '' }}
</dl>
