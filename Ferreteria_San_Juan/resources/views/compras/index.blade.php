@extends('layouts.app')

@section('title', 'Compras')

@section('content')
    <x-encabezado titulo="Compras" descripcion="Entradas de mercadería de los proveedores.">
        @can('usar', 'compras.create')
            <a href="{{ route('compras.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nueva compra</a>
        @endcan
    </x-encabezado>

    @error('compra')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="listado">
        <form method="GET" action="{{ route('compras.index') }}" data-list-form data-region="compras-region"
              class="listado-filtros grid grid-cols-2 gap-3 lg:grid-cols-6" role="search" aria-label="Buscar compras">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <div class="relative">
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="N.º de compra o factura, proveedor, producto"
                       class="campo pl-9">
                </div>
            </div>
            <div class="col-span-2">
                <label for="proveedor_id" class="etiqueta">Proveedor</label>
                <x-buscador name="proveedor_id" id="proveedor_id" :url="route('buscar.proveedores')" :elegido="app(\App\Queries\BuscadorQuery::class)->proveedorPorId($filtros['proveedor_id'] ?? null)"
                            placeholder="Todos (busque uno)" />
            </div>
            <div>
                <label for="fecha_desde" class="etiqueta">Desde</label>
                <input id="fecha_desde" name="fecha_desde" type="date" value="{{ $filtros['fecha_desde'] ?? '' }}"
                       class="campo">
            </div>
            <div>
                <label for="fecha_hasta" class="etiqueta">Hasta</label>
                <input id="fecha_hasta" name="fecha_hasta" type="date" value="{{ $filtros['fecha_hasta'] ?? '' }}"
                       class="campo">
            </div>
            <div class="col-span-full flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('compras.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" permiso="compras.restore" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="listado-estado"></p>

        <div id="compras-region" data-list-region>
            @include('compras._tabla')
        </div>
    </section>
@endsection
