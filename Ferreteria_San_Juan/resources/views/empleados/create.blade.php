@extends('layouts.app')

@section('title', 'Nuevo empleado')

@section('content')
    <h1 class="mb-6 titulo">Nuevo empleado</h1>

    <form method="POST" action="{{ route('empleados.store') }}" class="space-y-6 tarjeta" data-form-empleado novalidate>
        @csrf
        @include('empleados._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar</button>
            <a href="{{ route('empleados.index') }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
