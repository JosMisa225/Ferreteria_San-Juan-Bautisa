@extends('layouts.app')

@section('title', 'Nuevo proveedor')

@section('content')
    <h1 class="mb-4 titulo">Nuevo proveedor</h1>

    <form method="POST" action="{{ route('proveedores.store') }}" class="space-y-5" novalidate>
        @csrf
        @include('proveedores._form')
        <x-form-acciones boton="Guardar" :cancelar="route('proveedores.index')" />
    </form>
@endsection
