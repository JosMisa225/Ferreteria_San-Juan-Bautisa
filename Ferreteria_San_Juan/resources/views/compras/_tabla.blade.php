@php
    $papelera = ($filtros['ver'] ?? null) === 'eliminados';
@endphp

<p class="listado-resumen">
    {{ $compras->total() }} {{ $compras->total() === 1 ? 'compra' : 'compras' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($compras->isEmpty())
    <p class="listado-vacio">
        No se encontraron compras con esos criterios.
    </p>
@else
    <div class="listado-tabla overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de compras</caption>
            <thead>
                <tr>
                    <th scope="col">N.º</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Proveedor y factura</th>
                    <th scope="col" class="text-right">Productos</th>
                    <th scope="col" class="text-right">Costo total (L)</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($compras as $compra)
                    <tr>
                        <td class="font-mono">@if ($papelera)#{{ $compra->id }}@else<a href="{{ route('compras.show', $compra->id) }}" class="enlace">#{{ $compra->id }}</a>@endif</td>
                        <td class="whitespace-nowrap">{{ $compra->fecha?->format('d/m/Y') }} <span class="text-xs text-tinta-suave">{{ $compra->fecha?->format('H:i') }}</span></td>
                        <td>
                            <span class="block font-medium">{{ $compra->proveedor?->empresa?->razon_social }}</span>
                            <span class="block font-mono text-xs text-tinta-suave">{{ $compra->numero_factura_proveedor }}</span>
                        </td>
                        <td class="text-right tabular-nums">{{ $compra->detalles_count }}</td>
                        <td class="text-right font-mono font-semibold">{{ number_format((float) $compra->total_calculado, 2) }}</td>
                        <td>
                            <div class="acciones">
                                @if ($papelera)
                                    @can('usar', 'compras.restore')
                                        <form method="POST" action="{{ route('compras.restore', $compra->id) }}"
                                              onsubmit="return confirm('¿Restaurar la compra #{{ $compra->id }}? Su mercadería se sumará de nuevo al inventario.')">
                                            @csrf
                                            <button type="submit" class="btn btn-secundario btn-restaurar"><x-icono nombre="restaurar" class="size-4" /> Restaurar</button>
                                        </form>
                                    @endcan
                                @else
                                    <a href="{{ route('compras.show', $compra->id) }}" class="btn-icono" title="Ver"><x-icono nombre="ojo" /><span class="sr-only">Ver</span></a>
                                    @can('usar', 'compras.edit')
                                        <a href="{{ route('compras.edit', $compra->id) }}" class="btn-icono hover:text-marca" title="Editar"><x-icono nombre="lapiz" /><span class="sr-only">Editar</span></a>
                                    @endcan
                                    @can('usar', 'compras.destroy')
                                        <form method="POST" action="{{ route('compras.destroy', $compra->id) }}"
                                              onsubmit="return confirm('¿Enviar la compra #{{ $compra->id }} a la papelera? Su mercadería se restará del inventario.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-icono hover:bg-red-50 hover:text-red-700" title="Eliminar"><x-icono nombre="papelera" /><span class="sr-only">Eliminar</span></button>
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

    <div class="listado-paginas">
        {{ $compras->links() }}
    </div>
@endif
