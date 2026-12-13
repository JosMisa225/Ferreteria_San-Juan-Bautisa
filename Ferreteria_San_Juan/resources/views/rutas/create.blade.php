@extends('layouts.app')

@section('title', 'Nueva ruta')

@section('content')
    <h1 class="titulo mb-6">Nueva ruta</h1>

    <form method="POST" action="{{ route('rutas.store') }}" class="tarjeta space-y-6" data-form-ruta novalidate>
        @csrf
        @include('rutas._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Programar ruta</button>
            <a href="{{ route('rutas.index') }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
