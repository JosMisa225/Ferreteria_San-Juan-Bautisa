@extends('layouts.app')

@section('title', 'Nuevo producto')

@section('content')
    <x-encabezado titulo="Nuevo producto" descripcion="Los campos con * son obligatorios." />
    @include('productos._errores')

    <form method="POST" action="{{ route('productos.store') }}" enctype="multipart/form-data" novalidate data-validar>
        @csrf
        @include('productos._form')
        <div class="mt-5 flex flex-wrap justify-end gap-2 border-t border-linea pt-4">
            <a href="{{ route('productos.index') }}" class="btn btn-secundario">Cancelar</a>
            <button type="submit" class="btn btn-primario">Guardar producto</button>
        </div>
    </form>
@endsection
