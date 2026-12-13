@extends('layouts.app')

@section('title', 'Editar ruta')

@section('content')
    <h1 class="titulo mb-6">Editar ruta <span class="font-mono">{{ $ruta->codigo }}</span></h1>

    @error('ruta')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('rutas.update', $ruta->id) }}" class="tarjeta space-y-6" data-form-ruta novalidate>
        @csrf
        @method('PUT')
        @include('rutas._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar cambios</button>
            <a href="{{ route('rutas.show', $ruta->id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
