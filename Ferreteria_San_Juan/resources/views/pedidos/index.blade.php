@extends('layouts.app')

@section('title', 'Pedidos')

@section('content')
    <x-encabezado titulo="Pedidos" descripcion="Encargos para entregar a domicilio o retirar en tienda.">
        @can('usar', 'pedidos.create')
            <a href="{{ route('pedidos.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nuevo pedido</a>
        @endcan
    </x-encabezado>

    @error('pedido')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="listado">
        <form method="GET" action="{{ route('pedidos.index') }}" data-list-form data-region="pedidos-region"
              class="listado-filtros grid grid-cols-2 gap-3 lg:grid-cols-4" role="search" aria-label="Buscar pedidos">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <div class="relative">
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Código, cliente, DNI, RTN, dirección o ruta" class="campo pl-9">
                </div>
            </div>
            <div>
                <label for="estado_pedido_id" class="etiqueta">Estado</label>
                <select id="estado_pedido_id" name="estado_pedido_id" class="campo">
                    <option value="">Todos</option>
                    @foreach ($estados as $estado)
                        <option value="{{ $estado->id }}" @selected(($filtros['estado_pedido_id'] ?? null) == $estado->id)>{{ $estado->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tipo_entrega_id" class="etiqueta">Entrega</label>
                <select id="tipo_entrega_id" name="tipo_entrega_id" class="campo">
                    <option value="">Todos</option>
                    @foreach ($tiposEntrega as $tipo)
                        <option value="{{ $tipo->id }}" @selected(($filtros['tipo_entrega_id'] ?? null) == $tipo->id)>{{ $tipo->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="origen" class="etiqueta">Origen</label>
                <select id="origen" name="origen" class="campo">
                    <option value="">Todos</option>
                    <option value="encargo" @selected(($filtros['origen'] ?? null) === 'encargo')>Encargo (paga al recibir)</option>
                    <option value="venta" @selected(($filtros['origen'] ?? null) === 'venta')>Entrega de una venta</option>
                </select>
            </div>
            <div>
                <label for="fecha_desde" class="etiqueta">Desde</label>
                <input id="fecha_desde" name="fecha_desde" type="date" value="{{ $filtros['fecha_desde'] ?? '' }}" class="campo">
            </div>
            <div>
                <label for="fecha_hasta" class="etiqueta">Hasta</label>
                <input id="fecha_hasta" name="fecha_hasta" type="date" value="{{ $filtros['fecha_hasta'] ?? '' }}" class="campo">
            </div>
            <div class="col-span-full flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('pedidos.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" permiso="pedidos.restore" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="listado-estado"></p>

        <div id="pedidos-region" data-list-region>
            @include('pedidos._tabla')
        </div>
    </section>
@endsection
