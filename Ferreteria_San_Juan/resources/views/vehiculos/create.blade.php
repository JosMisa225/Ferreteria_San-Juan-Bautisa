@extends('layouts.app')

@section('title', 'Nuevo vehículo')

@section('content')
    <h1 class="titulo mb-4">Nuevo vehículo</h1>

    <form method="POST" action="{{ route('vehiculos.store') }}" class="space-y-5" novalidate>
        @csrf
        @include('vehiculos._form')
        <x-form-acciones boton="Guardar" :cancelar="route('vehiculos.index')" />
    </form>
@endsection
