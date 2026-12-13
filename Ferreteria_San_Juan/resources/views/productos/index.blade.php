@extends('layouts.app')

@section('title', 'Productos')

@section('content')
    <x-encabezado titulo="Productos" descripcion="Catálogo, precios y existencias de la ferretería.">
        @can('usar', 'productos.create')
            <a href="{{ route('productos.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nuevo producto</a>
        @endcan
    </x-encabezado>

    @error('producto')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    {{-- Cifras de los productos activos; cada una abre el listado con su filtro. --}}
    <ul class="mb-5 grid gap-3 sm:grid-cols-3" aria-label="Indicadores de productos">
        <li><x-indicador titulo="Productos registrados" :valor="number_format($indicadores['registrados'])" icono="producto"
                         detalle="Activos en el catálogo" :enlace="route('productos.index')" /></li>
        <li><x-indicador titulo="Stock bajo" :valor="number_format($indicadores['bajo_minimo'])" icono="baja"
                         :tono="$indicadores['bajo_minimo'] ? 'atencion' : 'neutral'"
                         detalle="En o bajo la existencia mínima" :enlace="route('productos.index', ['stock' => 'bajo'])" /></li>
        <li><x-indicador titulo="Sin existencias" :valor="number_format($indicadores['agotados'])" icono="agotado"
                         :tono="$indicadores['agotados'] ? 'peligro' : 'neutral'"
                         detalle="Existencia en cero" :enlace="route('productos.index', ['stock' => 'agotado'])" /></li>
    </ul>

    <section class="rounded-xl border border-linea bg-superficie" aria-label="Listado de productos">
        {{-- Funciona sin JavaScript (GET normal); con JS se actualiza solo la tabla. --}}
        <form method="GET" action="{{ route('productos.index') }}" data-list-form data-region="productos-region"
              class="grid grid-cols-2 gap-3 border-b border-linea p-4 lg:grid-cols-[minmax(0,2fr)_repeat(3,minmax(0,1fr))]" role="search" aria-label="Buscar productos">
            <div class="col-span-2 lg:col-span-1">
                <label for="q" class="etiqueta">Buscar</label>
                <div class="relative">
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                           placeholder="Código, nombre, modelo o marca" class="campo pl-9">
                </div>
            </div>
            <div>
                <label for="categoria_id" class="etiqueta">Categoría</label>
                <select id="categoria_id" name="categoria_id" class="campo">
                    <option value="">Todas</option>
                    @foreach ($categorias as $categoria)
                        <option value="{{ $categoria->id }}" @selected(($filtros['categoria_id'] ?? null) == $categoria->id)>{{ $categoria->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="estado_producto_id" class="etiqueta">Estado</label>
                <select id="estado_producto_id" name="estado_producto_id" class="campo">
                    <option value="">Todos</option>
                    @foreach ($estados as $estado)
                        <option value="{{ $estado->id }}" @selected(($filtros['estado_producto_id'] ?? null) == $estado->id)>{{ $estado->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-2 sm:col-span-1">
                <label for="stock" class="etiqueta">Existencia</label>
                <select id="stock" name="stock" class="campo">
                    <option value="">Todas</option>
                    <option value="bajo" @selected(($filtros['stock'] ?? null) === 'bajo')>En o bajo el mínimo</option>
                    <option value="agotado" @selected(($filtros['stock'] ?? null) === 'agotado')>Sin existencias</option>
                </select>
            </div>
            <div class="col-span-full flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('productos.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" />
            </div>
        </form>

        {{-- Estado para lectores de pantalla: fuera de la región que se reemplaza. --}}
        <p data-list-status aria-live="polite" class="px-4 pt-3 text-sm text-tinta-suave empty:hidden"></p>

        <div id="productos-region" data-list-region>
            @include('productos._tabla')
        </div>
    </section>
@endsection
