@extends('layouts.app')

@section('title', 'Dirección')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Dirección de entrega</h1>
            <p class="mt-1 text-sm text-gray-600">
                Cliente: <a href="{{ route('clientes.show', $direccion->cliente_id) }}" class="text-blue-700 hover:underline">{{ $direccion->cliente?->nombreMostrar() }}</a>
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('direcciones.edit', $direccion->id) }}" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Editar</a>
            <form method="POST" action="{{ route('direcciones.destroy', $direccion->id) }}"
                  onsubmit="return confirm('¿Enviar esta dirección a la papelera?')">
                @csrf
                @method('DELETE')
                <input type="hidden" name="volver" value="cliente">
                <button type="submit" class="rounded border border-red-300 px-4 py-2 text-red-700 hover:bg-red-50">Eliminar</button>
            </form>
        </div>
    </div>

    <dl class="grid gap-x-6 gap-y-3 rounded bg-white p-6 shadow sm:grid-cols-3">
        @foreach ([
            'Dirección' => $direccion->direccion,
            'Ciudad' => $direccion->ciudad,
            'Referencia' => $direccion->referencia ?? '—',
            'Registrada' => $direccion->created_at?->format('d/m/Y H:i').' por usuario #'.$direccion->created_by,
            'Última edición' => $direccion->updated_by ? $direccion->updated_at?->format('d/m/Y H:i').' por usuario #'.$direccion->updated_by : '—',
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-gray-500">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <a href="{{ route('direcciones.index') }}" class="mt-6 inline-block text-blue-700 hover:underline">← Volver al listado</a>
@endsection
