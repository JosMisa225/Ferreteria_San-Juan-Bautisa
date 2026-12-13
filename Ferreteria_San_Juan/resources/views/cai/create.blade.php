@extends('layouts.app')

@section('title', 'Nuevo CAI')

@section('content')
    <h1 class="mb-6 titulo">Nuevo CAI</h1>

    <form method="POST" action="{{ route('cai.store') }}" class="space-y-6 tarjeta" novalidate data-validar>
        @csrf
        @include('cai._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar</button>
            <a href="{{ route('cai.index') }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
