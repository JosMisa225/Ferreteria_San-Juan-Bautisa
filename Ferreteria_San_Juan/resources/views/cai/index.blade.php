@extends('layouts.app')

@section('title', 'CAI')

@section('content')
    <x-encabezado titulo="CAI" descripcion="Autorizaciones del SAR para numerar facturas. Solo una puede estar activa.">
        <a href="{{ route('cai.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nuevo CAI</a>
    </x-encabezado>

    @error('cai')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror
    @error('activo')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="listado">
        <form method="GET" action="{{ route('cai.index') }}" data-list-form data-region="cai-region"
              class="listado-filtros grid grid-cols-2 gap-3 lg:grid-cols-3" role="search" aria-label="Buscar CAI">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <div class="relative">
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Código CAI o 000-001-01"
                       class="campo pl-9">
                </div>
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
            <div class="col-span-full flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('cai.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="listado-estado"></p>

        <div id="cai-region" data-list-region>
            @include('cai._tabla')
        </div>
    </section>
@endsection
