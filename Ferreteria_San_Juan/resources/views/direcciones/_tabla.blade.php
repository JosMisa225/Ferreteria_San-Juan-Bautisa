@php
    $papelera = ($filtros['ver'] ?? null) === 'eliminados';
@endphp

<p class="mb-2 text-sm text-gray-600">
    {{ $direcciones->total() }} {{ $direcciones->total() === 1 ? 'dirección' : 'direcciones' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($direcciones->isEmpty())
    <p class="rounded border border-dashed border-gray-300 p-6 text-center text-gray-500">
        No se encontraron direcciones con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <caption class="sr-only">Listado de direcciones de clientes</caption>
            <thead class="bg-gray-50 text-left">
                <tr>
                    <th scope="col" class="px-3 py-2">Cliente</th>
                    <th scope="col" class="px-3 py-2">Dirección</th>
                    <th scope="col" class="px-3 py-2">Referencia</th>
                    <th scope="col" class="px-3 py-2">Ciudad</th>
                    <th scope="col" class="px-3 py-2"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($direcciones as $direccion)
                    <tr>
                        <td class="px-3 py-2">
                            <a href="{{ route('clientes.show', $direccion->cliente_id) }}" class="text-blue-700 hover:underline">{{ $direccion->cliente?->nombreMostrar() }}</a>
                        </td>
                        <td class="px-3 py-2">{{ $direccion->direccion }}</td>
                        <td class="px-3 py-2 text-gray-600">{{ $direccion->referencia ?? '—' }}</td>
                        <td class="px-3 py-2">{{ $direccion->ciudad }}</td>
                        <td class="px-3 py-2">
                            <div class="flex justify-end gap-2">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('direcciones.restore', $direccion->id) }}">
                                        @csrf
                                        <button type="submit" class="text-green-700 hover:underline">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('direcciones.show', $direccion->id) }}" class="text-blue-700 hover:underline">Ver</a>
                                    <a href="{{ route('direcciones.edit', $direccion->id) }}" class="text-blue-700 hover:underline">Editar</a>
                                    <form method="POST" action="{{ route('direcciones.destroy', $direccion->id) }}"
                                          onsubmit="return confirm('¿Enviar esta dirección a la papelera?')">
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
        {{ $direcciones->links() }}
    </div>
@endif
