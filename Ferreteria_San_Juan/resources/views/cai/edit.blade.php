@extends('layouts.app')

@section('title', 'Editar CAI')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold">Editar CAI <span class="font-mono text-base text-gray-500">{{ $cai->codigo }}</span></h1>

    <form method="POST" action="{{ route('cai.update', $cai->id) }}" class="space-y-6 rounded bg-white p-6 shadow" novalidate>
        @csrf
        @method('PUT')
        @include('cai._form')
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Guardar cambios</button>
            <a href="{{ route('cai.show', $cai->id) }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Cancelar</a>
        </div>
    </form>
@endsection
