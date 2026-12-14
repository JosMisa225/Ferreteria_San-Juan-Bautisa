@extends('layouts.app')

@section('title', 'Nueva cotización')

@section('content')
    <h1 class="mb-4 titulo">Nueva cotización</h1>

    @error('cotizacion')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('cotizaciones.store') }}" data-form-cotizacion data-isv="{{ config('ferreteria.isv') }}" novalidate>
        @csrf
        @include('cotizaciones._form', ['boton' => 'Guardar cotización', 'cancelar' => route('cotizaciones.index')])
    </form>
@endsection
