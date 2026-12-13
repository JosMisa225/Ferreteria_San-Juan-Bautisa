@extends('layouts.app')

@section('title', 'Nueva dirección')

@section('content')
    <h1 class="mb-6 titulo">Nueva dirección de entrega</h1>

    <form method="POST" action="{{ route('direcciones.store') }}" class="space-y-6 tarjeta" novalidate>
        @csrf
        <div>
            <label for="cliente_id" class="etiqueta">Cliente <span class="text-red-600" aria-hidden="true">*</span></label>
            <x-buscador name="cliente_id" id="cliente_id" :url="route('buscar.clientes')" :elegido="app(\App\Queries\BuscadorQuery::class)->clientePorId(old('cliente_id', $clienteId))" :error="$errors->first('cliente_id')" requerido
                        placeholder="Busque por nombre, DNI o RTN" />
        </div>

        @include('direcciones._form')

        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar</button>
            <a href="{{ $clienteId ? route('clientes.show', $clienteId) : route('direcciones.index') }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
