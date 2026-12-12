@extends('layouts.app')

@section('title', 'Nueva cotización')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold">Nueva cotización</h1>

    @error('cotizacion')
        <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-red-800" role="alert">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('cotizaciones.store') }}" class="space-y-6 rounded bg-white p-6 shadow" data-form-cotizacion novalidate>
        @csrf

        @include('cotizaciones._form')
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Guardar</button>
            <a href="{{ route('cotizaciones.index') }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Cancelar</a>
        </div>
    </form>
@endsection
