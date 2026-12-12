@extends('layouts.app')

@section('title', 'Cotizaciones')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="titulo">Cotizaciones</h1>
        <a href="{{ route('cotizaciones.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nueva cotización</a>
    </div>

    @error('cotizacion')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="tarjeta">
        <form method="GET" action="{{ route('cotizaciones.index') }}" data-list-form data-region="cotizaciones-region"
              class="mb-2 grid grid-cols-2 gap-3 lg:grid-cols-6" role="search" aria-label="Buscar cotizaciones">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Código o cliente (nombre, DNI, RTN)"
                       class="campo">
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
            <div class="col-span-2 flex items-end gap-2 lg:col-span-5">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('cotizaciones.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-tinta-suave"></p>

        <div id="cotizaciones-region" data-list-region>
            @include('cotizaciones._tabla')
        </div>
    </section>
@endsection
