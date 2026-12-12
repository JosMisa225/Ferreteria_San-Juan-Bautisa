@extends('layouts.app')

@section('title', 'Editar vehículo')

@section('content')
    <h1 class="mb-2 text-2xl font-semibold">Editar vehículo</h1>
    <p class="mb-6 text-sm text-gray-600">{{ $vehiculo->descripcion() }}</p>

    <form method="POST" action="{{ route('vehiculos.update', $vehiculo->id) }}" class="space-y-6 rounded bg-white p-6 shadow" novalidate>
        @csrf
        @method('PUT')
        @include('vehiculos._form')
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Guardar cambios</button>
            <a href="{{ route('vehiculos.show', $vehiculo->id) }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Cancelar</a>
        </div>
    </form>
@endsection
