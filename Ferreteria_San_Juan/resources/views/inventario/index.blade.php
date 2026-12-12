@extends('layouts.app')

@section('title', 'Kardex')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="titulo">Kardex de inventario</h1>
        <a href="{{ route('inventario.create', array_filter(['producto_id' => $filtros['producto_id'] ?? null])) }}"
           class="btn btn-primario"><x-icono nombre="mas" /> Nuevo ajuste</a>
    </div>

    @error('movimiento')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="tarjeta">
        <form method="GET" action="{{ route('inventario.index') }}" data-list-form data-region="inventario-region"
              class="mb-2 grid grid-cols-2 gap-3 lg:grid-cols-6" role="search" aria-label="Buscar movimientos">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Producto (código o nombre) u observación"
                       class="campo">
            </div>
            <div class="col-span-2">
                <label for="producto_id" class="etiqueta">Producto</label>
                <select id="producto_id" name="producto_id" class="campo">
                    <option value="">Todos</option>
                    @foreach ($productos as $p)
                        <option value="{{ $p->id }}" @selected(($filtros['producto_id'] ?? null) == $p->id)>{{ $p->codigo }} · {{ $p->nombre }}</option>
                    @endforeach
                </select>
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
            <div class="col-span-2 flex items-end gap-2 lg:col-span-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('inventario.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-tinta-suave"></p>

        <div id="inventario-region" data-list-region>
            @include('inventario._tabla')
        </div>
    </section>
@endsection
