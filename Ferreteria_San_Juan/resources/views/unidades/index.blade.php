@extends('layouts.app')

@section('title', 'Unidades de medida')

@section('content')
    <x-encabezado titulo="Unidades de medida" descripcion="En qué se vende cada producto: unidad, metro, libra, galón…">
        <a href="{{ route('unidades.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nueva unidad</a>
    </x-encabezado>

    @error('unidad')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="listado">
        <form method="GET" action="{{ route('unidades.index') }}" data-list-form data-region="unidades-region"
              class="listado-filtros grid grid-cols-2 gap-3 lg:grid-cols-3" role="search" aria-label="Buscar unidades de medida">
            <div class="col-span-2 lg:col-span-1">
                <label for="q" class="etiqueta">Buscar</label>
                <div class="relative">
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="50" autocomplete="off"
                       placeholder="Nombre o abreviatura" class="campo pl-9">
                </div>
            </div>
            <div class="col-span-full flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('unidades.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="listado-estado"></p>

        <div id="unidades-region" data-list-region>
            @include('unidades._tabla')
        </div>
    </section>
@endsection
