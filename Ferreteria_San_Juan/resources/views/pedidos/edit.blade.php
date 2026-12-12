@extends('layouts.app')

@section('title', 'Editar pedido')

@section('content')
    <h1 class="titulo mb-6">Editar pedido <span class="font-mono">{{ $pedido->codigo }}</span></h1>

    @error('pedido')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('pedidos.update', $pedido->id) }}" class="tarjeta space-y-6" data-form-venta data-form-pedido
          data-isv="{{ $isv }}" data-domicilio="{{ $tiposEntrega->firstWhere('nombre', 'Domicilio')?->id }}" novalidate>
        @csrf
        @method('PUT')
        @include('pedidos._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar cambios</button>
            <a href="{{ route('pedidos.show', $pedido->id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
