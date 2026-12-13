@extends('layouts.app')

@section('title', 'Productos')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="titulo">Productos</h1>
        @can('usar', 'productos.create')
            <a href="{{ route('productos.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nuevo producto</a>
        @endcan
    </div>

    @error('producto')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="tarjeta">
        {{-- Funciona sin JavaScript (GET normal); con JS se actualiza solo la tabla. --}}
        <form method="GET" action="{{ route('productos.index') }}" data-list-form data-region="productos-region"
              class="mb-2 grid grid-cols-2 gap-3 lg:grid-cols-5" role="search" aria-label="Buscar productos">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Código, nombre, modelo o marca"
                       class="campo">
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
            <div>
                <label for="stock" class="etiqueta">Existencia</label>
                <select id="stock" name="stock" class="campo">
                    <option value="">Todas</option>
                    <option value="bajo" @selected(($filtros['stock'] ?? null) === 'bajo')>En o bajo el mínimo</option>
                </select>
            </div>
            <div class="col-span-full flex flex-wrap items-end gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('productos.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" />
            </div>
        </form>

        {{-- Estado para lectores de pantalla: fuera de la región que se reemplaza. --}}
        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-tinta-suave"></p>

        <div id="productos-region" data-list-region>
            @include('productos._tabla')
        </div>
    </section>
@endsection
