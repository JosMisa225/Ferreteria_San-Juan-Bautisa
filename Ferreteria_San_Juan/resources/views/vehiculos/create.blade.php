@extends('layouts.app')

@section('title', 'Nuevo vehículo')

@section('content')
    <h1 class="titulo mb-6">Nuevo vehículo</h1>

    <form method="POST" action="{{ route('vehiculos.store') }}" class="tarjeta space-y-6" novalidate>
        @csrf
        @include('vehiculos._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar</button>
            <a href="{{ route('vehiculos.index') }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
