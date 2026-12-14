@extends('layouts.app')

@section('title', 'Editar método de pago')

@section('content')
    <h1 class="mb-4 titulo">Editar método de pago</h1>

    <form method="POST" action="{{ route('metodos-pago.update', $metodo->id) }}" class="max-w-3xl space-y-5" novalidate data-validar>
        @csrf
        @method('PUT')
        @include('metodos-pago._form')
        <x-form-acciones boton="Guardar cambios" :cancelar="route('metodos-pago.show', $metodo->id)" />
    </form>
@endsection
