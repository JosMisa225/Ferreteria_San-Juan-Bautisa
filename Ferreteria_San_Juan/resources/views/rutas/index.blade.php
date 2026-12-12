@extends('layouts.app')

@section('title', 'Rutas')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="titulo">Rutas de reparto</h1>
        @can('usar', 'rutas.create')
            <a href="{{ route('rutas.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nueva ruta</a>
        @endcan
    </div>

    @error('ruta')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="tarjeta">
        <form method="GET" action="{{ route('rutas.index') }}" data-list-form data-region="rutas-region"
              class="mb-2 grid grid-cols-2 gap-3 lg:grid-cols-4" role="search" aria-label="Buscar rutas">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Código, placa, personal u observación" class="campo">
            </div>
            <div>
                <label for="estado_ruta_id" class="etiqueta">Estado</label>
                <select id="estado_ruta_id" name="estado_ruta_id" class="campo">
                    <option value="">Todos</option>
                    @foreach ($estados as $estado)
                        <option value="{{ $estado->id }}" @selected(($filtros['estado_ruta_id'] ?? null) == $estado->id)>{{ $estado->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="vehiculo_id" class="etiqueta">Vehículo</label>
                <select id="vehiculo_id" name="vehiculo_id" class="campo">
                    <option value="">Todos</option>
                    @foreach ($vehiculos as $vehiculo)
                        <option value="{{ $vehiculo->id }}" @selected(($filtros['vehiculo_id'] ?? null) == $vehiculo->id)>{{ $vehiculo->descripcion() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="fecha_desde" class="etiqueta">Desde</label>
                <input id="fecha_desde" name="fecha_desde" type="date" value="{{ $filtros['fecha_desde'] ?? '' }}" class="campo">
            </div>
            <div>
                <label for="fecha_hasta" class="etiqueta">Hasta</label>
                <input id="fecha_hasta" name="fecha_hasta" type="date" value="{{ $filtros['fecha_hasta'] ?? '' }}" class="campo">
            </div>
            <div>
                <label for="ver" class="etiqueta">Mostrar</label>
                <select id="ver" name="ver" class="campo">
                    <option value="">Activas</option>
                    <option value="eliminados" @selected(($filtros['ver'] ?? null) === 'eliminados')>Papelera</option>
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
            <div class="col-span-2 flex items-end gap-2 lg:col-span-4">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('rutas.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-tinta-suave"></p>

        <div id="rutas-region" data-list-region>
            @include('rutas._tabla')
        </div>
    </section>
@endsection
