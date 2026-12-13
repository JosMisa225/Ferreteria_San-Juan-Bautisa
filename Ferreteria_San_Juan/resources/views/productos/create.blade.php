@extends('layouts.app')

@section('title', 'Nuevo producto')

@section('content')
    <h1 class="mb-6 titulo">Nuevo producto</h1>

    <form method="POST" action="{{ route('productos.store') }}" class="space-y-6 tarjeta" enctype="multipart/form-data" novalidate>
        @csrf
        @include('productos._form')
        <p class="text-sm text-tinta-suave">La existencia inicia en 0 y cambia con compras, ventas y ajustes de inventario.</p>
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar</button>
            <a href="{{ route('productos.index') }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
