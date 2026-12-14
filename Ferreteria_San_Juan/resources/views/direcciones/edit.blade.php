@extends('layouts.app')

@section('title', 'Editar dirección')

@section('content')
    <h1 class="mb-1 titulo">Editar dirección</h1>
    <p class="mb-4 text-sm text-tinta-suave">Cliente: {{ $direccion->cliente?->nombreMostrar() }}</p>

    <form method="POST" action="{{ route('direcciones.update', $direccion->id) }}" class="max-w-4xl space-y-5" novalidate>
        @csrf
        @method('PUT')
        <x-seccion titulo="Dirección de entrega" icono="ubicacion">
        @include('direcciones._form')
        </x-seccion>
        <x-form-acciones boton="Guardar cambios" :cancelar="route('clientes.show', $direccion->cliente_id)" />
    </form>
@endsection
