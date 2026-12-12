@extends('layouts.app')

@section('title', 'Editar dirección')

@section('content')
    <h1 class="mb-2 titulo">Editar dirección</h1>
    <p class="mb-6 text-sm text-tinta-suave">Cliente: {{ $direccion->cliente?->nombreMostrar() }}</p>

    <form method="POST" action="{{ route('direcciones.update', $direccion->id) }}" class="space-y-6 tarjeta" novalidate>
        @csrf
        @method('PUT')
        @include('direcciones._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar cambios</button>
            <a href="{{ route('clientes.show', $direccion->cliente_id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
