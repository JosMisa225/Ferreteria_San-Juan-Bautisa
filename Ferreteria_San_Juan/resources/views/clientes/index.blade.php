@extends('layouts.app')

@section('title', 'Clientes')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Clientes</h1>
        <a href="{{ route('clientes.create') }}" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Nuevo cliente</a>
    </div>

    @error('cliente')
        <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-red-800" role="alert">{{ $message }}</div>
    @enderror

    <section class="rounded bg-white p-4 shadow">
        <form method="GET" action="{{ route('clientes.index') }}" data-list-form data-region="clientes-region"
              class="mb-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-5" role="search" aria-label="Buscar clientes">
            <div class="lg:col-span-2">
                <label for="q" class="mb-1 block text-sm font-medium">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Nombre, razón social, DNI, RTN, correo o teléfono"
                       class="w-full rounded border border-gray-300 px-3 py-2">
            </div>
            <div>
                <label for="tipo" class="mb-1 block text-sm font-medium">Tipo</label>
                <select id="tipo" name="tipo" class="w-full rounded border border-gray-300 px-3 py-2">
                    <option value="">Todos</option>
                    <option value="natural" @selected(($filtros['tipo'] ?? null) === 'natural')>Natural (persona)</option>
                    <option value="juridico" @selected(($filtros['tipo'] ?? null) === 'juridico')>Jurídico (empresa)</option>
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
                <a href="{{ route('clientes.index') }}" data-list-clear class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Limpiar</a>
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-gray-500"></p>

        <div id="clientes-region" data-list-region>
            @include('clientes._tabla')
        </div>
    </section>
@endsection
