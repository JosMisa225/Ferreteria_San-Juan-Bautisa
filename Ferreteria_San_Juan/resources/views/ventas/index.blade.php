@extends('layouts.app')

@section('title', 'Ventas')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Ventas</h1>
        <a href="{{ route('ventas.create') }}" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Nueva venta</a>
    </div>

    @error('venta')
        <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-red-800" role="alert">{{ $message }}</div>
    @enderror

    <section class="rounded bg-white p-4 shadow">
        <form method="GET" action="{{ route('ventas.index') }}" data-list-form data-region="ventas-region"
              class="mb-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-6" role="search" aria-label="Buscar ventas">
            <div class="lg:col-span-2">
                <label for="q" class="mb-1 block text-sm font-medium">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="N.º de factura o venta, cotización, cliente"
                       class="w-full rounded border border-gray-300 px-3 py-2">
            </div>
            <div>
                <label for="estado_venta_id" class="mb-1 block text-sm font-medium">Estado</label>
                <select id="estado_venta_id" name="estado_venta_id" class="w-full rounded border border-gray-300 px-3 py-2">
                    <option value="">Todos</option>
                    @foreach ($estados as $estado)
                        <option value="{{ $estado->id }}" @selected(($filtros['estado_venta_id'] ?? null) == $estado->id)>{{ $estado->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="metodo_pago_id" class="mb-1 block text-sm font-medium">Método de pago</label>
                <select id="metodo_pago_id" name="metodo_pago_id" class="w-full rounded border border-gray-300 px-3 py-2">
                    <option value="">Todos</option>
                    @foreach ($metodos as $metodo)
                        <option value="{{ $metodo->id }}" @selected(($filtros['metodo_pago_id'] ?? null) == $metodo->id)>{{ $metodo->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="fecha_desde" class="mb-1 block text-sm font-medium">Desde</label>
                <input id="fecha_desde" name="fecha_desde" type="date" value="{{ $filtros['fecha_desde'] ?? '' }}"
                       class="w-full rounded border border-gray-300 px-3 py-2">
            </div>
            <div>
                <label for="fecha_hasta" class="mb-1 block text-sm font-medium">Hasta</label>
                <input id="fecha_hasta" name="fecha_hasta" type="date" value="{{ $filtros['fecha_hasta'] ?? '' }}"
                       class="w-full rounded border border-gray-300 px-3 py-2">
            </div>
            <div>
                <label for="ver" class="mb-1 block text-sm font-medium">Mostrar</label>
                <select id="ver" name="ver" class="w-full rounded border border-gray-300 px-3 py-2">
                    <option value="">Activas</option>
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
            <div class="flex items-end gap-2 lg:col-span-4">
                <button type="submit" class="rounded bg-gray-800 px-4 py-2 text-white hover:bg-gray-700">Buscar</button>
                <a href="{{ route('ventas.index') }}" data-list-clear class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Limpiar</a>
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-gray-500"></p>

        <div id="ventas-region" data-list-region>
            @include('ventas._tabla')
        </div>
    </section>
@endsection
