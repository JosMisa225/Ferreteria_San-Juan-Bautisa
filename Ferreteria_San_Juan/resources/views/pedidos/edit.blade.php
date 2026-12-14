@extends('layouts.app')

@section('title', 'Editar pedido')

@section('content')
    <h1 class="titulo mb-4">Editar pedido <span class="font-mono">{{ $pedido->codigo }}</span></h1>

    @error('pedido')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('pedidos.update', $pedido->id) }}" data-form-venta data-form-pedido
          data-isv="{{ $isv }}" data-domicilio="{{ $tiposEntrega->firstWhere('nombre', 'Domicilio')?->id }}" novalidate>
        @csrf
        @method('PUT')
        @include('pedidos._form', ['boton' => 'Guardar cambios', 'cancelar' => route('pedidos.show', $pedido->id)])
    </form>
@endsection
