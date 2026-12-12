@extends('layouts.app')

@section('title', 'Editar proveedor')

@section('content')
    <h1 class="mb-6 titulo">Editar proveedor <span class="text-tinta-suave">{{ $proveedor->empresa->razon_social }}</span></h1>

    <form method="POST" action="{{ route('proveedores.update', $proveedor->id) }}" class="space-y-6 tarjeta" novalidate>
        @csrf
        @method('PUT')
        @include('proveedores._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar cambios</button>
            <a href="{{ route('proveedores.show', $proveedor->id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
