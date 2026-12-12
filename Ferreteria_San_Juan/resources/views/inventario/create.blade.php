@extends('layouts.app')

@section('title', 'Nuevo ajuste de inventario')

@section('content')
    <h1 class="mb-2 text-2xl font-semibold">Nuevo ajuste de inventario</h1>
    <p class="mb-6 text-sm text-gray-600">
        Para correcciones que no vienen de una compra ni de una venta: conteo físico, merma, producto dañado, existencia inicial.
    </p>

    @php
        $campo = 'w-full rounded border px-3 py-2 focus:border-blue-500 focus:outline-none';
        $borde = fn ($nombre) => $errors->has($nombre) ? 'border-red-500' : 'border-gray-300';
        $sentido = old('sentido', 'entrada');
    @endphp

    <form method="POST" action="{{ route('inventario.store') }}" class="space-y-6 rounded bg-white p-6 shadow" novalidate>
        @csrf

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="producto_id" class="mb-1 block text-sm font-medium">Producto <span class="text-red-600" aria-hidden="true">*</span></label>
                <select id="producto_id" name="producto_id" required class="{{ $campo }} {{ $borde('producto_id') }}"
                        @error('producto_id') aria-invalid="true" aria-describedby="producto_id-error" @enderror>
                    <option value="">— Seleccione —</option>
                    @foreach ($productos as $p)
                        <option value="{{ $p->id }}" @selected(old('producto_id', $productoId) == $p->id)>
                            {{ $p->codigo }} · {{ $p->nombre }} — hay {{ (float) $p->existencia }} {{ $p->unidadMedida?->abreviatura }}
                        </option>
                    @endforeach
                </select>
                @error('producto_id')<p id="producto_id-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="cantidad" class="mb-1 block text-sm font-medium">Cantidad <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="cantidad" name="cantidad" type="number" step="0.01" min="0.01" required value="{{ old('cantidad') }}"
                       class="{{ $campo }} {{ $borde('cantidad') }} text-right"
                       @error('cantidad') aria-invalid="true" aria-describedby="cantidad-error" @enderror>
                @error('cantidad')<p id="cantidad-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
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
            @error('sentido')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </fieldset>

        <div>
            <label for="observacion" class="mb-1 block text-sm font-medium">Motivo <span class="text-red-600" aria-hidden="true">*</span></label>
            <input id="observacion" name="observacion" type="text" minlength="5" maxlength="255" required value="{{ old('observacion') }}"
                   placeholder="Ej.: Conteo físico del 12/12, 2 unidades dañadas"
                   class="{{ $campo }} {{ $borde('observacion') }}"
                   @error('observacion') aria-invalid="true" aria-describedby="observacion-error" @enderror>
            @error('observacion')<p id="observacion-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Registrar ajuste</button>
            <a href="{{ route('inventario.index') }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Cancelar</a>
        </div>
    </form>
@endsection
