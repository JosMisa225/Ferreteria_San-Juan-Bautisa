@extends('layouts.app')

@section('title', 'Nueva ruta')

@section('content')
    <h1 class="titulo mb-4">Nueva ruta</h1>

    <form method="POST" action="{{ route('rutas.store') }}" class="space-y-5" data-form-ruta novalidate>
        @csrf
        @include('rutas._form')
        <x-form-acciones boton="Programar ruta" :cancelar="route('rutas.index')" />
    </form>
@endsection
