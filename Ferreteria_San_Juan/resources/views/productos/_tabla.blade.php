@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="mb-2 text-sm text-tinta-suave">
    {{ $productos->total() }} {{ $productos->total() === 1 ? 'producto' : 'productos' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($productos->isEmpty())
    <p class="rounded border border-dashed border-linea p-6 text-center text-tinta-suave">
        No se encontraron productos con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de productos</caption>
            <thead>
                <tr>
                    <th scope="col">Código</th>
                    <th scope="col">Nombre</th>
                    <th scope="col">Categoría</th>
                    <th scope="col">Marca</th>
                    <th scope="col" class="text-right">Precio (L)</th>
                    <th scope="col" class="text-right">Existencia</th>
                    <th scope="col">Estado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($productos as $producto)
                    <tr>
                        <td class="font-mono">{{ $producto->codigo }}</td>
                        <td>{{ $producto->nombre }}</td>
                        <td>{{ $producto->categoria?->nombre ?? '—' }}</td>
                        <td>{{ $producto->marca?->nombre ?? 'Genérico' }}</td>
                        <td class="text-right">{{ number_format((float) $producto->precio_venta, 2) }}</td>
                        <td class="text-right">
                            {{ rtrim(rtrim(number_format((float) $producto->existencia, 2), '0'), '.') }}
                            {{ $producto->unidadMedida?->abreviatura }}
                            @if ($producto->bajoExistencia())
                                <span class="insignia ml-1 bg-amber-100 text-amber-800">Bajo mínimo</span>
                            @endif
                        </td>
                        <td>{{ $producto->estadoProducto?->nombre ?? '—' }}</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                @if ($papelera)
                                    @can('usar', 'productos.restore')
                                        <form method="POST" action="{{ route('productos.restore', $producto->id) }}">
                                            @csrf
                                            <button type="submit" class="tabla-accion text-green-800">Restaurar</button>
                                        </form>
                                    @endcan
                                @else
                                    <a href="{{ route('productos.show', $producto->id) }}" class="tabla-accion text-marca">Ver</a>
                                    @can('usar', 'productos.edit')
                                        <a href="{{ route('productos.edit', $producto->id) }}" class="tabla-accion text-marca">Editar</a>
                                    @endcan
                                    @can('usar', 'productos.destroy')
                                        <form method="POST" action="{{ route('productos.destroy', $producto->id) }}"
                                              onsubmit="return confirm('¿Enviar «{{ addslashes($producto->nombre) }}» a la papelera?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="tabla-accion text-red-700">Eliminar</button>
                                        </form>
                                    @endcan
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
