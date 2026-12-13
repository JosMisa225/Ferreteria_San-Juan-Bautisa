@extends('layouts.app')

@section('title', 'Proveedores')

@section('content')
    <x-encabezado titulo="Proveedores" descripcion="Empresas que surten la ferretería.">
        <a href="{{ route('proveedores.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nuevo proveedor</a>
    </x-encabezado>

    @error('proveedor')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="listado">
        <form method="GET" action="{{ route('proveedores.index') }}" data-list-form data-region="proveedores-region"
              class="listado-filtros grid grid-cols-2 gap-3 lg:grid-cols-3" role="search" aria-label="Buscar proveedores">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <div class="relative">
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Razón social, RTN, correo, teléfono o contacto"
                       class="campo pl-9">
                </div>
            </div>
            <div class="col-span-2 lg:col-span-1">
                <label for="categoria_id" class="etiqueta">Surte</label>
                <select id="categoria_id" name="categoria_id" class="campo">
                    <option value="">Todas las categorías</option>
                    @foreach ($categorias as $categoria)
                        <option value="{{ $categoria->id }}" @selected(($filtros['categoria_id'] ?? null) == $categoria->id)>{{ $categoria->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-full flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('proveedores.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="listado-estado"></p>

        <div id="proveedores-region" data-list-region>
            @include('proveedores._tabla')
        </div>
    </section>
@endsection
