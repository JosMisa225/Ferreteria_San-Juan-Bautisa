@extends('layouts.app')

@section('title', 'Editar ruta')

@section('content')
    <h1 class="titulo mb-4">Editar ruta <span class="font-mono">{{ $ruta->codigo }}</span></h1>

    @error('ruta')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('rutas.update', $ruta->id) }}" class="space-y-5" data-form-ruta novalidate>
        @csrf
        @method('PUT')
        @include('rutas._form')
        <x-form-acciones boton="Guardar cambios" :cancelar="route('rutas.show', $ruta->id)" />
    </form>
@endsection
