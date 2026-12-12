@php
    $colores = [
        'Pendiente' => 'bg-amber-100 text-amber-800',
        'Aprobada' => 'bg-green-100 text-green-800',
        'Rechazada' => 'bg-red-100 text-red-800',
        'Vencida' => 'bg-gray-200 text-gray-700',
        'Convertida' => 'bg-blue-100 text-blue-800',
    ];
@endphp
<span class="rounded px-1.5 py-0.5 text-xs {{ $colores[$estado?->nombre] ?? 'bg-gray-100 text-gray-700' }}">{{ $estado?->nombre ?? '—' }}</span>
