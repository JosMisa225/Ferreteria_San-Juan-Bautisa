@extends('layouts.app')

@section('title', 'Editar dirección')

@section('content')
    <h1 class="mb-2 text-2xl font-semibold">Editar dirección</h1>
    <p class="mb-6 text-sm text-gray-600">Cliente: {{ $direccion->cliente?->nombreMostrar() }}</p>

    <form method="POST" action="{{ route('direcciones.update', $direccion->id) }}" class="space-y-6 rounded bg-white p-6 shadow" novalidate>
        @csrf
        @method('PUT')
        @include('direcciones._form')
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Guardar cambios</button>
            <a href="{{ route('clientes.show', $direccion->cliente_id) }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Cancelar</a>
        </div>
    </form>
@endsection
