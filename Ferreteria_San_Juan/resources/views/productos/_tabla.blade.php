@php
    $papelera = ($filtros['ver'] ?? null) === 'eliminados';
    $cantidad = fn ($valor) => rtrim(rtrim(number_format((float) $valor, 2), '0'), '.');
@endphp

<div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-sm text-tinta-suave">
    <p>
        <span class="font-medium text-tinta">{{ number_format($productos->total()) }}</span>
        {{ $productos->total() === 1 ? 'producto' : 'productos' }}{{ $papelera ? ' en la papelera' : '' }}
    </p>
    @if ($productos->total() > 0)
        <p>Mostrando {{ $productos->firstItem() }}–{{ $productos->lastItem() }}</p>
    @endif
</div>

@if ($productos->isEmpty())
    <div class="mx-4 mb-4 flex flex-col items-center gap-2 rounded-lg border border-dashed border-linea-fuerte px-6 py-10 text-center text-tinta-suave">
        <x-icono nombre="producto" class="size-8 text-slate-400" />
        <p class="font-medium text-tinta">No se encontraron productos con esos criterios.</p>
        <p class="text-sm">Pruebe con otra búsqueda o limpie los filtros.</p>
    </div>
@else
    <div class="overflow-x-auto border-t border-linea">
        <table class="tabla">
            <caption class="sr-only">Listado de productos</caption>
            <thead>
                <tr>
                    <th scope="col" class="pl-4">Producto</th>
                    <th scope="col">Categoría</th>
                    <th scope="col" class="hidden 2xl:table-cell">Marca</th>
                    <th scope="col" class="text-right">Precio (L)</th>
                    <th scope="col" class="text-right">Existencia</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="pr-4 text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($productos as $producto)
                    @php
                        $agotado = (float) $producto->existencia <= 0;
                        $bajo = ! $agotado && $producto->bajoExistencia();
                        $activo = $producto->estadoProducto?->nombre === 'Activo';
                    @endphp
                    <tr>
                        <td class="py-2 pl-4">
                            <div class="flex min-w-52 items-center gap-3">
                                @if ($producto->imagen)
                                    <img src="{{ $producto->urlImagen() }}" alt="" loading="lazy" class="size-9 shrink-0 rounded-md border border-linea object-cover">
                                @else
                                    <span class="grid size-9 shrink-0 place-items-center rounded-md bg-slate-100 text-slate-400" aria-hidden="true"><x-icono nombre="producto" class="size-4" /></span>
                                @endif
                                <div class="min-w-0">
                                    <a href="{{ route('productos.show', $producto->id) }}" class="block font-medium text-tinta hover:text-marca hover:underline">{{ $producto->nombre }}</a>
                                    <span class="font-mono text-xs text-tinta-suave">{{ $producto->codigo }}</span>
                                    <span class="text-xs text-tinta-suave">
                                        <span class="2xl:hidden">· {{ $producto->marca?->nombre ?? 'Genérico' }}</span>
                                        @if ($producto->modelo || $producto->medida)· {{ collect([$producto->modelo, $producto->medida])->filter()->join(' · ') }}@endif
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap">{{ $producto->categoria?->nombre ?? '—' }}</td>
                        <td class="hidden whitespace-nowrap 2xl:table-cell">{{ $producto->marca?->nombre ?? 'Genérico' }}</td>
                        <td class="text-right font-medium whitespace-nowrap">{{ number_format((float) $producto->precio_venta, 2) }}</td>
                        <td class="text-right whitespace-nowrap">
                            <span @class(['font-medium', 'text-red-700' => $agotado, 'text-amber-800' => $bajo])>{{ $cantidad($producto->existencia) }}</span>
                            <span class="text-xs text-tinta-suave">{{ $producto->unidadMedida?->abreviatura }}</span>
                            @if ($agotado)
                                <span class="insignia insignia-punto ml-1 bg-red-50 text-red-700">Sin existencia</span>
                            @elseif ($bajo)
                                <span class="insignia insignia-punto ml-1 bg-amber-50 text-amber-800" title="Mínimo: {{ $cantidad($producto->existencia_minima) }}">Bajo mínimo</span>
                            @endif
                        </td>
                        <td>
                            <span @class(['insignia insignia-punto', 'bg-green-50 text-green-800' => $activo, 'bg-slate-100 text-slate-700' => ! $activo])>
                                {{ $producto->estadoProducto?->nombre ?? '—' }}
                            </span>
                        </td>
                        <td class="pr-4">
                            <div class="flex justify-end gap-0.5">
                                @if ($papelera)
                                    @can('usar', 'productos.restore')
                                        <form method="POST" action="{{ route('productos.restore', $producto->id) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-secundario min-h-9 px-3 text-green-800"><x-icono nombre="restaurar" class="size-4" /> Restaurar</button>
                                        </form>
                                    @endcan
                                @else
                                    <a href="{{ route('productos.show', $producto->id) }}" class="btn-icono" title="Ver">
                                        <x-icono nombre="ojo" /><span class="sr-only">Ver {{ $producto->nombre }}</span>
                                    </a>
                                    @can('usar', 'productos.edit')
                                        <a href="{{ route('productos.edit', $producto->id) }}" class="btn-icono hover:text-marca" title="Editar">
                                            <x-icono nombre="lapiz" /><span class="sr-only">Editar {{ $producto->nombre }}</span>
                                        </a>
                                    @endcan
                                    @can('usar', 'productos.destroy')
                                        <form method="POST" action="{{ route('productos.destroy', $producto->id) }}"
                                              onsubmit="return confirm('¿Enviar «{{ addslashes($producto->nombre) }}» a la papelera? Se puede restaurar desde «Ver eliminados».')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-icono hover:bg-red-50 hover:text-red-700" title="Eliminar">
                                                <x-icono nombre="papelera" /><span class="sr-only">Eliminar {{ $producto->nombre }}</span>
                                            </button>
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

    @if ($productos->hasPages())
        <div class="border-t border-linea px-4 py-3">
            {{ $productos->links() }}
        </div>
    @endif
@endif
