@extends('layouts.app')

@section('title', 'Vehículos')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="titulo">Vehículos de reparto</h1>
        @can('usar', 'vehiculos.create')
            <a href="{{ route('vehiculos.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nuevo vehículo</a>
        @endcan
    </div>

    @error('vehiculo')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="tarjeta">
        <form method="GET" action="{{ route('vehiculos.index') }}" data-list-form data-region="vehiculos-region"
              class="mb-2 grid grid-cols-2 gap-3 lg:grid-cols-6" role="search" aria-label="Buscar vehículos">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Placa, marca, modelo o color"
                       class="campo">
            </div>
            <div>
                <label for="tipo_vehiculo_id" class="etiqueta">Tipo</label>
                <select id="tipo_vehiculo_id" name="tipo_vehiculo_id" class="campo">
                    <option value="">Todos</option>
                    @foreach ($tipos as $tipo)
                        <option value="{{ $tipo->id }}" @selected(($filtros['tipo_vehiculo_id'] ?? null) == $tipo->id)>{{ $tipo->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="marca_vehiculo_id" class="etiqueta">Marca</label>
                <select id="marca_vehiculo_id" name="marca_vehiculo_id" class="campo">
                    <option value="">Todas</option>
                    @foreach ($marcas as $marca)
                        <option value="{{ $marca->id }}" @selected(($filtros['marca_vehiculo_id'] ?? null) == $marca->id)>{{ $marca->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="ver" class="etiqueta">Mostrar</label>
                <select id="ver" name="ver" class="campo">
                    <option value="">Activos</option>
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
            <div class="col-span-2 flex items-end gap-2 lg:col-span-6">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('vehiculos.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-tinta-suave"></p>

        <div id="vehiculos-region" data-list-region>
            @include('vehiculos._tabla')
        </div>
    </section>
@endsection
