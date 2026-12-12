@extends('layouts.app')

@section('title', 'Pedidos')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="titulo">Pedidos</h1>
        @can('usar', 'pedidos.create')
            <a href="{{ route('pedidos.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nuevo pedido</a>
        @endcan
    </div>

    @error('pedido')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="tarjeta">
        <form method="GET" action="{{ route('pedidos.index') }}" data-list-form data-region="pedidos-region"
              class="mb-2 grid grid-cols-2 gap-3 lg:grid-cols-5" role="search" aria-label="Buscar pedidos">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Código, cliente, DNI, RTN, dirección o ruta" class="campo">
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
                <label for="canal_pedido_id" class="etiqueta">Canal</label>
                <select id="canal_pedido_id" name="canal_pedido_id" class="campo">
                    <option value="">Todos</option>
                    @foreach ($canales as $canal)
                        <option value="{{ $canal->id }}" @selected(($filtros['canal_pedido_id'] ?? null) == $canal->id)>{{ $canal->nombre }}</option>
                    @endforeach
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
            <div>
                <label for="ver" class="etiqueta">Mostrar</label>
                <select id="ver" name="ver" class="campo">
                    <option value="">Activos</option>
                    <option value="eliminados" @selected(($filtros['ver'] ?? null) === 'eliminados')>Papelera</option>
                </select>
            </div>
            <div>
                <label for="per_page" class="etiqueta">Por página</label>
                <select id="per_page" name="per_page" class="campo">
                    <option value="">15</option>
                    @foreach ([10, 25, 50] as $n)
                        <option value="{{ $n }}" @selected(($filtros['per_page'] ?? null) == $n)>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-2 flex items-end gap-2 lg:col-span-5">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('pedidos.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-tinta-suave"></p>

        <div id="pedidos-region" data-list-region>
            @include('pedidos._tabla')
        </div>
    </section>
@endsection
