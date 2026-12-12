@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="mb-2 text-sm text-gray-600">
    {{ $productos->total() }} {{ $productos->total() === 1 ? 'producto' : 'productos' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($productos->isEmpty())
    <p class="rounded border border-dashed border-gray-300 p-6 text-center text-gray-500">
        No se encontraron productos con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <caption class="sr-only">Listado de productos</caption>
            <thead class="bg-gray-50 text-left">
                <tr>
                    <th scope="col" class="px-3 py-2">Código</th>
                    <th scope="col" class="px-3 py-2">Nombre</th>
                    <th scope="col" class="px-3 py-2">Categoría</th>
                    <th scope="col" class="px-3 py-2">Marca</th>
                    <th scope="col" class="px-3 py-2 text-right">Precio (L)</th>
                    <th scope="col" class="px-3 py-2 text-right">Existencia</th>
                    <th scope="col" class="px-3 py-2">Estado</th>
                    <th scope="col" class="px-3 py-2"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($productos as $producto)
                    <tr>
                        <td class="px-3 py-2 font-mono">{{ $producto->codigo }}</td>
                        <td class="px-3 py-2">{{ $producto->nombre }}</td>
                        <td class="px-3 py-2">{{ $producto->categoria?->nombre ?? '—' }}</td>
                        <td class="px-3 py-2">{{ $producto->marca?->nombre ?? 'Genérico' }}</td>
                        <td class="px-3 py-2 text-right">{{ number_format((float) $producto->precio_venta, 2) }}</td>
                        <td class="px-3 py-2 text-right">
                            {{ rtrim(rtrim(number_format((float) $producto->existencia, 2), '0'), '.') }}
                            {{ $producto->unidadMedida?->abreviatura }}
                            @if ($producto->bajoExistencia())
                                <span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800">Bajo mínimo</span>
                            @endif
                        </td>
                        <td class="px-3 py-2">{{ $producto->estadoProducto?->nombre ?? '—' }}</td>
                        <td class="px-3 py-2">
                            <div class="flex justify-end gap-2">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('productos.restore', $producto->id) }}">
                                        @csrf
                                        <button type="submit" class="text-green-700 hover:underline">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('productos.show', $producto->id) }}" class="text-blue-700 hover:underline">Ver</a>
                                    <a href="{{ route('productos.edit', $producto->id) }}" class="text-blue-700 hover:underline">Editar</a>
                                    <form method="POST" action="{{ route('productos.destroy', $producto->id) }}"
                                          onsubmit="return confirm('¿Enviar «{{ addslashes($producto->nombre) }}» a la papelera?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-700 hover:underline">Eliminar</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $productos->links() }}
    </div>
@endif
