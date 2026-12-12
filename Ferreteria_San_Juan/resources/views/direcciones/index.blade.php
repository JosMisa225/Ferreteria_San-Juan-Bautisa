@extends('layouts.app')

@section('title', 'Direcciones de clientes')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Direcciones de entrega</h1>
            @if ($cliente)
                <p class="mt-1 text-sm text-gray-600">De <a href="{{ route('clientes.show', $cliente->id) }}" class="text-blue-700 hover:underline">{{ $cliente->nombreMostrar() }}</a></p>
            @endif
        </div>
        <a href="{{ route('direcciones.create', array_filter(['cliente_id' => $filtros['cliente_id'] ?? null])) }}"
           class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Nueva dirección</a>
    </div>

    @error('direccion')
        <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-red-800" role="alert">{{ $message }}</div>
    @enderror

    <section class="rounded bg-white p-4 shadow">
        <form method="GET" action="{{ route('direcciones.index') }}" data-list-form data-region="direcciones-region"
              class="mb-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-5" role="search" aria-label="Buscar direcciones">
            @if (! empty($filtros['cliente_id']))
                <input type="hidden" name="cliente_id" value="{{ $filtros['cliente_id'] }}">
            @endif
            <div class="lg:col-span-2">
                <label for="q" class="mb-1 block text-sm font-medium">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Dirección, referencia, ciudad o cliente"
                       class="w-full rounded border border-gray-300 px-3 py-2">
            </div>
            <div>
                <label for="ciudad" class="mb-1 block text-sm font-medium">Ciudad</label>
                <select id="ciudad" name="ciudad" class="w-full rounded border border-gray-300 px-3 py-2">
                    <option value="">Todas</option>
                    @foreach ($ciudades as $ciudad)
                        <option value="{{ $ciudad }}" @selected(($filtros['ciudad'] ?? null) === $ciudad)>{{ $ciudad }}</option>
                    @endforeach
                </select>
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
            <div class="flex items-end gap-2 lg:col-span-5">
                <button type="submit" class="rounded bg-gray-800 px-4 py-2 text-white hover:bg-gray-700">Buscar</button>
                <a href="{{ route('direcciones.index') }}" data-list-clear class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Limpiar</a>
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-gray-500"></p>

        <div id="direcciones-region" data-list-region>
            @include('direcciones._tabla')
        </div>
    </section>
@endsection
