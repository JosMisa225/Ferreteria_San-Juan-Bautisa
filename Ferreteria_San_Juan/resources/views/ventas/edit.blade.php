@extends('layouts.app')

@section('title', 'Editar venta')

@section('content')
    <h1 class="mb-1 titulo">Editar venta <span class="font-mono text-tinta-suave">#{{ $venta->id }}</span></h1>
    <p class="mb-4 max-w-3xl text-sm text-tinta-suave">Los productos y montos no se modifican. Total: <span class="font-mono font-medium text-tinta">L {{ number_format($venta->total, 2) }}</span>.</p>

    <form method="POST" action="{{ route('ventas.update', $venta->id) }}" class="max-w-3xl space-y-5" novalidate>
        @csrf
        @method('PUT')
        <x-seccion titulo="Cobro" icono="billete">
        @include('ventas._pago', ['venta' => $venta, 'total' => (float) $venta->total])
        </x-seccion>
        <x-seccion titulo="Observación" icono="documento">
        <div>
            <label for="observacion" class="sr-only">Observación</label>
            <textarea id="observacion" name="observacion" rows="2" maxlength="255" class="campo"
                      @error('observacion') aria-invalid="true" aria-describedby="observacion-error" @enderror>{{ old('observacion', $venta->observacion) }}</textarea>
            @error('observacion')<p id="observacion-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
        </x-seccion>
        <x-form-acciones boton="Guardar cambios" :cancelar="route('ventas.show', $venta->id)" />
    </form>
@endsection
