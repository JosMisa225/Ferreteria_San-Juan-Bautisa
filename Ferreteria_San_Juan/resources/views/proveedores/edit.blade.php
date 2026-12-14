@extends('layouts.app')

@section('title', 'Editar proveedor')

@section('content')
    <h1 class="mb-4 titulo">Editar proveedor <span class="text-tinta-suave">{{ $proveedor->empresa->razon_social }}</span></h1>

    <form method="POST" action="{{ route('proveedores.update', $proveedor->id) }}" class="space-y-5" novalidate>
        @csrf
        @method('PUT')
        @include('proveedores._form')
        <x-form-acciones boton="Guardar cambios" :cancelar="route('proveedores.show', $proveedor->id)" />
    </form>
@endsection
