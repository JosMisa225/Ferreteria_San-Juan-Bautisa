@extends('layouts.app')

@section('title', 'Editar cotización')

@section('content')
    <h1 class="mb-4 titulo">Editar cotización <span class="font-mono text-tinta-suave">{{ $cotizacion->codigo }}</span></h1>

    @error('cotizacion')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('cotizaciones.update', $cotizacion->id) }}" data-form-cotizacion data-isv="{{ config('ferreteria.isv') }}" novalidate>
        @csrf
        @method('PUT')
        @include('cotizaciones._form', ['boton' => 'Guardar cambios', 'cancelar' => route('cotizaciones.show', $cotizacion->id)])
    </form>
@endsection
