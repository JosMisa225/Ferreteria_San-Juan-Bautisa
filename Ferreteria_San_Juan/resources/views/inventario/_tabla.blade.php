@php
    $papelera = ($filtros['ver'] ?? null) === 'eliminados';
    $num = fn ($valor) => rtrim(rtrim(number_format((float) $valor, 2, '.', ','), '0'), '.');
@endphp

<p class="listado-resumen">
    {{ $movimientos->total() }} {{ $movimientos->total() === 1 ? 'movimiento' : 'movimientos' }}{{ $papelera ? ' en la papelera' : '' }}
    @if ($producto && ! $papelera)
        · Existencia actual de <strong>{{ $producto->nombre }}</strong>: {{ $num($producto->existencia) }} {{ $producto->unidadMedida?->abreviatura }}
    @endif
</p>

@if ($movimientos->isEmpty())
    <p class="listado-vacio">
        No se encontraron movimientos con esos criterios.
    </p>
@else
    <div class="listado-tabla overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Movimientos de inventario</caption>
            <thead>
                <tr>
                    <th scope="col">Fecha</th>
                    <th scope="col">Producto</th>
                    <th scope="col">Tipo</th>
                    <th scope="col" class="text-right">Cantidad</th>
                    @if ($conSaldo)
                        <th scope="col" class="text-right">Saldo</th>
                    @endif
                    <th scope="col">Origen</th>
                    <th scope="col">Observación</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($movimientos as $movimiento)
                    @php
                        $signo = $movimiento->cantidadConSigno();
                    @endphp
                    <tr>
                        <td class="whitespace-nowrap">{{ $movimiento->fecha?->format('d/m/Y H:i') }}</td>
                        <td>{{ $movimiento->producto?->codigo }} · {{ $movimiento->producto?->nombre }}</td>
                        <td>{{ $movimiento->tipo?->nombre }}</td>
                        <td class="text-right font-mono {{ $signo >= 0 ? 'text-green-700' : 'text-red-700' }}">
                            {{ $signo >= 0 ? '+' : '−' }}{{ $num(abs($signo)) }}
                        </td>
                        @if ($conSaldo)
                            <td class="text-right font-mono">{{ $num($movimiento->saldo) }}</td>
                        @endif
                        <td class="whitespace-nowrap">
                            @if ($movimiento->compra_id && auth()->user()->can('usar', 'compras.show'))
                                <a href="{{ route('compras.show', $movimiento->compra_id) }}" class="enlace">{{ $movimiento->origen() }}</a>
                            @elseif ($movimiento->venta_id && auth()->user()->can('usar', 'ventas.show'))
                                <a href="{{ route('ventas.show', $movimiento->venta_id) }}" class="enlace">{{ $movimiento->origen() }}</a>
                            @elseif ($movimiento->pedido_id && auth()->user()->can('usar', 'pedidos.show'))
                                <a href="{{ route('pedidos.show', $movimiento->pedido_id) }}" class="enlace">{{ $movimiento->origen() }}</a>
                            @else
                                {{ $movimiento->origen() }}
                            @endif
                        </td>
                        <td class="text-tinta-suave">{{ $movimiento->observacion ?? '—' }}</td>
                        <td>
                            <div class="acciones">
                                @if ($papelera)
                                    @can('usar', 'inventario.restore')
                                        <form method="POST" action="{{ route('inventario.restore', $movimiento->id) }}"
                                              onsubmit="return confirm('¿Restaurar este ajuste? Se aplicará de nuevo a la existencia.')">
                                            @csrf
                                            <button type="submit" class="btn btn-secundario btn-restaurar"><x-icono nombre="restaurar" class="size-4" /> Restaurar</button>
                                        </form>
                                    @endcan
                                @else
                                    <a href="{{ route('inventario.show', $movimiento->id) }}" class="btn-icono" title="Ver"><x-icono nombre="ojo" /><span class="sr-only">Ver</span></a>
                                    @if ($movimiento->esAjusteManual() && auth()->user()->can('usar', 'inventario.edit'))
                                        <a href="{{ route('inventario.edit', $movimiento->id) }}" class="btn-icono hover:text-marca" title="Editar"><x-icono nombre="lapiz" /><span class="sr-only">Editar</span></a>
                                    @endif
                                    @if ($movimiento->esAjusteManual() && auth()->user()->can('usar', 'inventario.destroy'))
                                        <form method="POST" action="{{ route('inventario.destroy', $movimiento->id) }}"
                                              onsubmit="return confirm('¿Enviar este ajuste a la papelera? Su efecto en la existencia se deshará.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-icono hover:bg-red-50 hover:text-red-700" title="Eliminar"><x-icono nombre="papelera" /><span class="sr-only">Eliminar</span></button>
                                        </form>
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
        {{ $movimientos->links() }}
    </div>
@endif
