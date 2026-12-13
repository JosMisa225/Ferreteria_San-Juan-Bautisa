@extends('layouts.app')

@section('title', 'Editar método de pago')

@section('content')
    <h1 class="mb-6 titulo">Editar método de pago</h1>

    <form method="POST" action="{{ route('metodos-pago.update', $metodo->id) }}" class="space-y-6 tarjeta" novalidate data-validar>
        @csrf
        @method('PUT')
        @include('metodos-pago._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar</button>
            <a href="{{ route('metodos-pago.show', $metodo->id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
