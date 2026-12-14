@extends('layouts.app')

@section('title', 'Nueva unidad de medida')

@section('content')
    <h1 class="mb-4 titulo">Nueva unidad de medida</h1>

    <form method="POST" action="{{ route('unidades.store') }}" class="max-w-3xl space-y-5" novalidate data-validar>
        @csrf
        @include('unidades._form')
        <x-form-acciones boton="Guardar" :cancelar="route('unidades.index')" />
    </form>
@endsection
