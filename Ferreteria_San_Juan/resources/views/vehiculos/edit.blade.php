@extends('layouts.app')

@section('title', 'Editar vehículo')

@section('content')
    <h1 class="titulo mb-1">Editar vehículo</h1>
    <p class="mb-4 text-sm text-tinta-suave">{{ $vehiculo->descripcion() }}</p>

    <form method="POST" action="{{ route('vehiculos.update', $vehiculo->id) }}" class="space-y-5" novalidate>
        @csrf
        @method('PUT')
        @include('vehiculos._form')
        <x-form-acciones boton="Guardar cambios" :cancelar="route('vehiculos.show', $vehiculo->id)" />
    </form>
@endsection
