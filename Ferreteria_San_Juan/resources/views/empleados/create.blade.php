@extends('layouts.app')

@section('title', 'Nuevo empleado')

@section('content')
    <h1 class="mb-4 titulo">Nuevo empleado</h1>

    <form method="POST" action="{{ route('empleados.store') }}" data-form-empleado novalidate>
        @csrf
        @include('empleados._form')
        <div class="mt-5 flex flex-wrap justify-end gap-2 rounded-xl border border-linea bg-superficie p-3 shadow-superficie">
            <button type="submit" class="btn btn-primario order-2">Guardar</button>
            <a href="{{ route('empleados.index') }}" class="btn btn-secundario order-1">Cancelar</a>
        </div>
    </form>
@endsection
