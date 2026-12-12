@php
    $papelera = ($filtros['ver'] ?? null) === 'eliminados';
@endphp

<p class="mb-2 text-sm text-gray-600">
    {{ $vehiculos->total() }} {{ $vehiculos->total() === 1 ? 'vehículo' : 'vehículos' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($vehiculos->isEmpty())
    <p class="rounded border border-dashed border-gray-300 p-6 text-center text-gray-500">
        No se encontraron vehículos con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <caption class="sr-only">Listado de vehículos de reparto</caption>
            <thead class="bg-gray-50 text-left">
                <tr>
                    <th scope="col" class="px-3 py-2">Placa</th>
                    <th scope="col" class="px-3 py-2">Tipo</th>
                    <th scope="col" class="px-3 py-2">Marca y modelo</th>
                    <th scope="col" class="px-3 py-2">Año</th>
                    <th scope="col" class="px-3 py-2">Color</th>
                    <th scope="col" class="px-3 py-2"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($vehiculos as $vehiculo)
                    <tr>
                        <td class="px-3 py-2 font-mono font-medium">{{ $vehiculo->placa }}</td>
                        <td class="px-3 py-2">{{ $vehiculo->tipo?->nombre }}</td>
                        <td class="px-3 py-2">{{ $vehiculo->modelo?->marca?->nombre }} {{ $vehiculo->modelo?->nombre }}</td>
                        <td class="px-3 py-2">{{ $vehiculo->anio ?? '—' }}</td>
                        <td class="px-3 py-2">{{ $vehiculo->color ?? '—' }}</td>
                        <td class="px-3 py-2">
                            <div class="flex justify-end gap-2">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('vehiculos.restore', $vehiculo->id) }}">
                                        @csrf
                                        <button type="submit" class="text-green-700 hover:underline">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('vehiculos.show', $vehiculo->id) }}" class="text-blue-700 hover:underline">Ver</a>
                                    <a href="{{ route('vehiculos.edit', $vehiculo->id) }}" class="text-blue-700 hover:underline">Editar</a>
                                    <form method="POST" action="{{ route('vehiculos.destroy', $vehiculo->id) }}"
                                          onsubmit="return confirm('¿Enviar este vehículo a la papelera?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-700 hover:underline">Eliminar</button>
                                    </form>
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
