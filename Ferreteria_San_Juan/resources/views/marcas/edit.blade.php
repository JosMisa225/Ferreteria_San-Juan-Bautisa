@extends('layouts.app')

@section('title', 'Editar marca')

@section('content')
    <h1 class="mb-6 titulo">Editar marca</h1>

    <form method="POST" action="{{ route('marcas.update', $marca->id) }}" class="space-y-6 tarjeta" novalidate data-validar>
        @csrf
        @method('PUT')
        @include('marcas._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar</button>
            <a href="{{ route('marcas.show', $marca->id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
