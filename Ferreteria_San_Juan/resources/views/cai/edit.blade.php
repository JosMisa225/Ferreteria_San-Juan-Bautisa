@extends('layouts.app')

@section('title', 'Editar CAI')

@section('content')
    <h1 class="mb-6 titulo">Editar CAI <span class="font-mono text-base text-tinta-suave">{{ $cai->codigo }}</span></h1>

    <form method="POST" action="{{ route('cai.update', $cai->id) }}" class="space-y-6 tarjeta" novalidate data-validar>
        @csrf
        @method('PUT')
        @include('cai._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar cambios</button>
            <a href="{{ route('cai.show', $cai->id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
