@extends('layouts.app')

@section('title', 'Editar compra #'.$compra->id)

@section('content')
    <h1 class="mb-4 titulo">Editar compra #{{ $compra->id }}</h1>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,20rem)] lg:items-start">
        <form method="POST" action="{{ route('compras.update', $compra->id) }}" class="tarjeta" novalidate>
            @csrf
            @method('PUT')
            <h2 class="mb-3 flex items-center gap-2 text-sm font-semibold tracking-wide uppercase"><x-icono nombre="documento" class="size-4 text-acero-medio" /> Documento y recepción</h2>
            <div class="grid gap-x-4 gap-y-3 md:grid-cols-2">
                @include('compras._encabezado')
            </div>
            <div class="mt-5 flex flex-wrap gap-2 border-t border-linea pt-4">
                <button type="submit" class="btn btn-primario">Guardar cambios</button>
                <a href="{{ route('compras.show', $compra->id) }}" class="btn btn-secundario">Cancelar</a>
            </div>
        </form>

        <aside class="rounded-xl border border-linea bg-superficie-2 p-4 text-sm" aria-label="Datos que no se editan">
            <dl class="space-y-3">
                <x-dato etiqueta="Proveedor">{{ $compra->proveedor?->empresa?->razon_social }}</x-dato>
                <x-dato etiqueta="Costo total" mono>L {{ number_format($compra->calcularTotal(), 2) }}</x-dato>
                <x-dato etiqueta="Productos">{{ $compra->detalles->count() }}</x-dato>
            </dl>
            <p class="mt-3 border-t border-linea pt-3 text-xs text-tinta-suave">El proveedor y los productos no se cambian porque ya movieron el inventario; si están mal, elimine la compra y regístrela de nuevo.</p>
        </aside>
    </div>
@endsection
