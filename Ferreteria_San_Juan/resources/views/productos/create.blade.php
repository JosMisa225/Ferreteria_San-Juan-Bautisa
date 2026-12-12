@extends('layouts.app')

@section('title', 'Nuevo producto')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold">Nuevo producto</h1>

    <form method="POST" action="{{ route('productos.store') }}" class="space-y-6 rounded bg-white p-6 shadow" novalidate>
        @csrf
        @include('productos._form')
        <p class="text-sm text-gray-500">La existencia inicia en 0 y cambia con compras, ventas y ajustes de inventario.</p>
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Guardar</button>
            <a href="{{ route('productos.index') }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Cancelar</a>
        </div>
    </form>
@endsection
