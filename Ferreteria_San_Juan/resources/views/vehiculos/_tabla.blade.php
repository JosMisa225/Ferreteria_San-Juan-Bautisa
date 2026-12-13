@php
    $papelera = ($filtros['ver'] ?? null) === 'eliminados';
@endphp

<p class="listado-resumen">
    {{ $vehiculos->total() }} {{ $vehiculos->total() === 1 ? 'vehículo' : 'vehículos' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($vehiculos->isEmpty())
    <p class="listado-vacio">
        No se encontraron vehículos con esos criterios.
    </p>
@else
    <div class="listado-tabla overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de vehículos de reparto</caption>
            <thead>
                <tr>
                    <th scope="col">Placa</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">Marca y modelo</th>
                    <th scope="col">Año</th>
                    <th scope="col">Color</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($vehiculos as $vehiculo)
                    <tr>
                        <td><span class="placa">{{ $vehiculo->placa }}</span></td>
                        <td>{{ $vehiculo->tipoNombre() }}</td>
                        <td>{{ $vehiculo->modelo?->marca?->nombre }} {{ $vehiculo->modelo?->nombre }}</td>
                        <td>{{ $vehiculo->anio ?? '—' }}</td>
                        <td>{{ $vehiculo->color ?? '—' }}</td>
                        <td>
                            <div class="acciones">
                                @if ($papelera)
                                    @can('usar', 'vehiculos.restore')
                                        <form method="POST" action="{{ route('vehiculos.restore', $vehiculo->id) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-secundario btn-restaurar"><x-icono nombre="restaurar" class="size-4" /> Restaurar</button>
                                        </form>
                                    @endcan
                                @else
                                    <a href="{{ route('vehiculos.show', $vehiculo->id) }}" class="btn-icono" title="Ver"><x-icono nombre="ojo" /><span class="sr-only">Ver</span></a>
                                    @can('usar', 'vehiculos.edit')
                                        <a href="{{ route('vehiculos.edit', $vehiculo->id) }}" class="btn-icono hover:text-marca" title="Editar"><x-icono nombre="lapiz" /><span class="sr-only">Editar</span></a>
                                    @endcan
                                    @can('usar', 'vehiculos.destroy')
                                        <form method="POST" action="{{ route('vehiculos.destroy', $vehiculo->id) }}"
                                              onsubmit="return confirm('¿Enviar este vehículo a la papelera?')">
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
        {{ $vehiculos->links() }}
    </div>
@endif
