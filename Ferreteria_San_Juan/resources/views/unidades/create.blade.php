@extends('layouts.app')

@section('title', 'Nueva unidad de medida')

@section('content')
    <h1 class="mb-6 titulo">Nueva unidad de medida</h1>

    <form method="POST" action="{{ route('unidades.store') }}" class="space-y-6 tarjeta" novalidate data-validar>
        @csrf
        @include('unidades._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar</button>
            <a href="{{ route('unidades.index') }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
