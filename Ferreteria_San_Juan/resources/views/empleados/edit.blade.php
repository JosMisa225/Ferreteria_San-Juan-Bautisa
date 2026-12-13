@extends('layouts.app')

@section('title', 'Editar empleado')

@section('content')
    <h1 class="mb-6 titulo">Editar empleado <span class="text-tinta-suave">{{ $empleado->persona?->nombreCompleto() }}</span></h1>

    <form method="POST" action="{{ route('empleados.update', $empleado->id) }}" class="space-y-6 tarjeta" data-form-empleado data-tiene-cuenta="{{ $empleado->usuario ? 1 : 0 }}" novalidate>
        @csrf
        @method('PUT')
        @include('empleados._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar cambios</button>
            <a href="{{ route('empleados.show', $empleado->id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
