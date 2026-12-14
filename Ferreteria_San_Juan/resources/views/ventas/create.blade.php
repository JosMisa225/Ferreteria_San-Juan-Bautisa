{{--
    Punto de venta: catálogo a la izquierda y la venta a la derecha, con el
    total, el cobro y «Registrar venta» siempre a la vista (x-espacio-comercial).
--}}
@extends('layouts.app')

@section('title', 'Nueva venta')

@section('content')
    @php
        // Una fila vacía al final para seguir agregando (las vacías se ignoran).
        $filas = [...array_values(old('detalles', [])), []];
        $elegidos = app(\App\Queries\BuscadorQuery::class)->productosDeLineas($filas);
    @endphp

    <h1 class="mb-4 titulo">Nueva venta</h1>

    <form method="POST" action="{{ route('ventas.store') }}" data-form-venta data-isv="{{ $isv }}" novalidate>
        @csrf
        <x-espacio-comercial titulo="Venta actual">
            <x-slot:catalogo>@include('ventas._catalogo')</x-slot:catalogo>

            <div class="mb-4">
                <label for="cliente_id" class="etiqueta">Cliente</label>
                <x-buscador name="cliente_id" id="cliente_id" :url="route('buscar.clientes')" :elegido="app(\App\Queries\BuscadorQuery::class)->clientePorId(old('cliente_id'))" :error="$errors->first('cliente_id')"
                            placeholder="Consumidor final (o busque nombre, DNI, RTN)" />
                @can('usar', 'clientes.store')
                    <button type="button" data-nuevo-cliente="cliente_id" class="enlace inline-flex min-h-9 items-center gap-1 text-sm"><x-icono nombre="mas" class="size-4!" /> Nuevo cliente</button>
                @endcan
            </div>

            @include('ventas._lineas', ['fila' => 'ventas._linea'])

            <x-slot:pie>
                <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_minmax(0,15rem)] xl:grid-cols-1 2xl:grid-cols-[minmax(0,1fr)_minmax(0,15rem)]">
                    <fieldset class="order-2 md:order-1 xl:order-2 2xl:order-1">
                        <legend class="sr-only">Cobro</legend>
                        @include('ventas._pago', ['venta' => null])
                    </fieldset>
                    <div class="order-1 md:order-2 xl:order-1 2xl:order-2">
                        <x-resumen-documento :isv="$isv" />
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primario flex-1">Registrar venta</button>
                    <a href="{{ route('ventas.index') }}" class="btn btn-secundario">Cancelar</a>
                </div>
            </x-slot:pie>
        </x-espacio-comercial>
    </form>

    @include('clientes._dialogo')
@endsection
