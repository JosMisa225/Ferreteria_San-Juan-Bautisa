@extends('layouts.app')

@section('title', 'Proveedores')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="titulo">Proveedores</h1>
        <a href="{{ route('proveedores.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nuevo proveedor</a>
    </div>

    @error('proveedor')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="tarjeta">
        <form method="GET" action="{{ route('proveedores.index') }}" data-list-form data-region="proveedores-region"
              class="mb-2 grid grid-cols-2 gap-3 lg:grid-cols-3" role="search" aria-label="Buscar proveedores">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Razón social, RTN, correo, teléfono o contacto"
                       class="campo">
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
            <div class="col-span-full flex flex-wrap items-end gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('proveedores.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-tinta-suave"></p>

        <div id="proveedores-region" data-list-region>
            @include('proveedores._tabla')
        </div>
    </section>
@endsection
