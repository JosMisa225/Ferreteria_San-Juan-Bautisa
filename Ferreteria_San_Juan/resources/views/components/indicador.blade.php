{{--
    Indicador (KPI): cifra con su icono. Con «enlace» toda la tarjeta lleva al listado filtrado.
    tono: neutral | marca | atencion | peligro (el color acompaña al texto, nunca lo reemplaza).
--}}
@props(['titulo', 'valor', 'detalle' => null, 'icono' => 'grafica', 'tono' => 'neutral', 'enlace' => null])
@php
    $colores = [
        'neutral' => 'bg-slate-100 text-acero',
        'marca' => 'bg-marca-suave text-marca',
        'atencion' => 'bg-amber-50 text-amber-700',
        'peligro' => 'bg-red-50 text-red-700',
    ][$tono] ?? 'bg-slate-100 text-acero';
    $etiqueta = $enlace ? 'a' : 'div';
@endphp
<{{ $etiqueta }} @if ($enlace) href="{{ $enlace }}" @endif {{ $attributes->class(['cifra']) }}>
    <span class="grid size-10 shrink-0 place-items-center rounded-lg {{ $colores }}" aria-hidden="true">
        <x-icono :nombre="$icono" />
    </span>
    <span class="min-w-0">
        <span class="block text-sm font-medium text-tinta-suave">{{ $titulo }}</span>
        <span class="mt-0.5 block text-2xl font-semibold tracking-tight text-tinta tabular-nums">{{ $valor }}</span>
        @if ($detalle)
            <span class="mt-0.5 block text-xs text-tinta-suave">{{ $detalle }}</span>
        @endif
    </span>
</{{ $etiqueta }}>
