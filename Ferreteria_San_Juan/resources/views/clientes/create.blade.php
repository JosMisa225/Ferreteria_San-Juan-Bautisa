@extends('layouts.app')

@section('title', 'Nuevo cliente')

@php($tipo = old('tipo', request('tipo')) === 'juridico' ? 'juridico' : 'natural')

@section('content')
    <h1 class="mb-4 titulo">Nuevo cliente</h1>

    {{-- Selector de tipo con enlaces: funciona sin JavaScript. --}}
    <nav class="mb-4 flex gap-2" aria-label="Tipo de cliente">
        @foreach (['natural' => 'Natural (persona)', 'juridico' => 'Jurídico (empresa)'] as $valor => $texto)
            <a href="{{ route('clientes.create', ['tipo' => $valor]) }}" @if ($tipo === $valor) aria-current="page" @endif
               class="btn {{ $tipo === $valor ? 'bg-acero text-white' : 'btn-secundario' }}">
                {{ $texto }}
            </a>
        @endforeach
    </nav>

    <form method="POST" action="{{ route('clientes.store') }}" class="space-y-6 tarjeta" novalidate>
        @csrf
        @include('clientes._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar</button>
            <a href="{{ route('clientes.index') }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
