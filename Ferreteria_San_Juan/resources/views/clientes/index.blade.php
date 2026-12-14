@extends('layouts.app')

@section('title', 'Clientes')

@section('content')
    <x-encabezado titulo="Clientes" descripcion="Personas y empresas a las que se vende o se cotiza.">
        @can('usar', 'clientes.create')
            <a href="{{ route('clientes.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nuevo cliente</a>
        @endcan
    </x-encabezado>

    <ul class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Indicadores de clientes">
        <li><x-indicador titulo="Clientes registrados" :valor="number_format($indicadores['registrados'])" icono="personas"
                         detalle="Activos en el sistema" :enlace="route('clientes.index')" /></li>
        <li><x-indicador titulo="Personas naturales" :valor="number_format($indicadores['naturales'])" icono="usuario"
                         detalle="Compran con su DNI" :enlace="route('clientes.index', ['tipo' => 'natural'])" /></li>
        <li><x-indicador titulo="Empresas" :valor="number_format($indicadores['juridicos'])" icono="empresa"
                         detalle="Compran con RTN" :enlace="route('clientes.index', ['tipo' => 'juridico'])" /></li>
        <li><x-indicador titulo="Nuevos este mes" :valor="number_format($indicadores['nuevos_mes'])" icono="mas" tono="marca"
                         detalle="Registrados desde el día 1" /></li>
    </ul>

    @error('cliente')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="listado">
        <form method="GET" action="{{ route('clientes.index') }}" data-list-form data-region="clientes-region"
              class="listado-filtros grid grid-cols-2 gap-3 lg:grid-cols-3" role="search" aria-label="Buscar clientes">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <div class="relative">
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Nombre, razón social, DNI, RTN, correo o teléfono"
                       class="campo pl-9">
                </div>
            </div>
            <div>
                <label for="tipo" class="etiqueta">Tipo</label>
                <select id="tipo" name="tipo" class="campo">
                    <option value="">Todos</option>
                    <option value="natural" @selected(($filtros['tipo'] ?? null) === 'natural')>Natural</option>
                    <option value="juridico" @selected(($filtros['tipo'] ?? null) === 'juridico')>Jurídico</option>
                </select>
            </div>
            <div class="col-span-full flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('clientes.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" permiso="clientes.restore" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="listado-estado"></p>

        <div id="clientes-region" data-list-region>
            @include('clientes._tabla')
        </div>
    </section>
@endsection
