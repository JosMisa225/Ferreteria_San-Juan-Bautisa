@extends('layouts.app')

@section('title', 'Editar empleado')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold">Editar empleado <span class="text-gray-500">{{ $empleado->persona?->nombreCompleto() }}</span></h1>

    <form method="POST" action="{{ route('empleados.update', $empleado->id) }}" class="space-y-6 rounded bg-white p-6 shadow" novalidate>
        @csrf
        @method('PUT')
        @include('empleados._form')
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Guardar cambios</button>
            <a href="{{ route('empleados.show', $empleado->id) }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Cancelar</a>
        </div>
    </form>
@endsection
