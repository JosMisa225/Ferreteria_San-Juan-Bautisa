@extends('layouts.app')

@section('title', 'Nueva dirección')

@section('content')
    <h1 class="mb-6 titulo">Nueva dirección de entrega</h1>

    <form method="POST" action="{{ route('direcciones.store') }}" class="space-y-6 tarjeta" novalidate>
        @csrf
        <div>
            <label for="cliente_id" class="etiqueta">Cliente <span class="text-red-600" aria-hidden="true">*</span></label>
            <select id="cliente_id" name="cliente_id" required
                    class="campo"
                    @error('cliente_id') aria-invalid="true" aria-describedby="cliente_id-error" @enderror>
                <option value="">— Seleccione —</option>
                @foreach ($clientes as $cliente)
                    <option value="{{ $cliente->id }}" @selected(old('cliente_id', $clienteId) == $cliente->id)>
                        {{ $cliente->nombreMostrar() }} · {{ $cliente->documento() }}
                    </option>
                @endforeach
            </select>
            @error('cliente_id')<p id="cliente_id-error" class="campo-error">{{ $message }}</p>@enderror
        </div>

        @include('direcciones._form')

        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar</button>
            <a href="{{ $clienteId ? route('clientes.show', $clienteId) : route('direcciones.index') }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
