@extends('layouts.app')

@section('title', 'Nuevo ajuste de inventario')

@section('content')
    <h1 class="mb-2 titulo">Nuevo ajuste de inventario</h1>
    <p class="mb-6 text-sm text-tinta-suave">
        Para correcciones que no vienen de una compra ni de una venta: conteo físico, merma, producto dañado, existencia inicial.
    </p>

    @php
        $sentido = old('sentido', 'entrada');
    @endphp

    <form method="POST" action="{{ route('inventario.store') }}" class="space-y-6 tarjeta" novalidate>
        @csrf

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="producto_id" class="etiqueta">Producto <span class="text-red-600" aria-hidden="true">*</span></label>
                <x-buscador name="producto_id" id="producto_id" :url="route('buscar.productos')" :elegido="app(\App\Queries\BuscadorQuery::class)->productosDeLineas([['producto_id' => old('producto_id', $productoId)]])->first()" :error="$errors->first('producto_id')" requerido
                            placeholder="Busque por código o nombre" />
            </div>
            <div>
                <label for="cantidad" class="etiqueta">Cantidad <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="cantidad" name="cantidad" type="number" step="0.01" min="0.01" required value="{{ old('cantidad') }}"
                       class="campo text-right"
                       @error('cantidad') aria-invalid="true" aria-describedby="cantidad-error" @enderror>
                @error('cantidad')<p id="cantidad-error" class="campo-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <fieldset>
            <legend class="mb-2 text-sm font-medium">Tipo de ajuste <span class="text-red-600" aria-hidden="true">*</span></legend>
            <div class="flex flex-wrap gap-6">
                <label class="flex items-center gap-2">
                    <input type="radio" name="sentido" value="entrada" @checked($sentido === 'entrada')>
                    Ajuste positivo (suma a la existencia)
                </label>
                <label class="flex items-center gap-2">
                    <input type="radio" name="sentido" value="salida" @checked($sentido === 'salida')>
                    Ajuste negativo (resta de la existencia)
                </label>
            </div>
            @error('sentido')<p class="campo-error">{{ $message }}</p>@enderror
        </fieldset>

        <div>
            <label for="observacion" class="etiqueta">Motivo <span class="text-red-600" aria-hidden="true">*</span></label>
            <input id="observacion" name="observacion" type="text" minlength="5" maxlength="255" required value="{{ old('observacion') }}"
                   placeholder="Ej.: Conteo físico del 12/12, 2 unidades dañadas"
                   class="campo"
                   @error('observacion') aria-invalid="true" aria-describedby="observacion-error" @enderror>
            @error('observacion')<p id="observacion-error" class="campo-error">{{ $message }}</p>@enderror
        </div>

        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Registrar ajuste</button>
            <a href="{{ route('inventario.index') }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
