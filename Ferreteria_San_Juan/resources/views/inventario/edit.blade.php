@extends('layouts.app')

@section('title', 'Editar ajuste')

@section('content')
    <h1 class="mb-1 titulo">Editar ajuste #{{ $movimiento->id }}</h1>
    <p class="mb-4 max-w-3xl text-sm text-tinta-suave">
        {{ $movimiento->tipo?->nombre }} de {{ (float) $movimiento->cantidad }} {{ $movimiento->producto?->unidadMedida?->abreviatura }}
        de {{ $movimiento->producto?->nombre }}. Solo se corrige el motivo; si el producto o la cantidad están mal, elimine el ajuste y registre otro.
    </p>

    <form method="POST" action="{{ route('inventario.update', $movimiento->id) }}" class="max-w-3xl space-y-5" novalidate>
        @csrf
        @method('PUT')
        <x-seccion titulo="Motivo del ajuste" icono="documento">
        <div>
            <label for="observacion" class="etiqueta">Motivo <span class="text-red-600" aria-hidden="true">*</span></label>
            <input id="observacion" name="observacion" type="text" minlength="5" maxlength="255" required
                   value="{{ old('observacion', $movimiento->observacion) }}"
                   class="campo"
                   @error('observacion') aria-invalid="true" aria-describedby="observacion-error" @enderror>
            @error('observacion')<p id="observacion-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
        </x-seccion>
        <x-form-acciones boton="Guardar cambios" :cancelar="route('inventario.show', $movimiento->id)" />
    </form>
@endsection
