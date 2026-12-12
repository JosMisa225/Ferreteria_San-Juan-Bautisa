@extends('layouts.app')

@section('title', 'Editar vehículo')

@section('content')
    <h1 class="titulo mb-2">Editar vehículo</h1>
    <p class="mb-6 text-sm text-tinta-suave">{{ $vehiculo->descripcion() }}</p>

    <form method="POST" action="{{ route('vehiculos.update', $vehiculo->id) }}" class="tarjeta space-y-6" novalidate>
        @csrf
        @method('PUT')
        @include('vehiculos._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar cambios</button>
            <a href="{{ route('vehiculos.show', $vehiculo->id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
