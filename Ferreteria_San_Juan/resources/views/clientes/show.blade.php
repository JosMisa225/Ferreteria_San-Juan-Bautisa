@extends('layouts.app')

@section('title', $cliente->nombreMostrar())

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">{{ $cliente->nombreMostrar() }}</h1>
            <p class="text-gray-600">Cliente {{ $cliente->tipo() === 'natural' ? 'natural' : 'jurídico' }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('clientes.edit', $cliente->id) }}" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Editar</a>
            <form method="POST" action="{{ route('clientes.destroy', $cliente->id) }}"
                  onsubmit="return confirm('¿Enviar este cliente a la papelera?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded border border-red-300 px-4 py-2 text-red-700 hover:bg-red-50">Eliminar</button>
            </form>
        </div>
    </div>

    @php
        $datos = $cliente->persona
            ? [
                'DNI' => $cliente->persona->dni,
                'RTN' => $cliente->persona->rtn,
                'Nombre' => $cliente->persona->nombre,
                'Apellido' => $cliente->persona->apellido,
                'Sexo' => ['M' => 'Masculino', 'F' => 'Femenino'][$cliente->persona->sexo] ?? null,
                'Correo' => $cliente->persona->correo,
            ]
            : [
                'Razón social' => $cliente->empresa?->razon_social,
                'RTN' => $cliente->empresa?->rtn,
                'Correo' => $cliente->empresa?->correo,
                'Dirección' => $cliente->empresa?->direccion,
            ];
        $datos['Registrado'] = $cliente->created_at?->format('d/m/Y H:i').' por usuario #'.$cliente->created_by;
        $datos['Última edición'] = $cliente->updated_by ? $cliente->updated_at?->format('d/m/Y H:i').' por usuario #'.$cliente->updated_by : null;
    @endphp

    <dl class="grid gap-x-6 gap-y-3 rounded bg-white p-6 shadow sm:grid-cols-2">
        @foreach ($datos as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-gray-500">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor ?? '—' }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="mt-6 rounded bg-white p-6 shadow">
        <h2 class="mb-3 text-lg font-medium">Teléfonos</h2>
        <p>{{ implode(', ', $cliente->numerosTelefono()) ?: 'Sin teléfonos registrados.' }}</p>
        <p class="mt-1 text-xs text-gray-500">Se cambian desde «Editar».</p>
    </section>

    <section class="mt-6 rounded bg-white p-6 shadow">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-medium">Direcciones de entrega</h2>
            <a href="{{ route('direcciones.create', ['cliente_id' => $cliente->id]) }}" class="rounded border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-50">+ Agregar dirección</a>
        </div>
        @error('direccion')<p class="mb-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
        @forelse ($cliente->direcciones as $direccion)
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 py-2">
                <p>{{ $direccion->direccion }}, {{ $direccion->ciudad }}@if ($direccion->referencia) <span class="text-gray-500">({{ $direccion->referencia }})</span>@endif</p>
                <div class="flex gap-3 text-sm">
                    <a href="{{ route('direcciones.edit', $direccion->id) }}" class="text-blue-700 hover:underline">Editar</a>
                    <form method="POST" action="{{ route('direcciones.destroy', $direccion->id) }}"
                          onsubmit="return confirm('¿Enviar esta dirección a la papelera?')">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="volver" value="cliente">
                        <button type="submit" class="text-red-700 hover:underline">Eliminar</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-gray-500">Sin direcciones registradas.</p>
        @endforelse
        @if ($cliente->direcciones->isNotEmpty())
            <a href="{{ route('direcciones.index', ['cliente_id' => $cliente->id, 'ver' => 'eliminados']) }}" class="mt-2 inline-block text-xs text-gray-500 hover:underline">Ver direcciones en la papelera</a>
        @endif
    </section>

    <a href="{{ route('clientes.index') }}" class="mt-6 inline-block text-blue-700 hover:underline">← Volver al listado</a>
@endsection
