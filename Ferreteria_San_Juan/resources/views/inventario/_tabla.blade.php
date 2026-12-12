@php
    $papelera = ($filtros['ver'] ?? null) === 'eliminados';
    $num = fn ($valor) => rtrim(rtrim(number_format((float) $valor, 2, '.', ','), '0'), '.');
@endphp

<p class="mb-2 text-sm text-tinta-suave">
    {{ $movimientos->total() }} {{ $movimientos->total() === 1 ? 'movimiento' : 'movimientos' }}{{ $papelera ? ' en la papelera' : '' }}
    @if ($producto && ! $papelera)
        · Existencia actual de <strong>{{ $producto->nombre }}</strong>: {{ $num($producto->existencia) }} {{ $producto->unidadMedida?->abreviatura }}
    @endif
</p>

@if ($movimientos->isEmpty())
    <p class="rounded border border-dashed border-linea p-6 text-center text-tinta-suave">
        No se encontraron movimientos con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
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
                            @if ($movimiento->compra_id)
                                <a href="{{ route('compras.show', $movimiento->compra_id) }}" class="enlace">{{ $movimiento->origen() }}</a>
                            @elseif ($movimiento->venta_id && auth()->user()->can('usar', 'ventas.show'))
                                <a href="{{ route('ventas.show', $movimiento->venta_id) }}" class="enlace">{{ $movimiento->origen() }}</a>
                            @elseif ($movimiento->pedido_id)
                                <a href="{{ route('pedidos.show', $movimiento->pedido_id) }}" class="enlace">{{ $movimiento->origen() }}</a>
                            @else
                                {{ $movimiento->origen() }}
                            @endif
                        </td>
                        <td class="text-tinta-suave">{{ $movimiento->observacion ?? '—' }}</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('inventario.restore', $movimiento->id) }}"
                                          onsubmit="return confirm('¿Restaurar este ajuste? Se aplicará de nuevo a la existencia.')">
                                        @csrf
                                        <button type="submit" class="tabla-accion text-green-800">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('inventario.show', $movimiento->id) }}" class="tabla-accion text-marca">Ver</a>
                                    @if ($movimiento->esAjusteManual())
                                        <a href="{{ route('inventario.edit', $movimiento->id) }}" class="tabla-accion text-marca">Editar</a>
                                        <form method="POST" action="{{ route('inventario.destroy', $movimiento->id) }}"
                                              onsubmit="return confirm('¿Enviar este ajuste a la papelera? Su efecto en la existencia se deshará.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="tabla-accion text-red-700">Eliminar</button>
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

    <div class="mt-4">
        {{ $movimientos->links() }}
    </div>
@endif
