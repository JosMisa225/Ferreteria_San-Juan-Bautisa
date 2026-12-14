@extends('layouts.app')

@section('title', 'Nueva marca')

@section('content')
    <h1 class="mb-4 titulo">Nueva marca</h1>

    <form method="POST" action="{{ route('marcas.store') }}" class="max-w-3xl space-y-5" novalidate data-validar>
        @csrf
        @include('marcas._form')
        <x-form-acciones boton="Guardar" :cancelar="route('marcas.index')" />
    </form>
@endsection
