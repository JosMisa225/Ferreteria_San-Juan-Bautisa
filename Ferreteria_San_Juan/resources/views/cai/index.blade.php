@extends('layouts.app')

@section('title', 'CAI')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">CAI</h1>
            <p class="text-sm text-gray-600">Autorizaciones del SAR para numerar facturas. Solo una puede estar activa.</p>
        </div>
        <a href="{{ route('cai.create') }}" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Nuevo CAI</a>
    </div>

    @error('cai')
        <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-red-800" role="alert">{{ $message }}</div>
    @enderror
    @error('activo')
        <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-red-800" role="alert">{{ $message }}</div>
    @enderror

    <section class="rounded bg-white p-4 shadow">
        <form method="GET" action="{{ route('cai.index') }}" data-list-form data-region="cai-region"
              class="mb-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-5" role="search" aria-label="Buscar CAI">
            <div class="lg:col-span-2">
                <label for="q" class="mb-1 block text-sm font-medium">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Código CAI o 000-001-01"
                       class="w-full rounded border border-gray-300 px-3 py-2">
            </div>
            <div>
                <label for="situacion" class="mb-1 block text-sm font-medium">Situación</label>
                <select id="situacion" name="situacion" class="w-full rounded border border-gray-300 px-3 py-2">
                    <option value="">Todas</option>
                    @foreach (['activo' => 'Activo', 'inactivo' => 'Inactivo (vigente)', 'vencido' => 'Vencido'] as $valor => $texto)
                        <option value="{{ $valor }}" @selected(($filtros['situacion'] ?? null) === $valor)>{{ $texto }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="ver" class="mb-1 block text-sm font-medium">Mostrar</label>
                <select id="ver" name="ver" class="w-full rounded border border-gray-300 px-3 py-2">
                    <option value="">Registrados</option>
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
                <a href="{{ route('cai.index') }}" data-list-clear class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Limpiar</a>
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-gray-500"></p>

        <div id="cai-region" data-list-region>
            @include('cai._tabla')
        </div>
    </section>
@endsection
