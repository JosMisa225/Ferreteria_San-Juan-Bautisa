@extends('layouts.app')

@section('title', 'Productos')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Productos</h1>
        <a href="{{ route('productos.create') }}" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Nuevo producto</a>
    </div>

    @error('producto')
        <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-red-800" role="alert">{{ $message }}</div>
    @enderror

    <section class="rounded bg-white p-4 shadow">
        {{-- Funciona sin JavaScript (GET normal); con JS se actualiza solo la tabla. --}}
        <form method="GET" action="{{ route('productos.index') }}" data-list-form data-region="productos-region"
              class="mb-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-6" role="search" aria-label="Buscar productos">
            <div class="lg:col-span-2">
                <label for="q" class="mb-1 block text-sm font-medium">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Código, nombre, modelo o marca"
                       class="w-full rounded border border-gray-300 px-3 py-2">
            </div>
            <div>
                <label for="categoria_id" class="mb-1 block text-sm font-medium">Categoría</label>
                <select id="categoria_id" name="categoria_id" class="w-full rounded border border-gray-300 px-3 py-2">
                    <option value="">Todas</option>
                    @foreach ($categorias as $categoria)
                        <option value="{{ $categoria->id }}" @selected(($filtros['categoria_id'] ?? null) == $categoria->id)>{{ $categoria->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="estado_producto_id" class="mb-1 block text-sm font-medium">Estado</label>
                <select id="estado_producto_id" name="estado_producto_id" class="w-full rounded border border-gray-300 px-3 py-2">
                    <option value="">Todos</option>
                    @foreach ($estados as $estado)
                        <option value="{{ $estado->id }}" @selected(($filtros['estado_producto_id'] ?? null) == $estado->id)>{{ $estado->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="stock" class="mb-1 block text-sm font-medium">Existencia</label>
                <select id="stock" name="stock" class="w-full rounded border border-gray-300 px-3 py-2">
                    <option value="">Todas</option>
                    <option value="bajo" @selected(($filtros['stock'] ?? null) === 'bajo')>En o bajo el mínimo</option>
                </select>
            </div>
            <div>
                <label for="ver" class="mb-1 block text-sm font-medium">Mostrar</label>
                <select id="ver" name="ver" class="w-full rounded border border-gray-300 px-3 py-2">
                    <option value="">Activos</option>
                    <option value="eliminados" @selected(($filtros['ver'] ?? null) === 'eliminados')>Papelera</option>
                </select>
            </div>
            <div>
                <label for="per_page" class="mb-1 block text-sm font-medium">Por página</label>
                <select id="per_page" name="per_page" class="w-full rounded border border-gray-300 px-3 py-2">
                    <option value="">15</option>
                    @foreach ([10, 25, 50] as $n)
                        <option value="{{ $n }}" @selected(($filtros['per_page'] ?? null) == $n)>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2 lg:col-span-5">
                <button type="submit" class="rounded bg-gray-800 px-4 py-2 text-white hover:bg-gray-700">Buscar</button>
                <a href="{{ route('productos.index') }}" data-list-clear class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Limpiar</a>
            </div>
        </form>

        {{-- Estado para lectores de pantalla: fuera de la región que se reemplaza. --}}
        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-gray-500"></p>

        <div id="productos-region" data-list-region>
            @include('productos._tabla')
        </div>
    </section>
@endsection
