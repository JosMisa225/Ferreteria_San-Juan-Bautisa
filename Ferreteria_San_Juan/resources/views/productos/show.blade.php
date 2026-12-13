@extends('layouts.app')

@section('title', $producto->nombre)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="titulo">{{ $producto->nombre }}</h1>
        <div class="flex flex-wrap gap-2">
            @can('usar', 'inventario.index')
                <a href="{{ route('inventario.index', ['producto_id' => $producto->id]) }}" class="btn btn-secundario">Ver kardex</a>
            @endcan
            @can('usar', 'productos.edit')
                <a href="{{ route('productos.edit', $producto->id) }}" class="btn btn-primario">Editar</a>
            @endcan
            @can('usar', 'productos.destroy')
                <form method="POST" action="{{ route('productos.destroy', $producto->id) }}"
                      onsubmit="return confirm('¿Enviar este producto a la papelera?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-peligro">Eliminar</button>
                </form>
            @endcan
        </div>
    </div>

    @if ($producto->imagen)
        <img src="{{ $producto->urlImagen() }}" alt="Foto de {{ $producto->nombre }}"
             class="mb-6 max-h-64 w-full max-w-sm rounded-lg border border-slate-200 bg-white object-contain">
    @endif

    <dl class="grid gap-x-6 gap-y-3 tarjeta sm:grid-cols-2">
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
                <dt class="text-sm text-tinta-suave">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
        <div class="sm:col-span-2">
            <dt class="text-sm text-tinta-suave">Descripción</dt>
            <dd class="whitespace-pre-line">{{ $producto->descripcion ?? '—' }}</dd>
        </div>
    </dl>

    <a href="{{ route('productos.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
