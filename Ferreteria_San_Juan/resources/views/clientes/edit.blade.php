@extends('layouts.app')

@section('title', 'Editar cliente')

@php($tipo = $cliente->tipo())

@section('content')
    <h1 class="mb-1 titulo">Editar cliente</h1>
    <p class="mb-6 text-tinta-suave">{{ $cliente->nombreMostrar() }} · {{ $tipo === 'natural' ? 'Natural' : 'Jurídico' }}</p>

    <form method="POST" action="{{ route('clientes.update', $cliente->id) }}" class="space-y-5" novalidate>
        @csrf
        @method('PUT')
        @include('clientes._form')
        <x-form-acciones boton="Guardar cambios" :cancelar="route('clientes.show', $cliente->id)" />
    </form>
@endsection
