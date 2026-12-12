@php
    $colores = [
        'Activo' => 'bg-green-100 text-green-800',
        'Inactivo' => 'bg-gray-200 text-gray-700',
        'Vencido' => 'bg-red-100 text-red-800',
        'Agotado' => 'bg-amber-100 text-amber-800',
    ];
    $situacion = $cai->situacion();
@endphp
<span class="rounded px-1.5 py-0.5 text-xs {{ $colores[$situacion] }}">{{ $situacion }}</span>
