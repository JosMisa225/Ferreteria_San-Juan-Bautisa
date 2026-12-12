@extends('layouts.app')

@section('title', 'Editar ajuste')

@section('content')
    <h1 class="mb-2 titulo">Editar ajuste #{{ $movimiento->id }}</h1>
    <p class="mb-6 text-sm text-tinta-suave">
        {{ $movimiento->tipo?->nombre }} de {{ (float) $movimiento->cantidad }} {{ $movimiento->producto?->unidadMedida?->abreviatura }}
        de {{ $movimiento->producto?->nombre }}. Solo se corrige el motivo; si el producto o la cantidad están mal, elimine el ajuste y registre otro.
    </p>

    <form method="POST" action="{{ route('inventario.update', $movimiento->id) }}" class="space-y-6 tarjeta" novalidate>
        @csrf
        @method('PUT')
        <div>
            <label for="observacion" class="etiqueta">Motivo <span class="text-red-600" aria-hidden="true">*</span></label>
            <input id="observacion" name="observacion" type="text" minlength="5" maxlength="255" required
                   value="{{ old('observacion', $movimiento->observacion) }}"
                   class="campo"
                   @error('observacion') aria-invalid="true" aria-describedby="observacion-error" @enderror>
            @error('observacion')<p id="observacion-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar cambios</button>
            <a href="{{ route('inventario.show', $movimiento->id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
