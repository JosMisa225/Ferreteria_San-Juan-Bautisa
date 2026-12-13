@extends('layouts.app')

@section('title', 'Empleados')

@section('content')
    <x-encabezado titulo="Empleados y cuentas de acceso" descripcion="Personal de la ferretería y su acceso al sistema.">
        <a href="{{ route('empleados.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nuevo empleado</a>
    </x-encabezado>

    @error('empleado')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="listado">
        <form method="GET" action="{{ route('empleados.index') }}" data-list-form data-region="empleados-region"
              class="listado-filtros grid grid-cols-2 gap-3 lg:grid-cols-5" role="search" aria-label="Buscar empleados">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <div class="relative">
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Nombre, DNI, correo o usuario"
                       class="campo pl-9">
                </div>
            </div>
            <div>
                <label for="cargo_id" class="etiqueta">Cargo</label>
                <select id="cargo_id" name="cargo_id" class="campo">
                    <option value="">Todos</option>
                    @foreach ($cargos as $cargo)
                        <option value="{{ $cargo->id }}" @selected(($filtros['cargo_id'] ?? null) == $cargo->id)>{{ $cargo->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="rol_id" class="etiqueta">Rol</label>
                <select id="rol_id" name="rol_id" class="campo">
                    <option value="">Todos</option>
                    @foreach ($roles as $rol)
                        <option value="{{ $rol->id }}" @selected(($filtros['rol_id'] ?? null) == $rol->id)>{{ $rol->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="cuenta" class="etiqueta">Cuenta</label>
                <select id="cuenta" name="cuenta" class="campo">
                    <option value="">Todos</option>
                    <option value="con" @selected(($filtros['cuenta'] ?? null) === 'con')>Con cuenta</option>
                    <option value="sin" @selected(($filtros['cuenta'] ?? null) === 'sin')>Sin cuenta</option>
                </select>
            </div>
            <div class="col-span-full flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('empleados.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="listado-estado"></p>

        <div id="empleados-region" data-list-region>
            @include('empleados._tabla')
        </div>
    </section>
@endsection
