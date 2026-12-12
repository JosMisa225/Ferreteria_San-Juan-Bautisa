@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="mb-2 text-sm text-gray-600">
    {{ $clientes->total() }} {{ $clientes->total() === 1 ? 'cliente' : 'clientes' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($clientes->isEmpty())
    <p class="rounded border border-dashed border-gray-300 p-6 text-center text-gray-500">
        No se encontraron clientes con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <caption class="sr-only">Listado de clientes</caption>
            <thead class="bg-gray-50 text-left">
                <tr>
                    <th scope="col" class="px-3 py-2">Cliente</th>
                    <th scope="col" class="px-3 py-2">Tipo</th>
                    <th scope="col" class="px-3 py-2">DNI / RTN</th>
                    <th scope="col" class="px-3 py-2">Teléfonos</th>
                    <th scope="col" class="px-3 py-2">Correo</th>
                    <th scope="col" class="px-3 py-2">Registrado</th>
                    <th scope="col" class="px-3 py-2"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($clientes as $cliente)
                    <tr>
                        <td class="px-3 py-2 font-medium">{{ $cliente->nombreMostrar() }}</td>
                        <td class="px-3 py-2">
                            <span class="rounded px-1.5 py-0.5 text-xs {{ $cliente->tipo() === 'natural' ? 'bg-sky-100 text-sky-800' : 'bg-violet-100 text-violet-800' }}">
                                {{ $cliente->tipo() === 'natural' ? 'Natural' : 'Jurídico' }}
                            </span>
                        </td>
                        <td class="px-3 py-2 font-mono">{{ $cliente->documento() ?? '—' }}</td>
                        <td class="px-3 py-2">{{ implode(', ', $cliente->numerosTelefono()) ?: '—' }}</td>
                        <td class="px-3 py-2">{{ $cliente->correo() ?? '—' }}</td>
                        <td class="px-3 py-2">{{ $cliente->created_at?->format('d/m/Y') }}</td>
                        <td class="px-3 py-2">
                            <div class="flex justify-end gap-2">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('clientes.restore', $cliente->id) }}">
                                        @csrf
                                        <button type="submit" class="text-green-700 hover:underline">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('clientes.show', $cliente->id) }}" class="text-blue-700 hover:underline">Ver</a>
                                    <a href="{{ route('clientes.edit', $cliente->id) }}" class="text-blue-700 hover:underline">Editar</a>
                                    <form method="POST" action="{{ route('clientes.destroy', $cliente->id) }}"
                                          onsubmit="return confirm('¿Enviar a «{{ addslashes($cliente->nombreMostrar()) }}» a la papelera?')">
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
        {{ $clientes->links() }}
    </div>
@endif
