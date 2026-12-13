@extends('layouts.app')

@section('title', 'Vehículos')

@section('content')
    <x-encabezado titulo="Vehículos de reparto" descripcion="Camiones y motos para repartir los pedidos.">
        @can('usar', 'vehiculos.create')
            <a href="{{ route('vehiculos.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nuevo vehículo</a>
        @endcan
    </x-encabezado>

    @error('vehiculo')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="listado">
        <form method="GET" action="{{ route('vehiculos.index') }}" data-list-form data-region="vehiculos-region"
              class="listado-filtros grid grid-cols-2 gap-3 lg:grid-cols-4" role="search" aria-label="Buscar vehículos">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <div class="relative">
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Placa, marca, modelo o color"
                       class="campo pl-9">
                </div>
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
            <div class="col-span-full flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('vehiculos.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="listado-estado"></p>

        <div id="vehiculos-region" data-list-region>
            @include('vehiculos._tabla')
        </div>
    </section>
@endsection
