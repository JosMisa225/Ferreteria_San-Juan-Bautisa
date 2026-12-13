@php
    $colores = [
        'Recibido' => 'bg-amber-100 text-amber-800',
        'Preparando' => 'bg-violet-100 text-violet-800',
        'En ruta' => 'bg-blue-100 text-blue-800',
        'Entregado' => 'bg-green-100 text-green-800',
        'Cancelado' => 'bg-slate-200 text-slate-700',
        'No recibido' => 'bg-red-100 text-red-800',
    ];
@endphp
<span class="insignia {{ $colores[$estado?->nombre] ?? 'bg-slate-100 text-slate-700' }}">{{ $estado?->nombre ?? '—' }}</span>
