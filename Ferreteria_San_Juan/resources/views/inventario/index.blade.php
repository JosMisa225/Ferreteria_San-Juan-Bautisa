@extends('layouts.app')

@section('title', 'Kardex')

@section('content')
    <x-encabezado titulo="Kardex de inventario" descripcion="Entradas, salidas y ajustes de existencia de cada producto.">
        @can('usar', 'inventario.create')
            <a href="{{ route('inventario.create', array_filter(['producto_id' => $filtros['producto_id'] ?? null])) }}"
               class="btn btn-primario"><x-icono nombre="mas" /> Nuevo ajuste</a>
        @endcan
    </x-encabezado>

    @error('movimiento')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="listado">
        <form method="GET" action="{{ route('inventario.index') }}" data-list-form data-region="inventario-region"
              class="listado-filtros grid grid-cols-2 gap-3 lg:grid-cols-4" role="search" aria-label="Buscar movimientos">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <div class="relative">
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Producto (código o nombre) u observación"
                       class="campo pl-9">
                </div>
            </div>
            <div class="col-span-2">
                <label for="producto_id" class="etiqueta">Producto</label>
                <x-buscador name="producto_id" id="producto_id" :url="route('buscar.productos')" :elegido="app(\App\Queries\BuscadorQuery::class)->productosDeLineas([['producto_id' => $filtros['producto_id'] ?? null]])->first()"
                            placeholder="Todos (busque uno)" />
            </div>
            <div>
                <label for="tipo_movimiento_id" class="etiqueta">Tipo</label>
                <select id="tipo_movimiento_id" name="tipo_movimiento_id" class="campo">
                    <option value="">Todos</option>
                    @foreach ($tipos as $tipo)
                        <option value="{{ $tipo->id }}" @selected(($filtros['tipo_movimiento_id'] ?? null) == $tipo->id)>{{ $tipo->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="origen" class="etiqueta">Origen</label>
                <select id="origen" name="origen" class="campo">
                    <option value="">Todos</option>
                    @foreach (['compra' => 'Compras', 'venta' => 'Ventas', 'pedido' => 'Pedidos', 'ajuste' => 'Ajustes manuales'] as $valor => $texto)
                        <option value="{{ $valor }}" @selected(($filtros['origen'] ?? null) === $valor)>{{ $texto }}</option>
                    @endforeach
                </select>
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
                <a href="{{ route('inventario.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" permiso="inventario.restore" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="listado-estado"></p>

        <div id="inventario-region" data-list-region>
            @include('inventario._tabla')
        </div>
    </section>
@endsection
