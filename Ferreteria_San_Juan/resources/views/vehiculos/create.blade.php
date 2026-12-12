@extends('layouts.app')

@section('title', 'Nuevo vehículo')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold">Nuevo vehículo</h1>

    <form method="POST" action="{{ route('vehiculos.store') }}" class="space-y-6 rounded bg-white p-6 shadow" novalidate>
        @csrf
        @include('vehiculos._form')
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Guardar</button>
            <a href="{{ route('vehiculos.index') }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Cancelar</a>
        </div>
    </form>
@endsection
