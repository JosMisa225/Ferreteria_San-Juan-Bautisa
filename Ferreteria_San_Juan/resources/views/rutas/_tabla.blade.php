@php
    $papelera = ($filtros['ver'] ?? null) === 'eliminados';
@endphp

<p class="listado-resumen">
    {{ $rutas->total() }} {{ $rutas->total() === 1 ? 'ruta' : 'rutas' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($rutas->isEmpty())
    <p class="listado-vacio">
        No se encontraron rutas con esos criterios.
    </p>
@else
    <div class="listado-tabla overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de rutas de reparto</caption>
            <thead>
                <tr>
                    <th scope="col">Código</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Vehículo</th>
                    <th scope="col">Conductor</th>
                    <th scope="col">Salida</th>
                    <th scope="col">Regreso</th>
                    <th scope="col">Estado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rutas as $ruta)
                    @php($repartidores = $ruta->personal->count() - ($ruta->conductor() ? 1 : 0))
                    <tr>
                        <td class="font-mono">{{ $ruta->codigo }}</td>
                        <td class="whitespace-nowrap">{{ $ruta->fecha?->format('d/m/Y') }}</td>
                        <td><span class="placa">{{ $ruta->vehiculo?->placa }}</span></td>
                        <td>
                            {{ $ruta->conductor()?->nombreEmpleado() ?? 'Sin conductor' }}
                            @if ($repartidores > 0)<span class="text-tinta-suave">+ {{ $repartidores }} {{ $repartidores === 1 ? 'repartidor' : 'repartidores' }}</span>@endif
                        </td>
                        <td>{{ $ruta->hora_salida?->format('H:i') ?? '—' }}</td>
                        <td>{{ $ruta->hora_regreso?->format('H:i') ?? '—' }}</td>
                        <td>@include('rutas._estado', ['estado' => $ruta->estado])</td>
                        <td>
                            <div class="acciones">
                                @if ($papelera)
                                    @can('usar', 'rutas.restore')
                                        <form method="POST" action="{{ route('rutas.restore', $ruta->id) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-secundario btn-restaurar"><x-icono nombre="restaurar" class="size-4" /> Restaurar</button>
                                        </form>
                                    @endcan
                                @else
                                    <a href="{{ route('rutas.show', $ruta->id) }}" class="btn-icono" title="Ver"><x-icono nombre="ojo" /><span class="sr-only">Ver</span></a>
                                    @if ($ruta->tieneEstado('Programada'))
                                        @can('usar', 'rutas.edit')
                                            <a href="{{ route('rutas.edit', $ruta->id) }}" class="btn-icono hover:text-marca" title="Editar"><x-icono nombre="lapiz" /><span class="sr-only">Editar</span></a>
                                        @endcan
                                    @endif
                                    @if ($ruta->tieneEstado('Programada', 'Cancelada'))
                                        @can('usar', 'rutas.destroy')
                                            <form method="POST" action="{{ route('rutas.destroy', $ruta->id) }}"
                                                  onsubmit="return confirm('¿Enviar esta ruta a la papelera?')">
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
        {{ $rutas->links() }}
    </div>
@endif
