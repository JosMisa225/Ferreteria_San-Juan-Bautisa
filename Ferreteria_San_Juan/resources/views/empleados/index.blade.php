@extends('layouts.app')

@section('title', 'Empleados')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Empleados y cuentas de acceso</h1>
        <a href="{{ route('empleados.create') }}" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Nuevo empleado</a>
    </div>

    @error('empleado')
        <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-red-800" role="alert">{{ $message }}</div>
    @enderror

    <section class="rounded bg-white p-4 shadow">
        <form method="GET" action="{{ route('empleados.index') }}" data-list-form data-region="empleados-region"
              class="mb-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-6" role="search" aria-label="Buscar empleados">
            <div class="lg:col-span-2">
                <label for="q" class="mb-1 block text-sm font-medium">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Nombre, DNI, correo o usuario"
                       class="w-full rounded border border-gray-300 px-3 py-2">
            </div>
            <div>
                <label for="cargo_id" class="mb-1 block text-sm font-medium">Cargo</label>
                <select id="cargo_id" name="cargo_id" class="w-full rounded border border-gray-300 px-3 py-2">
                    <option value="">Todos</option>
                    @foreach ($cargos as $cargo)
                        <option value="{{ $cargo->id }}" @selected(($filtros['cargo_id'] ?? null) == $cargo->id)>{{ $cargo->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="rol_id" class="mb-1 block text-sm font-medium">Rol</label>
                <select id="rol_id" name="rol_id" class="w-full rounded border border-gray-300 px-3 py-2">
                    <option value="">Todos</option>
                    @foreach ($roles as $rol)
                        <option value="{{ $rol->id }}" @selected(($filtros['rol_id'] ?? null) == $rol->id)>{{ $rol->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="cuenta" class="mb-1 block text-sm font-medium">Cuenta</label>
                <select id="cuenta" name="cuenta" class="w-full rounded border border-gray-300 px-3 py-2">
                    <option value="">Todos</option>
                    <option value="con" @selected(($filtros['cuenta'] ?? null) === 'con')>Con cuenta</option>
                    <option value="sin" @selected(($filtros['cuenta'] ?? null) === 'sin')>Sin cuenta</option>
                </select>
            </div>
            <div>
                <label for="ver" class="mb-1 block text-sm font-medium">Mostrar</label>
                <select id="ver" name="ver" class="w-full rounded border border-gray-300 px-3 py-2">
                    <option value="">Activos</option>
                    <option value="eliminados" @selected(($filtros['ver'] ?? null) === 'eliminados')>Papelera (dados de baja)</option>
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
                <a href="{{ route('empleados.index') }}" data-list-clear class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Limpiar</a>
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-gray-500"></p>

        <div id="empleados-region" data-list-region>
            @include('empleados._tabla')
        </div>
    </section>
@endsection
