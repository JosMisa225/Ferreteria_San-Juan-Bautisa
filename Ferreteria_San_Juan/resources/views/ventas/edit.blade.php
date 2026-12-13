@extends('layouts.app')

@section('title', 'Editar venta')

@section('content')
    <h1 class="mb-2 titulo">Editar venta <span class="font-mono text-tinta-suave">#{{ $venta->id }}</span></h1>
    <p class="mb-6 text-sm text-tinta-suave">Los productos y montos de una venta no se modifican; si hay un error, anúlela y registre otra. Aquí solo se corrige el cobro. Total: <span class="font-mono font-medium text-tinta">L {{ number_format($venta->total, 2) }}</span>.</p>

    <form method="POST" action="{{ route('ventas.update', $venta->id) }}" class="max-w-xl space-y-6 tarjeta" novalidate>
        @csrf
        @method('PUT')
        @include('ventas._pago', ['venta' => $venta, 'total' => (float) $venta->total])
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar cambios</button>
            <a href="{{ route('ventas.show', $venta->id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
