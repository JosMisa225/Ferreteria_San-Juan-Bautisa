@extends('layouts.app')

@section('title', 'Nuevo método de pago')

@section('content')
    <h1 class="mb-4 titulo">Nuevo método de pago</h1>

    <form method="POST" action="{{ route('metodos-pago.store') }}" class="max-w-3xl space-y-5" novalidate data-validar>
        @csrf
        @include('metodos-pago._form')
        <x-form-acciones boton="Guardar" :cancelar="route('metodos-pago.index')" />
    </form>
@endsection
