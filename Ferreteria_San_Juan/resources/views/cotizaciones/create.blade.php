@extends('layouts.app')

@section('title', 'Nueva cotización')

@section('content')
    <h1 class="mb-6 titulo">Nueva cotización</h1>

    @error('cotizacion')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('cotizaciones.store') }}" class="space-y-6 tarjeta" data-form-cotizacion data-isv="{{ config('ferreteria.isv') }}" novalidate>
        @csrf

        @include('cotizaciones._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar</button>
            <a href="{{ route('cotizaciones.index') }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
