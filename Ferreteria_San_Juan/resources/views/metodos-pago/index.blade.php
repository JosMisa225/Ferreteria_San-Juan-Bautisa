@extends('layouts.app')

@section('title', 'Métodos de pago')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="titulo">Métodos de pago</h1>
            <p class="mt-1 text-tinta-suave">Formas de pago que se aceptan al vender y al entregar pedidos. Uno en la papelera deja de aparecer al cobrar, pero las ventas que ya lo usaron lo conservan.</p>
        </div>
        <a href="{{ route('metodos-pago.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nuevo método</a>
    </div>

    @error('metodo')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="tarjeta">
        <form method="GET" action="{{ route('metodos-pago.index') }}" data-list-form data-region="metodos-region"
              class="mb-2 grid grid-cols-2 gap-3 lg:grid-cols-3" role="search" aria-label="Buscar métodos de pago">
            <div class="col-span-2 lg:col-span-1">
                <label for="q" class="etiqueta">Buscar</label>
                <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="50" autocomplete="off"
                       placeholder="Nombre del método" class="campo">
            </div>
            <div class="col-span-full flex flex-wrap items-end gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('metodos-pago.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="mb-2 min-h-5 text-sm text-tinta-suave"></p>

        <div id="metodos-region" data-list-region>
            @include('metodos-pago._tabla')
        </div>
    </section>
@endsection
