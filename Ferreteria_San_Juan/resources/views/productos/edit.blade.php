@extends('layouts.app')

@section('title', 'Editar producto')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold">Editar producto <span class="font-mono text-gray-500">{{ $producto->codigo }}</span></h1>

    <form method="POST" action="{{ route('productos.update', $producto->id) }}" class="space-y-6 rounded bg-white p-6 shadow" novalidate>
        @csrf
        @method('PUT')
        @include('productos._form')
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Guardar cambios</button>
            <a href="{{ route('productos.show', $producto->id) }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Cancelar</a>
        </div>
    </form>
@endsection
