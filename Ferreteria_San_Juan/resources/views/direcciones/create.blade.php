@extends('layouts.app')

@section('title', 'Nueva dirección')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold">Nueva dirección de entrega</h1>

    <form method="POST" action="{{ route('direcciones.store') }}" class="space-y-6 rounded bg-white p-6 shadow" novalidate>
        @csrf
        <div>
            <label for="cliente_id" class="mb-1 block text-sm font-medium">Cliente <span class="text-red-600" aria-hidden="true">*</span></label>
            <select id="cliente_id" name="cliente_id" required
                    class="w-full rounded border px-3 py-2 focus:border-blue-500 focus:outline-none {{ $errors->has('cliente_id') ? 'border-red-500' : 'border-gray-300' }}"
                    @error('cliente_id') aria-invalid="true" aria-describedby="cliente_id-error" @enderror>
                <option value="">— Seleccione —</option>
                @foreach ($clientes as $cliente)
                    <option value="{{ $cliente->id }}" @selected(old('cliente_id', $clienteId) == $cliente->id)>
                        {{ $cliente->nombreMostrar() }} · {{ $cliente->documento() }}
                    </option>
                @endforeach
            </select>
            @error('cliente_id')<p id="cliente_id-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        @include('direcciones._form')

        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Guardar</button>
            <a href="{{ $clienteId ? route('clientes.show', $clienteId) : route('direcciones.index') }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Cancelar</a>
        </div>
    </form>
@endsection
