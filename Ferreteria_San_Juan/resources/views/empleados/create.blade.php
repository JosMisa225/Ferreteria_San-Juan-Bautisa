@extends('layouts.app')

@section('title', 'Nuevo empleado')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold">Nuevo empleado</h1>

    <form method="POST" action="{{ route('empleados.store') }}" class="space-y-6 rounded bg-white p-6 shadow" novalidate>
        @csrf
        @include('empleados._form')
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Guardar</button>
            <a href="{{ route('empleados.index') }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Cancelar</a>
        </div>
    </form>
@endsection
