@extends('layouts.app')

@section('title', 'Editar ajuste')

@section('content')
    <h1 class="mb-2 text-2xl font-semibold">Editar ajuste #{{ $movimiento->id }}</h1>
    <p class="mb-6 text-sm text-gray-600">
        {{ $movimiento->tipo?->nombre }} de {{ (float) $movimiento->cantidad }} {{ $movimiento->producto?->unidadMedida?->abreviatura }}
        de {{ $movimiento->producto?->nombre }}. Solo se corrige el motivo; si el producto o la cantidad están mal, elimine el ajuste y registre otro.
    </p>

    <form method="POST" action="{{ route('inventario.update', $movimiento->id) }}" class="space-y-6 rounded bg-white p-6 shadow" novalidate>
        @csrf
        @method('PUT')
        <div>
            <label for="observacion" class="mb-1 block text-sm font-medium">Motivo <span class="text-red-600" aria-hidden="true">*</span></label>
            <input id="observacion" name="observacion" type="text" minlength="5" maxlength="255" required
                   value="{{ old('observacion', $movimiento->observacion) }}"
                   class="w-full rounded border px-3 py-2 focus:border-blue-500 focus:outline-none {{ $errors->has('observacion') ? 'border-red-500' : 'border-gray-300' }}"
                   @error('observacion') aria-invalid="true" aria-describedby="observacion-error" @enderror>
            @error('observacion')<p id="observacion-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Guardar cambios</button>
            <a href="{{ route('inventario.show', $movimiento->id) }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Cancelar</a>
        </div>
    </form>
@endsection
