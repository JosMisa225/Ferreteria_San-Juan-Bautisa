@extends('layouts.app')

@section('title', 'Movimiento #'.$movimiento->id)

@section('content')
    @error('movimiento')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    @php
        $signo = $movimiento->cantidadConSigno();
    @endphp

    <x-ficha titulo="Movimiento #{{ $movimiento->id }}" icono="movimiento" :volver="route('inventario.index')">
        <x-slot:estado>
            <span class="insignia bg-slate-100 text-slate-700">{{ $movimiento->tipo?->nombre }}</span>
        </x-slot:estado>
        <x-slot:meta>{{ $movimiento->producto?->codigo }} · {{ $movimiento->producto?->nombre }}</x-slot:meta>
        @if ($movimiento->esAjusteManual())
            <x-slot:acciones>
                @can('usar', 'inventario.edit')
                    <a href="{{ route('inventario.edit', $movimiento->id) }}" class="btn btn-primario"><x-icono nombre="lapiz" class="size-4" /> Editar motivo</a>
                @endcan
                @can('usar', 'inventario.destroy')
                    <form method="POST" action="{{ route('inventario.destroy', $movimiento->id) }}"
                          onsubmit="return confirm('¿Enviar este ajuste a la papelera? Su efecto en la existencia se deshará.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-secundario text-red-700 hover:bg-red-50"><x-icono nombre="papelera" class="size-4" /> Eliminar</button>
                    </form>
                @endcan
            </x-slot:acciones>
        @endif
        <x-slot:cifras>
            <x-ficha-cifra etiqueta="Cantidad" destacado mono><span class="{{ $signo >= 0 ? 'text-green-700' : 'text-red-700' }}">{{ $signo >= 0 ? '+' : '−' }}{{ (float) $movimiento->cantidad }} {{ $movimiento->producto?->unidadMedida?->abreviatura }}</span></x-ficha-cifra>
            <x-ficha-cifra etiqueta="Fecha">{{ $movimiento->fecha?->format('d/m/Y H:i') }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Origen">{{ $movimiento->origen() }}</x-ficha-cifra>
        </x-slot:cifras>
    </x-ficha>

    <dl class="grid gap-x-6 gap-y-3 tarjeta sm:grid-cols-2 lg:grid-cols-3">
        <div>
            <dt class="text-sm text-tinta-suave">Producto</dt>
            <dd class="font-medium">
                <a href="{{ route('inventario.index', ['producto_id' => $movimiento->producto_id]) }}" class="enlace">
                    {{ $movimiento->producto?->codigo }} · {{ $movimiento->producto?->nombre }}
                </a>
            </dd>
        </div>
        <div>
            <dt class="text-sm text-tinta-suave">Cantidad</dt>
            <dd class="font-mono font-medium {{ $signo >= 0 ? 'text-green-700' : 'text-red-700' }}">
                {{ $signo >= 0 ? '+' : '−' }}{{ (float) $movimiento->cantidad }} {{ $movimiento->producto?->unidadMedida?->abreviatura }}
            </dd>
        </div>
        <div>
            <dt class="text-sm text-tinta-suave">Origen</dt>
            <dd class="font-medium">
                @if ($movimiento->compra_id && auth()->user()->can('usar', 'compras.show'))
                    <a href="{{ route('compras.show', $movimiento->compra_id) }}" class="enlace">{{ $movimiento->origen() }}</a>
                @elseif ($movimiento->venta_id && auth()->user()->can('usar', 'ventas.show'))
                    <a href="{{ route('ventas.show', $movimiento->venta_id) }}" class="enlace">{{ $movimiento->origen() }}</a>
                @elseif ($movimiento->pedido_id && auth()->user()->can('usar', 'pedidos.show'))
                    <a href="{{ route('pedidos.show', $movimiento->pedido_id) }}" class="enlace">{{ $movimiento->origen() }}</a>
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
                <dt class="text-sm text-tinta-suave">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <x-auditoria :modelo="$movimiento" />
@endsection
