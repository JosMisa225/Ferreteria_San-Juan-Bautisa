@extends('layouts.app')

@section('title', 'CAI')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="titulo">CAI</h1>
            <p class="text-sm text-tinta-suave">Autorizaciones del SAR para numerar facturas. Solo una puede estar activa.</p>
        </div>
        <a href="{{ route('cai.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nuevo CAI</a>
    </div>

    @error('cai')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror
    @error('activo')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="tarjeta">
        <form method="GET" action="{{ route('cai.index') }}" data-list-form data-region="cai-region"
              class="mb-2 grid grid-cols-2 gap-3 lg:grid-cols-3" role="search" aria-label="Buscar CAI">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Código CAI o 000-001-01"
                       class="campo">
            </div>
            <div>
                <label for="situacion" class="etiqueta">Situación</label>
                <select id="situacion" name="situacion" class="campo">
                    <option value="">Todas</option>
                    @foreach (['activo' => 'Activo', 'inactivo' => 'Inactivo (vigente)', 'vencido' => 'Vencido'] as $valor => $texto)
                        <option value="{{ $valor }}" @selected(($filtros['situacion'] ?? null) === $valor)>{{ $texto }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-full flex flex-wrap items-end gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('cai.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-tinta-suave"></p>

        <div id="cai-region" data-list-region>
            @include('cai._tabla')
        </div>
    </section>
@endsection
