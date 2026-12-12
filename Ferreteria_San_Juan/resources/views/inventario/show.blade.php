@extends('layouts.app')

@section('title', 'Movimiento #'.$movimiento->id)

@section('content')
    @error('movimiento')
        <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-red-800" role="alert">{{ $message }}</div>
    @enderror

    @php
        $signo = $movimiento->cantidadConSigno();
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Movimiento #{{ $movimiento->id }}</h1>
            <p class="mt-1 text-sm text-gray-600">{{ $movimiento->tipo?->nombre }} · {{ $movimiento->origen() }}</p>
        </div>
        @if ($movimiento->esAjusteManual())
            <div class="flex gap-2">
                <a href="{{ route('inventario.edit', $movimiento->id) }}" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Editar motivo</a>
                <form method="POST" action="{{ route('inventario.destroy', $movimiento->id) }}"
                      onsubmit="return confirm('¿Enviar este ajuste a la papelera? Su efecto en la existencia se deshará.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded border border-red-300 px-4 py-2 text-red-700 hover:bg-red-50">Eliminar</button>
                </form>
            </div>
        @endif
    </div>

    <dl class="grid gap-x-6 gap-y-3 rounded bg-white p-6 shadow sm:grid-cols-2 lg:grid-cols-3">
        <div>
            <dt class="text-sm text-gray-500">Producto</dt>
            <dd class="font-medium">
                <a href="{{ route('inventario.index', ['producto_id' => $movimiento->producto_id]) }}" class="text-blue-700 hover:underline">
                    {{ $movimiento->producto?->codigo }} · {{ $movimiento->producto?->nombre }}
                </a>
            </dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500">Cantidad</dt>
            <dd class="font-mono font-medium {{ $signo >= 0 ? 'text-green-700' : 'text-red-700' }}">
                {{ $signo >= 0 ? '+' : '−' }}{{ (float) $movimiento->cantidad }} {{ $movimiento->producto?->unidadMedida?->abreviatura }}
            </dd>
        </div>
        <div>
            <dt class="text-sm text-gray-500">Origen</dt>
            <dd class="font-medium">
                @if ($movimiento->compra_id)
                    <a href="{{ route('compras.show', $movimiento->compra_id) }}" class="text-blue-700 hover:underline">{{ $movimiento->origen() }}</a>
                @elseif ($movimiento->venta_id)
                    <a href="{{ route('ventas.show', $movimiento->venta_id) }}" class="text-blue-700 hover:underline">{{ $movimiento->origen() }}</a>
                @else
                    {{ $movimiento->origen() }}
                @endif
            </dd>
        </div>
        @foreach ([
            'Fecha' => $movimiento->fecha?->format('d/m/Y H:i'),
            'Empleado' => $movimiento->empleado?->persona?->nombreCompleto() ?? '—',
            'Observación' => $movimiento->observacion ?? '—',
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-gray-500">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <p class="mt-3 text-xs text-gray-500">
        Registrado el {{ $movimiento->created_at?->format('d/m/Y H:i') }} por usuario #{{ $movimiento->created_by }}@if ($movimiento->updated_by); última edición por usuario #{{ $movimiento->updated_by }}@endif.
    </p>

    <a href="{{ route('inventario.index') }}" class="mt-6 inline-block text-blue-700 hover:underline">← Volver al kardex</a>
@endsection
