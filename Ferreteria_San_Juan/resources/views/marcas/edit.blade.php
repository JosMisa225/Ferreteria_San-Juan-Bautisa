@extends('layouts.app')

@section('title', 'Editar marca')

@section('content')
    <h1 class="mb-4 titulo">Editar marca</h1>

    <form method="POST" action="{{ route('marcas.update', $marca->id) }}" class="max-w-3xl space-y-5" novalidate data-validar>
        @csrf
        @method('PUT')
        @include('marcas._form')
        <x-form-acciones boton="Guardar cambios" :cancelar="route('marcas.show', $marca->id)" />
    </form>
@endsection
