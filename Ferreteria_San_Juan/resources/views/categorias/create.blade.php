@extends('layouts.app')

@section('title', 'Nueva categoría')

@section('content')
    <h1 class="mb-6 titulo">Nueva categoría</h1>

    <form method="POST" action="{{ route('categorias.store') }}" class="space-y-6 tarjeta" novalidate data-validar>
        @csrf
        @include('categorias._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar</button>
            <a href="{{ route('categorias.index') }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
