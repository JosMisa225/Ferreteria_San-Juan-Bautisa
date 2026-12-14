{{--
    Etiqueta y valor dentro de un <dl> de ficha. Vacío muestra «—».
    Props: etiqueta, mono (códigos y documentos), ancho (ocupa toda la fila).
--}}
@props(['etiqueta', 'mono' => false, 'ancho' => false])
<div {{ $attributes->class(['min-w-0', 'sm:col-span-full' => $ancho]) }}>
    <dt class="text-xs font-medium text-tinta-suave">{{ $etiqueta }}</dt>
    <dd @class(['mt-0.5 break-words text-tinta', 'font-mono text-sm' => $mono, 'font-medium' => ! $mono])>
        @if (trim($slot) === '')<span class="font-normal text-tinta-suave">—</span>@else{{ $slot }}@endif
    </dd>
</div>
