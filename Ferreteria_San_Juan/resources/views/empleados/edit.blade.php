@extends('layouts.app')

@section('title', 'Editar empleado')

@section('content')
    <h1 class="mb-4 titulo">Editar empleado <span class="text-tinta-suave">{{ $empleado->persona?->nombreCompleto() }}</span></h1>

    <form method="POST" action="{{ route('empleados.update', $empleado->id) }}" data-form-empleado data-tiene-cuenta="{{ $empleado->usuario ? 1 : 0 }}" novalidate>
        @csrf
        @method('PUT')
        @include('empleados._form')
        <div class="mt-5 flex flex-wrap justify-end gap-2 rounded-xl border border-linea bg-superficie p-3 shadow-superficie">
            <button type="submit" class="btn btn-primario order-2">Guardar cambios</button>
            <a href="{{ route('empleados.show', $empleado->id) }}" class="btn btn-secundario order-1">Cancelar</a>
        </div>
    </form>
@endsection
