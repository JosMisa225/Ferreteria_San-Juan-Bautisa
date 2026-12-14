@extends('layouts.app')

@section('title', 'Nuevo ajuste de inventario')

@section('content')
    <h1 class="mb-1 titulo">Nuevo ajuste de inventario</h1>
    <p class="mb-4 max-w-3xl text-sm text-tinta-suave">
        Cuente el producto y escriba cuántos hay realmente. El sistema compara con su existencia y registra la diferencia
        (sobrante o faltante). Las compras y las ventas ajustan solas: esto es para lo demás.
    </p>

    @php
        $elegido = app(\App\Queries\BuscadorQuery::class)->productosDeLineas([['producto_id' => old('producto_id', $productoId)]])->first();
        $motivo = old('motivo', 'Conteo físico');
    @endphp

    <form method="POST" action="{{ route('inventario.store') }}" class="max-w-4xl space-y-5" data-form-ajuste novalidate>
        @csrf

        <x-seccion titulo="Conteo físico" icono="balanza" descripcion="Producto contado y cantidad real en bodega.">

        <div>
            <label for="producto_id" class="etiqueta">Producto <span class="text-red-600" aria-hidden="true">*</span></label>
            <x-buscador name="producto_id" id="producto_id" :url="route('buscar.productos')" :elegido="$elegido" :error="$errors->first('producto_id')" requerido
                        placeholder="Busque por código o nombre" />
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            <div>
                <p class="etiqueta">Según el sistema</p>
                <p class="campo bg-slate-50 text-right font-mono" data-ajuste-sistema>{{ $elegido ? (float) $elegido['datos']['existencia'].' '.$elegido['datos']['unidad'] : '—' }}</p>
            </div>
            <div>
                <label for="existencia_real" class="etiqueta">¿Cuántos hay realmente? <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="existencia_real" name="existencia_real" type="text" inputmode="decimal" data-numero required
                       value="{{ old('existencia_real') }}" class="campo text-right"
                       aria-describedby="existencia_real-diferencia @error('existencia_real') existencia_real-error @enderror"
                       @error('existencia_real') aria-invalid="true" @enderror>
                @error('existencia_real')<p id="existencia_real-error" class="campo-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <p class="etiqueta">Diferencia</p>
                <p id="existencia_real-diferencia" class="campo bg-slate-50 text-right text-sm font-medium" data-ajuste-diferencia aria-live="polite">—</p>
            </div>
        </div>
        </x-seccion>

        <x-seccion titulo="Motivo" icono="documento" descripcion="Por qué la existencia no coincide.">
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="motivo" class="etiqueta">Motivo <span class="text-red-600" aria-hidden="true">*</span></label>
                <select id="motivo" name="motivo" required class="campo" data-ajuste-motivo
                        @error('motivo') aria-invalid="true" aria-describedby="motivo-error" @enderror>
                    @foreach (config('ferreteria.motivos_ajuste') as $opcion)
                        <option value="{{ $opcion }}" @selected($motivo === $opcion)>{{ $opcion }}</option>
                    @endforeach
                </select>
                @error('motivo')<p id="motivo-error" class="campo-error">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="detalle" class="etiqueta">Detalle <span class="text-red-600 {{ $motivo === 'Otro' ? '' : 'hidden' }}" aria-hidden="true" data-ajuste-requerido>*</span></label>
                <input id="detalle" name="detalle" type="text" maxlength="200" value="{{ old('detalle') }}"
                       placeholder="Ej.: dos bolsas rotas al descargar" class="campo"
                       @error('detalle') aria-invalid="true" aria-describedby="detalle-error" @enderror>
                @error('detalle')<p id="detalle-error" class="campo-error">{{ $message }}</p>@enderror
            </div>
        </div>
        </x-seccion>

        <x-form-acciones boton="Registrar ajuste" :cancelar="route('inventario.index')" />
    </form>
@endsection
