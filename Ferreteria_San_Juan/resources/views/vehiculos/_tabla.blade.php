@php
    $papelera = ($filtros['ver'] ?? null) === 'eliminados';
@endphp

<p class="mb-2 text-sm text-tinta-suave">
    {{ $vehiculos->total() }} {{ $vehiculos->total() === 1 ? 'vehículo' : 'vehículos' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($vehiculos->isEmpty())
    <p class="rounded border border-dashed border-linea p-6 text-center text-tinta-suave">
        No se encontraron vehículos con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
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
                        <td>{{ $vehiculo->tipo?->nombre }}</td>
                        <td>{{ $vehiculo->modelo?->marca?->nombre }} {{ $vehiculo->modelo?->nombre }}</td>
                        <td>{{ $vehiculo->anio ?? '—' }}</td>
                        <td>{{ $vehiculo->color ?? '—' }}</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                @if ($papelera)
                                    @can('usar', 'vehiculos.restore')
                                        <form method="POST" action="{{ route('vehiculos.restore', $vehiculo->id) }}">
                                            @csrf
                                            <button type="submit" class="tabla-accion text-green-800">Restaurar</button>
                                        </form>
                                    @endcan
                                @else
                                    <a href="{{ route('vehiculos.show', $vehiculo->id) }}" class="tabla-accion text-marca">Ver</a>
                                    @can('usar', 'vehiculos.edit')
                                        <a href="{{ route('vehiculos.edit', $vehiculo->id) }}" class="tabla-accion text-marca">Editar</a>
                                    @endcan
                                    @can('usar', 'vehiculos.destroy')
                                        <form method="POST" action="{{ route('vehiculos.destroy', $vehiculo->id) }}"
                                              onsubmit="return confirm('¿Enviar este vehículo a la papelera?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="tabla-accion text-red-700">Eliminar</button>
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

    <div class="mt-4">
        {{ $vehiculos->links() }}
    </div>
@endif
