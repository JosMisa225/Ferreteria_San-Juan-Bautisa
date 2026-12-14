@extends('layouts.app')

@section('title', 'Nuevo CAI')

@section('content')
    <h1 class="mb-4 titulo">Nuevo CAI</h1>

    <form method="POST" action="{{ route('cai.store') }}" class="space-y-5" novalidate data-validar>
        @csrf
        @include('cai._form')
        <x-form-acciones boton="Guardar" :cancelar="route('cai.index')" />
    </form>
@endsection
