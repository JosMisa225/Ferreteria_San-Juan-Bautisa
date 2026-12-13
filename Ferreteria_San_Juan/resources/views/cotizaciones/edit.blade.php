@extends('layouts.app')

@section('title', 'Editar cotización')

@section('content')
    <h1 class="mb-6 titulo">Editar cotización <span class="font-mono text-tinta-suave">{{ $cotizacion->codigo }}</span></h1>

    @error('cotizacion')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('cotizaciones.update', $cotizacion->id) }}" class="space-y-6 tarjeta" data-form-cotizacion data-isv="{{ config('ferreteria.isv') }}" novalidate>
        @csrf
        @method('PUT')
        @include('cotizaciones._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar cambios</button>
            <a href="{{ route('cotizaciones.show', $cotizacion->id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
