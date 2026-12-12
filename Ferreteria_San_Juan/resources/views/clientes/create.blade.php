@extends('layouts.app')

@section('title', 'Nuevo cliente')

@php($tipo = old('tipo', request('tipo')) === 'juridico' ? 'juridico' : 'natural')

@section('content')
    <h1 class="mb-4 text-2xl font-semibold">Nuevo cliente</h1>

    {{-- Selector de tipo con enlaces: funciona sin JavaScript. --}}
    <nav class="mb-4 flex gap-2" aria-label="Tipo de cliente">
        @foreach (['natural' => 'Natural (persona)', 'juridico' => 'Jurídico (empresa)'] as $valor => $texto)
            <a href="{{ route('clientes.create', ['tipo' => $valor]) }}" @if ($tipo === $valor) aria-current="page" @endif
               class="rounded px-4 py-2 {{ $tipo === $valor ? 'bg-gray-800 text-white' : 'border border-gray-300 bg-white hover:bg-gray-50' }}">
                {{ $texto }}
            </a>
        @endforeach
    </nav>

    <form method="POST" action="{{ route('clientes.store') }}" class="space-y-6 rounded bg-white p-6 shadow" novalidate>
        @csrf
        @include('clientes._form')
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Guardar</button>
            <a href="{{ route('clientes.index') }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Cancelar</a>
        </div>
    </form>
@endsection
