@extends('layouts.app')

@section('title', 'Nuevo proveedor')

@section('content')
    <h1 class="mb-6 titulo">Nuevo proveedor</h1>

    <form method="POST" action="{{ route('proveedores.store') }}" class="space-y-6 tarjeta" novalidate>
        @csrf
        @include('proveedores._form')
        <p class="text-sm text-tinta-suave">Los contactos se agregan después, desde el detalle del proveedor.</p>
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar</button>
            <a href="{{ route('proveedores.index') }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
