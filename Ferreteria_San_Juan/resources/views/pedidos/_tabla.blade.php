@php
    $papelera = ($filtros['ver'] ?? null) === 'eliminados';
@endphp

<p class="listado-resumen">
    {{ $pedidos->total() }} {{ $pedidos->total() === 1 ? 'pedido' : 'pedidos' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($pedidos->isEmpty())
    <p class="listado-vacio">
        No se encontraron pedidos con esos criterios.
    </p>
@else
    <div class="listado-tabla overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de pedidos</caption>
            <thead>
                <tr>
                    <th scope="col">Pedido</th>
                    <th scope="col">Cliente</th>
                    <th scope="col">Entrega</th>
                    <th scope="col">Ruta</th>
                    <th scope="col" class="text-right">Por cobrar (L)</th>
                    <th scope="col">Estado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pedidos as $pedido)
                    <tr>
                        <td class="whitespace-nowrap">
                            <a href="{{ route('pedidos.show', $pedido->id) }}" class="block font-mono font-medium text-tinta hover:text-marca hover:underline">{{ $pedido->codigo }}</a>
                            <span class="text-xs text-tinta-suave">{{ $pedido->fecha?->format('d/m/Y') }}</span>
                        </td>
                        <td class="min-w-48">{{ $pedido->cliente?->nombreMostrar() }}<br><span class="text-xs text-tinta-suave">{{ $pedido->esDeMostrador() ? 'Entrega de la venta #'.$pedido->venta_id : 'Encargo' }}</span></td>
                        <td class="min-w-44">{{ $pedido->direccion ? $pedido->direccion->direccion.', '.$pedido->direccion->ciudad : $pedido->tipoEntrega?->nombre }}</td>
                        <td class="whitespace-nowrap font-mono">{{ $pedido->ruta?->codigo ?? '—' }}</td>
                        <td class="text-right font-mono">{{ $pedido->tieneEstado('Entregado', 'Cancelado') ? '—' : number_format($pedido->totalACobrar(), 2) }}</td>
                        <td>@include('pedidos._estado', ['estado' => $pedido->estado])</td>
                        <td>
                            <div class="acciones">
                                @if ($papelera)
                                    @can('usar', 'pedidos.restore')
                                        <form method="POST" action="{{ route('pedidos.restore', $pedido->id) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-secundario btn-restaurar"><x-icono nombre="restaurar" class="size-4" /> Restaurar</button>
                                        </form>
                                    @endcan
                                @else
                                    <a href="{{ route('pedidos.show', $pedido->id) }}" class="btn-icono" title="Ver"><x-icono nombre="ojo" /><span class="sr-only">Ver</span></a>
                                    @if ($pedido->tieneEstado('Recibido'))
                                        @can('usar', 'pedidos.edit')
                                            <a href="{{ route('pedidos.edit', $pedido->id) }}" class="btn-icono hover:text-marca" title="Editar"><x-icono nombre="lapiz" /><span class="sr-only">Editar</span></a>
                                        @endcan
                                    @endif
                                    @if ($pedido->tieneEstado('Recibido', 'Cancelado'))
                                        @can('usar', 'pedidos.destroy')
                                            <form method="POST" action="{{ route('pedidos.destroy', $pedido->id) }}"
                                                  onsubmit="return confirm('¿Enviar este pedido a la papelera?')">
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
        {{ $pedidos->links() }}
    </div>
@endif
