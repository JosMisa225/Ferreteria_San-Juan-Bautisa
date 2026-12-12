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
        <h2 class="mb-3 text-lg font-medium">Direcciones de entrega</h2>
        @forelse ($cliente->direcciones as $direccion)
            <p class="border-b border-gray-100 py-2">{{ $direccion->direccion }}, {{ $direccion->ciudad }}@if ($direccion->referencia) <span class="text-gray-500">({{ $direccion->referencia }})</span>@endif</p>
        @empty
            <p class="text-gray-500">Sin direcciones registradas.</p>
        @endforelse
    </section>

    <a href="{{ route('clientes.index') }}" class="mt-6 inline-block text-blue-700 hover:underline">← Volver al listado</a>
@endsection
