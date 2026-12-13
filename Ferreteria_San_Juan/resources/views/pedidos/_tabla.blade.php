@php
    $papelera = ($filtros['ver'] ?? null) === 'eliminados';
@endphp

<p class="mb-2 text-sm text-tinta-suave">
    {{ $pedidos->total() }} {{ $pedidos->total() === 1 ? 'pedido' : 'pedidos' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($pedidos->isEmpty())
    <p class="rounded border border-dashed border-linea p-6 text-center text-tinta-suave">
        No se encontraron pedidos con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de pedidos</caption>
            <thead>
                <tr>
                    <th scope="col">Código</th>
                    <th scope="col">Fecha</th>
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
                        <td class="font-mono">{{ $pedido->codigo }}</td>
                        <td class="whitespace-nowrap">{{ $pedido->fecha?->format('d/m/Y') }}</td>
                        <td>{{ $pedido->cliente?->nombreMostrar() }}<br><span class="text-sm text-tinta-suave">{{ $pedido->esDeMostrador() ? 'Entrega de la venta #'.$pedido->venta_id : 'Encargo' }}</span></td>
                        <td class="min-w-44">{{ $pedido->direccion ? $pedido->direccion->direccion.', '.$pedido->direccion->ciudad : $pedido->tipoEntrega?->nombre }}</td>
                        <td class="whitespace-nowrap font-mono">{{ $pedido->ruta?->codigo ?? '—' }}</td>
                        <td class="text-right font-mono">{{ $pedido->tieneEstado('Entregado', 'Cancelado') ? '—' : number_format($pedido->totalACobrar(), 2) }}</td>
                        <td>@include('pedidos._estado', ['estado' => $pedido->estado])</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                @if ($papelera)
                                    @can('usar', 'pedidos.restore')
                                        <form method="POST" action="{{ route('pedidos.restore', $pedido->id) }}">
                                            @csrf
                                            <button type="submit" class="tabla-accion text-green-800">Restaurar</button>
                                        </form>
                                    @endcan
                                @else
                                    <a href="{{ route('pedidos.show', $pedido->id) }}" class="tabla-accion text-marca">Ver</a>
                                    @if ($pedido->tieneEstado('Recibido'))
                                        @can('usar', 'pedidos.edit')
                                            <a href="{{ route('pedidos.edit', $pedido->id) }}" class="tabla-accion text-marca">Editar</a>
                                        @endcan
                                    @endif
                                    @if ($pedido->tieneEstado('Recibido', 'Cancelado'))
                                        @can('usar', 'pedidos.destroy')
                                            <form method="POST" action="{{ route('pedidos.destroy', $pedido->id) }}"
                                                  onsubmit="return confirm('¿Enviar este pedido a la papelera?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="tabla-accion text-red-700">Eliminar</button>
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

    <div class="mt-4">
        {{ $pedidos->links() }}
    </div>
@endif
