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

    {{-- Foto a la izquierda (cuadro fijo, la imagen completa sin recortar) y los datos a la derecha. --}}
    <div class="grid gap-6 tarjeta md:grid-cols-[minmax(0,18rem)_1fr] lg:grid-cols-[minmax(0,22rem)_1fr]">
        <div class="grid aspect-square place-items-center overflow-hidden rounded-lg border border-linea bg-white p-4">
            @if ($producto->imagen)
                <img src="{{ $producto->urlImagen() }}" alt="Foto de {{ $producto->nombre }}" class="size-full object-contain">
            @else
                <div class="flex flex-col items-center gap-2 text-tinta-suave">
                    <x-icono nombre="producto" class="size-12" />
                    <span class="text-sm">Sin foto</span>
                </div>
            @endif
        </div>

        <div class="min-w-0">
            <p class="font-mono text-sm text-tinta-suave">{{ $producto->codigo }} · {{ $producto->categoria?->nombre ?? 'Sin categoría' }}</p>
            <div class="mt-3 flex flex-wrap items-end gap-x-8 gap-y-3">
                <div>
                    <p class="text-sm text-tinta-suave">Precio de venta</p>
                    <p class="font-mono text-3xl font-semibold">L {{ number_format((float) $producto->precio_venta, 2) }}</p>
                </div>
                <div>
                    <p class="text-sm text-tinta-suave">Existencia</p>
                    <p class="flex items-center gap-2 text-xl font-semibold">
                        <span class="font-mono">{{ (float) $producto->existencia }}</span>
                        <span class="text-base font-normal">{{ $producto->unidadMedida?->abreviatura }}</span>
                        @if ($producto->bajoExistencia())
                            <span class="insignia bg-amber-100 text-amber-800">En o bajo el mínimo ({{ (float) $producto->existencia_minima }})</span>
                        @endif
                    </p>
                </div>
            </div>

            <dl class="mt-6 grid gap-x-6 gap-y-3 border-t border-linea pt-4 sm:grid-cols-2">
                @foreach ([
                    'Marca' => $producto->marca?->nombre ?? 'Sin marca',
                    'Modelo' => $producto->modelo ?? '—',
                    'Medida' => $producto->medida ?? '—',
                    'Unidad de medida' => $producto->unidadMedida ? "{$producto->unidadMedida->nombre} ({$producto->unidadMedida->abreviatura})" : '—',
                    'Estado' => $producto->estadoProducto?->nombre ?? '—',
                    'Existencia mínima' => (float) $producto->existencia_minima,
                    'Creado' => $producto->registradoPor(),
                    'Última edición' => $producto->editadoPor() ?? '—',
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
        </div>
    </div>

    <a href="{{ route('productos.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
