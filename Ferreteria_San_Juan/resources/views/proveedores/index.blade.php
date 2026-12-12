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
              class="mb-2 grid grid-cols-2 gap-3 lg:grid-cols-5" role="search" aria-label="Buscar proveedores">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Razón social, RTN, correo, teléfono o contacto"
                       class="campo">
            </div>
            <div>
                <label for="es_cliente" class="etiqueta">También es cliente</label>
                <select id="es_cliente" name="es_cliente" class="campo">
                    <option value="">Todos</option>
                    <option value="si" @selected(($filtros['es_cliente'] ?? null) === 'si')>Sí</option>
                    <option value="no" @selected(($filtros['es_cliente'] ?? null) === 'no')>No</option>
                </select>
            </div>
            <div>
                <label for="ver" class="etiqueta">Mostrar</label>
                <select id="ver" name="ver" class="campo">
                    <option value="">Activos</option>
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
                <a href="{{ route('proveedores.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-tinta-suave"></p>

        <div id="proveedores-region" data-list-region>
            @include('proveedores._tabla')
        </div>
    </section>
@endsection
