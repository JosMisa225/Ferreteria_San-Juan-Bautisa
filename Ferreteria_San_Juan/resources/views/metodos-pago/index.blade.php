@extends('layouts.app')

@section('title', 'Métodos de pago')

@section('content')
    <x-encabezado titulo="Métodos de pago" descripcion="Formas de pago que se aceptan al vender y al entregar pedidos. Uno en la papelera deja de aparecer al cobrar, pero las ventas que ya lo usaron lo conservan.">
        <a href="{{ route('metodos-pago.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nuevo método</a>
    </x-encabezado>

    @error('metodo')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="listado">
        <form method="GET" action="{{ route('metodos-pago.index') }}" data-list-form data-region="metodos-region"
              class="listado-filtros grid grid-cols-2 gap-3 lg:grid-cols-3" role="search" aria-label="Buscar métodos de pago">
            <div class="col-span-2 lg:col-span-1">
                <label for="q" class="etiqueta">Buscar</label>
                <div class="relative">
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="50" autocomplete="off"
                       placeholder="Nombre del método" class="campo pl-9">
                </div>
            </div>
            <div class="col-span-full flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('metodos-pago.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="listado-estado"></p>

        <div id="metodos-region" data-list-region>
            @include('metodos-pago._tabla')
        </div>
    </section>
@endsection
