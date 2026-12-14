@extends('layouts.app')

@section('title', 'Editar unidad de medida')

@section('content')
    <h1 class="mb-4 titulo">Editar unidad de medida</h1>

    <form method="POST" action="{{ route('unidades.update', $unidad->id) }}" class="max-w-3xl space-y-5" novalidate data-validar>
        @csrf
        @method('PUT')
        @include('unidades._form')
        <x-form-acciones boton="Guardar cambios" :cancelar="route('unidades.show', $unidad->id)" />
    </form>
@endsection
