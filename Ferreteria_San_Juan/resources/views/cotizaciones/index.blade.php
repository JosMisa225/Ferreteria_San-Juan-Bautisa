@extends('layouts.app')

@section('title', 'Cotizaciones')

@section('content')
    <x-encabezado titulo="Cotizaciones" descripcion="Precios ofrecidos a los clientes antes de vender.">
        <a href="{{ route('cotizaciones.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nueva cotización</a>
    </x-encabezado>

    @error('cotizacion')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="listado">
        <form method="GET" action="{{ route('cotizaciones.index') }}" data-list-form data-region="cotizaciones-region"
              class="listado-filtros grid grid-cols-2 gap-3 lg:grid-cols-5" role="search" aria-label="Buscar cotizaciones">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <div class="relative">
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Código o cliente (nombre, DNI, RTN)"
                       class="campo pl-9">
                </div>
            </div>
            <div>
                <label for="estado_cotizacion_id" class="etiqueta">Estado</label>
                <select id="estado_cotizacion_id" name="estado_cotizacion_id" class="campo">
                    <option value="">Todos</option>
                    @foreach ($estados as $estado)
                        <option value="{{ $estado->id }}" @selected(($filtros['estado_cotizacion_id'] ?? null) == $estado->id)>{{ $estado->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="fecha_desde" class="etiqueta">Desde</label>
                <input id="fecha_desde" name="fecha_desde" type="date" value="{{ $filtros['fecha_desde'] ?? '' }}"
                       class="campo">
            </div>
            <div>
                <label for="fecha_hasta" class="etiqueta">Hasta</label>
                <input id="fecha_hasta" name="fecha_hasta" type="date" value="{{ $filtros['fecha_hasta'] ?? '' }}"
                       class="campo">
            </div>
            <div class="col-span-full flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('cotizaciones.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" permiso="cotizaciones.restore" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="listado-estado"></p>

        <div id="cotizaciones-region" data-list-region>
            @include('cotizaciones._tabla')
        </div>
    </section>
@endsection
