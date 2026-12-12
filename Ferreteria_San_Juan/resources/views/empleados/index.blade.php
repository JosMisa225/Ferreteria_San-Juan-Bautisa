@extends('layouts.app')

@section('title', 'Empleados')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="titulo">Empleados y cuentas de acceso</h1>
        <a href="{{ route('empleados.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nuevo empleado</a>
    </div>

    @error('empleado')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="tarjeta">
        <form method="GET" action="{{ route('empleados.index') }}" data-list-form data-region="empleados-region"
              class="mb-2 grid grid-cols-2 gap-3 lg:grid-cols-6" role="search" aria-label="Buscar empleados">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Nombre, DNI, correo o usuario"
                       class="campo">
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
            <div>
                <label for="ver" class="etiqueta">Mostrar</label>
                <select id="ver" name="ver" class="campo">
                    <option value="">Activos</option>
                    <option value="eliminados" @selected(($filtros['ver'] ?? null) === 'eliminados')>Papelera (dados de baja)</option>
                </select>
            </div>
            <div>
                <label for="per_page" class="etiqueta">Por página</label>
                <select id="per_page" name="per_page" class="campo">
                    <option value="">15</option>
                    @foreach ([10, 25, 50] as $n)
                        <option value="{{ $n }}" @selected(($filtros['per_page'] ?? null) == $n)>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-2 flex items-end gap-2 lg:col-span-5">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('empleados.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-tinta-suave"></p>

        <div id="empleados-region" data-list-region>
            @include('empleados._tabla')
        </div>
    </section>
@endsection
