@extends('layouts.app')

@section('title', 'Editar cliente')

@php($tipo = $cliente->tipo())

@section('content')
    <h1 class="mb-1 titulo">Editar cliente</h1>
    <p class="mb-6 text-tinta-suave">{{ $cliente->nombreMostrar() }} · {{ $tipo === 'natural' ? 'Natural' : 'Jurídico' }} (el tipo no se puede cambiar)</p>

    <form method="POST" action="{{ route('clientes.update', $cliente->id) }}" class="space-y-6 tarjeta" novalidate>
        @csrf
        @method('PUT')
        @include('clientes._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar cambios</button>
            <a href="{{ route('clientes.show', $cliente->id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
