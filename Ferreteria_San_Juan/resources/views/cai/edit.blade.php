@extends('layouts.app')

@section('title', 'Editar CAI')

@section('content')
    <h1 class="mb-4 titulo">Editar CAI <span class="font-mono text-base text-tinta-suave">{{ $cai->codigo }}</span></h1>

    <form method="POST" action="{{ route('cai.update', $cai->id) }}" class="space-y-5" novalidate data-validar>
        @csrf
        @method('PUT')
        @include('cai._form')
        <x-form-acciones boton="Guardar cambios" :cancelar="route('cai.show', $cai->id)" />
    </form>
@endsection
