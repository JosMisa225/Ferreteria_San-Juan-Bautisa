@extends('layouts.app')

@section('title', $producto->nombre)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">{{ $producto->nombre }}</h1>
        <div class="flex gap-2">
            <a href="{{ route('inventario.index', ['producto_id' => $producto->id]) }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Ver kardex</a>
            <a href="{{ route('productos.edit', $producto->id) }}" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Editar</a>
            <form method="POST" action="{{ route('productos.destroy', $producto->id) }}"
                  onsubmit="return confirm('¿Enviar este producto a la papelera?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded border border-red-300 px-4 py-2 text-red-700 hover:bg-red-50">Eliminar</button>
            </form>
        </div>
    </div>

    <dl class="grid gap-x-6 gap-y-3 rounded bg-white p-6 shadow sm:grid-cols-2">
        @foreach ([
            'Código' => $producto->codigo,
            'Categoría' => $producto->categoria?->nombre ?? '—',
            'Marca' => $producto->marca?->nombre ?? 'Genérico',
            'Modelo' => $producto->modelo ?? '—',
            'Medida' => $producto->medida ?? '—',
            'Unidad de medida' => $producto->unidadMedida ? "{$producto->unidadMedida->nombre} ({$producto->unidadMedida->abreviatura})" : '—',
            'Estado' => $producto->estadoProducto?->nombre ?? '—',
            'Precio de venta' => 'L '.number_format((float) $producto->precio_venta, 2),
            'Existencia' => $producto->existencia.($producto->bajoExistencia() ? ' (en o bajo el mínimo)' : ''),
            'Existencia mínima' => $producto->existencia_minima,
            'Creado' => $producto->created_at?->format('d/m/Y H:i').' por usuario #'.$producto->created_by,
            'Última edición' => $producto->updated_by ? $producto->updated_at?->format('d/m/Y H:i').' por usuario #'.$producto->updated_by : '—',
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-gray-500">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
        <div class="sm:col-span-2">
            <dt class="text-sm text-gray-500">Descripción</dt>
            <dd class="whitespace-pre-line">{{ $producto->descripcion ?? '—' }}</dd>
        </div>
    </dl>

    <a href="{{ route('productos.index') }}" class="mt-6 inline-block text-blue-700 hover:underline">← Volver al listado</a>
@endsection
