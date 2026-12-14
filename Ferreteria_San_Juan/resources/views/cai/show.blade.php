@extends('layouts.app')

@section('title', 'CAI '.$cai->codigo)

@section('content')
    <x-ficha titulo="CAI" icono="numeral" :volver="route('cai.index')">
        <x-slot:estado>
            @include('cai._situacion', ['cai' => $cai])
        </x-slot:estado>
        <x-slot:meta><span class="font-mono break-all">{{ $cai->codigo }}</span></x-slot:meta>
        <x-slot:acciones>
            <a href="{{ route('cai.edit', $cai->id) }}" class="btn btn-primario"><x-icono nombre="lapiz" class="size-4" /> Editar</a>
            @if ($cai->situacion() === 'Inactivo')
                <form method="POST" action="{{ route('cai.activar', $cai->id) }}"
                      onsubmit="return confirm('¿Activar este CAI? El CAI activo actual se desactivará.')">
                    @csrf
                    <button type="submit" class="btn border-green-300 bg-white text-green-800 hover:bg-green-50">Activar</button>
                </form>
            @endif
            @unless ($cai->tieneFacturas())
                <form method="POST" action="{{ route('cai.destroy', $cai->id) }}"
                      onsubmit="return confirm('¿Enviar este CAI a la papelera?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-secundario text-red-700 hover:bg-red-50"><x-icono nombre="papelera" class="size-4" /> Eliminar</button>
                </form>
            @endunless
        </x-slot:acciones>
        <x-slot:cifras>
            <x-ficha-cifra etiqueta="Disponibles" destacado>{{ number_format($cai->disponibles()) }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Usados">{{ number_format($cai->usados()) }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Fecha límite">{{ $cai->fecha_limite_emision?->format('d/m/Y') }}</x-ficha-cifra>
        </x-slot:cifras>
    </x-ficha>

    @if ($aviso = $cai->aviso())
        <p class="aviso-atencion mb-6">{{ $aviso }}</p>
    @endif

    @foreach (['cai', 'activo'] as $clave)
        @error($clave)
            <div class="aviso-error" role="alert">{{ $message }}</div>
        @enderror
    @endforeach

    <div class="grid gap-6 lg:grid-cols-[minmax(0,22rem)_minmax(0,1fr)] lg:items-start">
    <x-ficha-seccion titulo="Numeración autorizada" icono="numeral">
        <dl class="space-y-3">
            <x-dato etiqueta="Establecimiento-punto-tipo" mono>{{ $cai->establecimiento }}-{{ $cai->punto_emision }}-{{ $cai->tipo_documento }}</x-dato>
            <x-dato etiqueta="Rango autorizado" mono>{{ number_format($cai->rango_inicial) }} a {{ number_format($cai->rango_final) }}</x-dato>
            <x-dato etiqueta="Último número emitido" mono>{{ $cai->ultimoCorrelativo() ? $cai->numero($cai->ultimoCorrelativo()) : '' }}</x-dato>
            <x-dato etiqueta="Siguiente número" mono>{{ $cai->disponibles() > 0 ? $cai->numero(($cai->ultimoCorrelativo() ?? $cai->rango_inicial - 1) + 1) : '— (agotado)' }}</x-dato>
        </dl>
    </x-ficha-seccion>

    <x-ficha-seccion titulo="Últimas facturas" icono="documento" plano>
        @if ($facturas->isEmpty())
            <p class="p-4 text-sm text-tinta-suave sm:px-5">Este CAI todavía no tiene facturas.</p>
        @else
            <ul class="divide-y divide-linea text-sm">
                @foreach ($facturas as $factura)
                    <li class="flex min-h-11 flex-wrap items-center justify-between gap-x-4 px-4 py-2 sm:px-5">
                        <span class="font-mono">{{ $cai->numero($factura->correlativo) }}</span>
                        <span class="text-tinta-suave">{{ $factura->fecha_emision?->format('d/m/Y H:i') }}</span>
                        @if ($factura->venta)
                            <a href="{{ route('ventas.show', $factura->venta_id) }}" class="enlace">Venta #{{ $factura->venta_id }}</a>
                        @else
                            <span class="text-tinta-suave">Venta #{{ $factura->venta_id }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ficha-seccion>
    </div>

    <x-auditoria :modelo="$cai" />
@endsection
