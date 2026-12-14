@extends('layouts.app')

@section('title', 'Editar categoría')

@section('content')
    <h1 class="mb-4 titulo">Editar categoría</h1>

    <form method="POST" action="{{ route('categorias.update', $categoria->id) }}" class="max-w-3xl space-y-5" novalidate data-validar>
        @csrf
        @method('PUT')
        @include('categorias._form')
        <x-form-acciones boton="Guardar cambios" :cancelar="route('categorias.show', $categoria->id)" />
    </form>
@endsection
