@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="listado-resumen">
    {{ $ventas->total() }} {{ $ventas->total() === 1 ? 'venta' : 'ventas' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($ventas->isEmpty())
    <p class="listado-vacio">
        No se encontraron ventas con esos criterios.
    </p>
@else
    <div class="listado-tabla overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de ventas</caption>
            <thead>
                <tr>
                    <th scope="col">N.º</th>
                    <th scope="col">Factura</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Cliente</th>
                    <th scope="col">Pago</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="text-right">Total (L)</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($ventas as $venta)
                    <tr>
                        <td class="font-mono">{{ $venta->id }}</td>
                        <td class="font-mono text-xs">{{ $venta->factura?->numero() ?? 'Sin factura' }}</td>
                        <td class="whitespace-nowrap">{{ $venta->fecha?->format('d/m/Y H:i') }}</td>
                        <td>
                            {{ $venta->nombreCliente() }}
                            @if ($venta->cotizacion)
                                <span class="block text-sm text-tinta-suave">de {{ $venta->cotizacion->codigo }}</span>
                            @endif
                        </td>
                        <td>{{ $venta->metodoPago?->nombre }}</td>
                        <td>@include('ventas._estado', ['estado' => $venta->estado])</td>
                        <td class="text-right">{{ number_format((float) $venta->total, 2) }}</td>
                        <td>
                            <div class="acciones">
                                @if ($papelera)
                                    @can('usar', 'ventas.restore')
                                        <form method="POST" action="{{ route('ventas.restore', $venta->id) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-secundario btn-restaurar"><x-icono nombre="restaurar" class="size-4" /> Restaurar</button>
                                        </form>
                                    @endcan
                                @else
                                    <a href="{{ route('ventas.show', $venta->id) }}" class="btn-icono" title="Ver"><x-icono nombre="ojo" /><span class="sr-only">Ver</span></a>
                                    @if ($venta->estaPagada())
                                        @can('usar', 'ventas.edit')
                                            <a href="{{ route('ventas.edit', $venta->id) }}" class="btn-icono hover:text-marca" title="Editar"><x-icono nombre="lapiz" /><span class="sr-only">Editar</span></a>
                                        @endcan
                                    @else
                                        @can('usar', 'ventas.destroy')
                                            <form method="POST" action="{{ route('ventas.destroy', $venta->id) }}"
                                                  onsubmit="return confirm('¿Enviar la venta {{ $venta->id }} a la papelera?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-icono hover:bg-red-50 hover:text-red-700" title="Eliminar"><x-icono nombre="papelera" /><span class="sr-only">Eliminar</span></button>
                                            </form>
                                        @endcan
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="listado-paginas">
        {{ $ventas->links() }}
    </div>
@endif
