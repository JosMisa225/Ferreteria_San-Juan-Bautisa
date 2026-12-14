@extends('layouts.app')

@section('title', 'Nueva dirección')

@section('content')
    <h1 class="mb-4 titulo">Nueva dirección de entrega</h1>

    <form method="POST" action="{{ route('direcciones.store') }}" class="max-w-4xl space-y-5" novalidate>
        @csrf
        <x-seccion titulo="Dirección de entrega" icono="ubicacion" descripcion="A dónde se llevan los pedidos de este cliente.">
        <div class="mb-4">
            <label for="cliente_id" class="etiqueta">Cliente <span class="text-red-600" aria-hidden="true">*</span></label>
            <x-buscador name="cliente_id" id="cliente_id" :url="route('buscar.clientes')" :elegido="app(\App\Queries\BuscadorQuery::class)->clientePorId(old('cliente_id', $clienteId))" :error="$errors->first('cliente_id')" requerido
                        placeholder="Busque por nombre, DNI o RTN" />
        </div>

        @include('direcciones._form')
        </x-seccion>

        <x-form-acciones boton="Guardar" :cancelar="$clienteId ? route('clientes.show', $clienteId) : route('clientes.index')" />
    </form>
@endsection
