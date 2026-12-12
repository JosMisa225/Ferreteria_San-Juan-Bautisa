@extends('layouts.app')

@section('title', 'Proveedores')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Proveedores</h1>
        <a href="{{ route('proveedores.create') }}" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Nuevo proveedor</a>
    </div>

    @error('proveedor')
        <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-red-800" role="alert">{{ $message }}</div>
    @enderror

    <section class="rounded bg-white p-4 shadow">
        <form method="GET" action="{{ route('proveedores.index') }}" data-list-form data-region="proveedores-region"
              class="mb-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-5" role="search" aria-label="Buscar proveedores">
            <div class="lg:col-span-2">
                <label for="q" class="mb-1 block text-sm font-medium">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Razón social, RTN, correo, teléfono o contacto"
                       class="w-full rounded border border-gray-300 px-3 py-2">
            </div>
            <div>
                <label for="es_cliente" class="mb-1 block text-sm font-medium">También es cliente</label>
                <select id="es_cliente" name="es_cliente" class="w-full rounded border border-gray-300 px-3 py-2">
                    <option value="">Todos</option>
                    <option value="si" @selected(($filtros['es_cliente'] ?? null) === 'si')>Sí</option>
                    <option value="no" @selected(($filtros['es_cliente'] ?? null) === 'no')>No</option>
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
                <a href="{{ route('proveedores.index') }}" data-list-clear class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Limpiar</a>
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-gray-500"></p>

        <div id="proveedores-region" data-list-region>
            @include('proveedores._tabla')
        </div>
    </section>
@endsection
