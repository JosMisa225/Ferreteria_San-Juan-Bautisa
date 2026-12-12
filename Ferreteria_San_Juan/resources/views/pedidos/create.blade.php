@extends('layouts.app')

@section('title', $venta ? 'Programar entrega' : 'Nuevo pedido')

@section('content')
    <h1 class="titulo mb-6">
        @if ($venta) Programar entrega de la venta <span class="font-mono">#{{ $venta->id }}</span> @else Nuevo pedido @endif
    </h1>

    @error('venta_id')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('pedidos.store') }}" class="tarjeta space-y-6" data-form-venta data-form-pedido
          data-isv="{{ $isv }}" data-domicilio="{{ $tiposEntrega->firstWhere('nombre', 'Domicilio')?->id }}" novalidate>
        @csrf
        @if ($venta)
            <input type="hidden" name="venta_id" value="{{ $venta->id }}">
        @endif
        @include('pedidos._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Registrar pedido</button>
            <a href="{{ $venta ? route('ventas.show', $venta->id) : route('pedidos.index') }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
