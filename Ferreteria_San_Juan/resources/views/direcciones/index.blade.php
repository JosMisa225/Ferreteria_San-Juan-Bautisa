@extends('layouts.app')

@section('title', 'Direcciones de clientes')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="titulo">Direcciones de entrega</h1>
            @if ($cliente)
                <p class="mt-1 text-sm text-tinta-suave">De <a href="{{ route('clientes.show', $cliente->id) }}" class="enlace">{{ $cliente->nombreMostrar() }}</a></p>
            @endif
        </div>
        @can('usar', 'direcciones.create')
            <a href="{{ route('direcciones.create', array_filter(['cliente_id' => $filtros['cliente_id'] ?? null])) }}"
               class="btn btn-primario"><x-icono nombre="mas" /> Nueva dirección</a>
        @endcan
    </div>

    @error('direccion')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="tarjeta">
        <form method="GET" action="{{ route('direcciones.index') }}" data-list-form data-region="direcciones-region"
              class="mb-2 grid grid-cols-2 gap-3 lg:grid-cols-5" role="search" aria-label="Buscar direcciones">
            @if (! empty($filtros['cliente_id']))
                <input type="hidden" name="cliente_id" value="{{ $filtros['cliente_id'] }}">
            @endif
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Dirección, referencia, ciudad o cliente"
                       class="campo">
            </div>
            <div>
                <label for="ciudad" class="etiqueta">Ciudad</label>
                <select id="ciudad" name="ciudad" class="campo">
                    <option value="">Todas</option>
                    @foreach ($ciudades as $ciudad)
                        <option value="{{ $ciudad }}" @selected(($filtros['ciudad'] ?? null) === $ciudad)>{{ $ciudad }}</option>
                    @endforeach
                </select>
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
                <a href="{{ route('direcciones.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-tinta-suave"></p>

        <div id="direcciones-region" data-list-region>
            @include('direcciones._tabla')
        </div>
    </section>
@endsection
