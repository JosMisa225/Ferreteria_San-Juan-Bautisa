@extends('layouts.app')

@section('title', 'Nueva categoría')

@section('content')
    <h1 class="mb-4 titulo">Nueva categoría</h1>

    <form method="POST" action="{{ route('categorias.store') }}" class="max-w-3xl space-y-5" novalidate data-validar>
        @csrf
        @include('categorias._form')
        <x-form-acciones boton="Guardar" :cancelar="route('categorias.index')" />
    </form>
@endsection
