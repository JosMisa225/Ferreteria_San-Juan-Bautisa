@extends('layouts.app')

@section('title', 'Nuevo método de pago')

@section('content')
    <h1 class="mb-6 titulo">Nuevo método de pago</h1>

    <form method="POST" action="{{ route('metodos-pago.store') }}" class="space-y-6 tarjeta" novalidate data-validar>
        @csrf
        @include('metodos-pago._form')
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar</button>
            <a href="{{ route('metodos-pago.index') }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
