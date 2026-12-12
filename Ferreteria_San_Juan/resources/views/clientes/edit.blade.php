@extends('layouts.app')

@section('title', 'Editar cliente')

@php($tipo = $cliente->tipo())

@section('content')
    <h1 class="mb-1 text-2xl font-semibold">Editar cliente</h1>
    <p class="mb-6 text-gray-600">{{ $cliente->nombreMostrar() }} · {{ $tipo === 'natural' ? 'Natural' : 'Jurídico' }} (el tipo no se puede cambiar)</p>

    <form method="POST" action="{{ route('clientes.update', $cliente->id) }}" class="space-y-6 rounded bg-white p-6 shadow" novalidate>
        @csrf
        @method('PUT')
        @include('clientes._form')
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Guardar cambios</button>
            <a href="{{ route('clientes.show', $cliente->id) }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Cancelar</a>
        </div>
    </form>
@endsection
