@extends('layouts.app')

@section('title', 'Categorías')

@section('content')
    <x-encabezado titulo="Categorías" descripcion="Grupos de productos. Cada categoría da el inicio del código de sus productos (HE-0001) y se usa para saber qué surte cada proveedor.">
        <a href="{{ route('categorias.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nueva categoría</a>
    </x-encabezado>

    @error('categoria')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="listado">
        <form method="GET" action="{{ route('categorias.index') }}" data-list-form data-region="categorias-region"
              class="listado-filtros grid grid-cols-2 gap-3 lg:grid-cols-3" role="search" aria-label="Buscar categorías">
            <div class="col-span-2 lg:col-span-1">
                <label for="q" class="etiqueta">Buscar</label>
                <div class="relative">
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Nombre o prefijo" class="campo pl-9">
                </div>
            </div>
            <div class="col-span-2 lg:col-span-1">
                <label for="proveedor_id" class="etiqueta">La surte</label>
                <select id="proveedor_id" name="proveedor_id" class="campo">
                    <option value="">Todos los proveedores</option>
                    @foreach ($proveedores as $proveedor)
                        <option value="{{ $proveedor->id }}" @selected(($filtros['proveedor_id'] ?? null) == $proveedor->id)>{{ $proveedor->empresa->razon_social }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-full flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('categorias.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="listado-estado"></p>

        <div id="categorias-region" data-list-region>
            @include('categorias._tabla')
        </div>
    </section>
@endsection
