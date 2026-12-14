@extends('layouts.app')

@section('title', $venta ? 'Programar entrega' : 'Nuevo pedido')

@section('content')
    <h1 class="titulo mb-4">
        @if ($venta) Programar entrega de la venta <span class="font-mono">#{{ $venta->id }}</span> @else Nuevo pedido @endif
    </h1>

    @error('venta_id')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('pedidos.store') }}" data-form-venta data-form-pedido
          data-isv="{{ $isv }}" data-domicilio="{{ $tiposEntrega->firstWhere('nombre', 'Domicilio')?->id }}" novalidate>
        @csrf
        @if ($venta)
            <input type="hidden" name="venta_id" value="{{ $venta->id }}">
        @endif
        @include('pedidos._form', ['boton' => 'Registrar pedido', 'cancelar' => $venta ? route('ventas.show', $venta->id) : route('pedidos.index')])
    </form>
@endsection
