@extends('layouts.app')

@section('title', 'Editar producto')

@section('content')
    <x-encabezado titulo="Editar producto">
        <x-slot:antes><p class="mb-1 font-mono text-sm text-tinta-suave">{{ $producto->codigo }}</p></x-slot:antes>
    </x-encabezado>
    @include('productos._errores')

    <form method="POST" action="{{ route('productos.update', $producto->id) }}" enctype="multipart/form-data" novalidate data-validar>
        @csrf
        @method('PUT')
        @include('productos._form')
        <div class="mt-5 flex flex-wrap justify-end gap-2 border-t border-linea pt-4">
            <a href="{{ route('productos.show', $producto->id) }}" class="btn btn-secundario">Cancelar</a>
            <button type="submit" class="btn btn-primario">Guardar cambios</button>
        </div>
    </form>
@endsection
