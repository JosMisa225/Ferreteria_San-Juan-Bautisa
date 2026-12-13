@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="listado-resumen">
    {{ $metodos->total() }} {{ $metodos->total() === 1 ? 'método' : 'métodos' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($metodos->isEmpty())
    <p class="listado-vacio">
        No se encontraron métodos de pago con esos criterios.
    </p>
@else
    <div class="listado-tabla overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de métodos de pago</caption>
            <thead>
                <tr>
                    <th scope="col">Método</th>
                    <th scope="col">Al cobrar pide</th>
                    <th scope="col" class="text-right">Ventas</th>
                    <th scope="col" class="text-right">Pedidos</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($metodos as $metodo)
                    <tr>
                        <td class="font-medium">{{ $metodo->nombre }}</td>
                        <td class="text-sm">{{ $metodo->esEfectivo() ? 'Con cuánto paga (da cambio)' : 'Número de referencia' }}</td>
                        <td class="text-right font-mono">{{ $metodo->ventas_count }}</td>
                        <td class="text-right font-mono">{{ $metodo->pedidos_count }}</td>
                        <td>
                            <div class="acciones">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('metodos-pago.restore', $metodo->id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-secundario btn-restaurar"><x-icono nombre="restaurar" class="size-4" /> Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('metodos-pago.show', $metodo->id) }}" class="btn-icono" title="Ver"><x-icono nombre="ojo" /><span class="sr-only">Ver</span></a>
                                    <a href="{{ route('metodos-pago.edit', $metodo->id) }}" class="btn-icono hover:text-marca" title="Editar"><x-icono nombre="lapiz" /><span class="sr-only">Editar</span></a>
                                    @unless ($metodo->esEfectivo())
                                        <form method="POST" action="{{ route('metodos-pago.destroy', $metodo->id) }}"
                                              onsubmit="return confirm('¿Enviar el método {{ $metodo->nombre }} a la papelera? Ya no aparecerá al cobrar.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-icono hover:bg-red-50 hover:text-red-700" title="Eliminar"><x-icono nombre="papelera" /><span class="sr-only">Eliminar</span></button>
                                        </form>
                                    @endunless
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="listado-paginas">
        {{ $metodos->links() }}
    </div>
@endif
