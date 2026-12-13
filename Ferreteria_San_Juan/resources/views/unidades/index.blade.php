@extends('layouts.app')

@section('title', 'Unidades de medida')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="titulo">Unidades de medida</h1>
            <p class="mt-1 text-tinta-suave">En qué se vende cada producto: unidad, metro, libra, galón…</p>
        </div>
        <a href="{{ route('unidades.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nueva unidad</a>
    </div>

    @error('unidad')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="tarjeta">
        <form method="GET" action="{{ route('unidades.index') }}" data-list-form data-region="unidades-region"
              class="mb-2 grid grid-cols-2 gap-3 lg:grid-cols-3" role="search" aria-label="Buscar unidades de medida">
            <div class="col-span-2 lg:col-span-1">
                <label for="q" class="etiqueta">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="50" autocomplete="off"
                       placeholder="Nombre o abreviatura" class="campo">
            </div>
            <div class="col-span-full flex flex-wrap items-end gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('unidades.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-tinta-suave"></p>

        <div id="unidades-region" data-list-region>
            @include('unidades._tabla')
        </div>
    </section>
@endsection
