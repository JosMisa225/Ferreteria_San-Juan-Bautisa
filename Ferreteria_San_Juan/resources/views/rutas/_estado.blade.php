@php
    $colores = [
        'Programada' => 'bg-amber-100 text-amber-800',
        'En curso' => 'bg-blue-100 text-blue-800',
        'De regreso' => 'bg-teal-100 text-teal-800',
        'Finalizada' => 'bg-green-100 text-green-800',
        'Cancelada' => 'bg-slate-200 text-slate-700',
    ];
@endphp
<span class="insignia {{ $colores[$estado?->nombre] ?? 'bg-slate-100 text-slate-700' }}">{{ $estado?->nombre ?? '—' }}</span>
