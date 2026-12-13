@extends('layouts.app')

@section('title', 'Editar categoría')

@section('content')
    <h1 class="mb-6 titulo">Editar categoría</h1>

    <form method="POST" action="{{ route('categorias.update', $categoria->id) }}" class="space-y-6 tarjeta" novalidate data-validar>
        @csrf
        @method('PUT')
        @include('categorias._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar</button>
            <a href="{{ route('categorias.show', $categoria->id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
