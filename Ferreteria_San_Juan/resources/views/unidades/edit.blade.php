@extends('layouts.app')

@section('title', 'Editar unidad de medida')

@section('content')
    <h1 class="mb-6 titulo">Editar unidad de medida</h1>

    <form method="POST" action="{{ route('unidades.update', $unidad->id) }}" class="space-y-6 tarjeta" novalidate data-validar>
        @csrf
        @method('PUT')
        @include('unidades._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar</button>
            <a href="{{ route('unidades.show', $unidad->id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
