@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="listado-resumen">
    {{ $cotizaciones->total() }} {{ $cotizaciones->total() === 1 ? 'cotización' : 'cotizaciones' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($cotizaciones->isEmpty())
    <p class="listado-vacio">
        No se encontraron cotizaciones con esos criterios.
    </p>
@else
    <div class="listado-tabla overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de cotizaciones</caption>
            <thead>
                <tr>
                    <th scope="col">Código</th>
                    <th scope="col">Cliente</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Vence</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="text-right">Total con ISV (L)</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($cotizaciones as $cotizacion)
                    <tr>
                        <td class="font-mono">{{ $cotizacion->codigo }}</td>
                        <td>{{ $cotizacion->cliente?->nombreMostrar() ?? '—' }}</td>
                        <td>{{ $cotizacion->fecha?->format('d/m/Y') }}</td>
                        <td>{{ $cotizacion->fecha_vencimiento?->format('d/m/Y') }}</td>
                        <td>@include('cotizaciones._estado', ['estado' => $cotizacion->estado])</td>
                        <td class="text-right">{{ number_format(\App\Models\Cotizacion::conIsv((float) $cotizacion->total), 2) }}</td>
                        <td>
                            <div class="acciones">
                                @if ($papelera)
                                    @can('usar', 'cotizaciones.restore')
                                        <form method="POST" action="{{ route('cotizaciones.restore', $cotizacion->id) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-secundario btn-restaurar"><x-icono nombre="restaurar" class="size-4" /> Restaurar</button>
                                        </form>
                                    @endcan
                                @else
                                    <a href="{{ route('cotizaciones.show', $cotizacion->id) }}" class="btn-icono" title="Ver"><x-icono nombre="ojo" /><span class="sr-only">Ver</span></a>
                                    @if ($cotizacion->esPendiente())
                                        <a href="{{ route('cotizaciones.edit', $cotizacion->id) }}" class="btn-icono hover:text-marca" title="Editar"><x-icono nombre="lapiz" /><span class="sr-only">Editar</span></a>
                                    @endif
                                    @if ($cotizacion->estado?->nombre !== 'Convertida' && auth()->user()->can('usar', 'cotizaciones.destroy'))
                                        <form method="POST" action="{{ route('cotizaciones.destroy', $cotizacion->id) }}"
                                              onsubmit="return confirm('¿Enviar la cotización {{ $cotizacion->codigo }} a la papelera?')">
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
        {{ $cotizaciones->links() }}
    </div>
@endif
