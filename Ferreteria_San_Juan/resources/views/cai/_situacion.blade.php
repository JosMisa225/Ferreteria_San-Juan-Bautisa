@php
    $colores = [
        'Activo' => 'bg-green-100 text-green-800',
        'Inactivo' => 'bg-slate-200 text-slate-700',
        'Vencido' => 'bg-red-100 text-red-800',
        'Agotado' => 'bg-amber-100 text-amber-800',
    ];
    $situacion = $cai->situacion();
@endphp
<span class="insignia {{ $colores[$situacion] }}">{{ $situacion }}</span>
