@extends('layouts.app')

@section('title', 'Marcas')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="titulo">Marcas</h1>
            <p class="mt-1 text-tinta-suave">Marcas de los productos que se venden. Un producto puede no tener marca (arena, grava).</p>
        </div>
        <a href="{{ route('marcas.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nueva marca</a>
    </div>

    @error('marca')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="tarjeta">
        <form method="GET" action="{{ route('marcas.index') }}" data-list-form data-region="marcas-region"
              class="mb-2 grid grid-cols-2 gap-3 lg:grid-cols-3" role="search" aria-label="Buscar marcas">
            <div class="col-span-2 lg:col-span-1">
                <label for="q" class="etiqueta">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Nombre de la marca" class="campo">
            </div>
            <div class="col-span-2 lg:col-span-1">
                <label for="proveedor_id" class="etiqueta">Distribuida por</label>
                <select id="proveedor_id" name="proveedor_id" class="campo">
                    <option value="">Todos los proveedores</option>
                    @foreach ($proveedores as $proveedor)
                        <option value="{{ $proveedor->id }}" @selected(($filtros['proveedor_id'] ?? null) == $proveedor->id)>{{ $proveedor->empresa->razon_social }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-full flex flex-wrap items-end gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('marcas.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-tinta-suave"></p>

        <div id="marcas-region" data-list-region>
            @include('marcas._tabla')
        </div>
    </section>
@endsection
