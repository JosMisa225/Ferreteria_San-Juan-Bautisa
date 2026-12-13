@extends('layouts.app')

@section('title', 'Editar producto')

@section('content')
    <h1 class="mb-6 titulo">Editar producto <span class="font-mono text-tinta-suave">{{ $producto->codigo }}</span></h1>

    <form method="POST" action="{{ route('productos.update', $producto->id) }}" class="space-y-6 tarjeta" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        @include('productos._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar cambios</button>
            <a href="{{ route('productos.show', $producto->id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
