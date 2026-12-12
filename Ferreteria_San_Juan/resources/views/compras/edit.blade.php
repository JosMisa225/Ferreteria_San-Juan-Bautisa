@extends('layouts.app')

@section('title', 'Editar compra #'.$compra->id)

@section('content')
    <h1 class="mb-2 titulo">Editar compra #{{ $compra->id }}</h1>
    <p class="mb-6 text-sm text-tinta-suave">
        Proveedor: {{ $compra->proveedor?->empresa?->razon_social }} · Total L {{ number_format($compra->calcularTotal(), 2) }}.
        El proveedor y los productos no se cambian porque ya movieron el inventario; si están mal, elimine la compra y regístrela de nuevo.
    </p>

    <form method="POST" action="{{ route('compras.update', $compra->id) }}" class="space-y-6 tarjeta" novalidate>
        @csrf
        @method('PUT')
        <div class="grid gap-4 sm:grid-cols-2">
            @include('compras._encabezado')
        </div>
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar cambios</button>
            <a href="{{ route('compras.show', $compra->id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
