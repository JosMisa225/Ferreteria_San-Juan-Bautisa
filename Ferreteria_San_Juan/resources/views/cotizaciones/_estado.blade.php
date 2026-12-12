@php
    $colores = [
        'Pendiente' => 'bg-amber-100 text-amber-800',
        'Aprobada' => 'bg-green-100 text-green-800',
        'Rechazada' => 'bg-red-100 text-red-800',
        'Vencida' => 'bg-slate-200 text-slate-700',
        'Convertida' => 'bg-blue-100 text-blue-800',
    ];
@endphp
<span class="insignia {{ $colores[$estado?->nombre] ?? 'bg-slate-100 text-slate-700' }}">{{ $estado?->nombre ?? '—' }}</span>
