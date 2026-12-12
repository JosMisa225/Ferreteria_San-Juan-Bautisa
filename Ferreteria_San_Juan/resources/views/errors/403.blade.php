@extends('layouts.app')

@section('title', 'Sin permiso')

@section('content')
    <div class="tarjeta">
        <h1 class="titulo">No tiene permiso</h1>
        <p class="mt-2 text-tinta-suave">{{ $exception->getMessage() ?: 'No puede entrar a esta página.' }} Si lo necesita, pídalo al administrador.</p>
        <a href="{{ route('dashboard') }}" class="btn btn-primario mt-4">Volver al inicio</a>
    </div>
@endsection
