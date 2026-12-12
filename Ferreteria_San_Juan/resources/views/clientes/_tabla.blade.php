@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="mb-2 text-sm text-tinta-suave">
    {{ $clientes->total() }} {{ $clientes->total() === 1 ? 'cliente' : 'clientes' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($clientes->isEmpty())
    <p class="rounded border border-dashed border-linea p-6 text-center text-tinta-suave">
        No se encontraron clientes con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de clientes</caption>
            <thead>
                <tr>
                    <th scope="col">Cliente</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">DNI / RTN</th>
                    <th scope="col">Teléfonos</th>
                    <th scope="col">Correo</th>
                    <th scope="col">Registrado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($clientes as $cliente)
                    <tr>
                        <td class="font-medium">{{ $cliente->nombreMostrar() }}</td>
                        <td>
                            <span class="insignia {{ $cliente->tipo() === 'natural' ? 'bg-sky-100 text-sky-800' : 'bg-violet-100 text-violet-800' }}">
                                {{ $cliente->tipo() === 'natural' ? 'Natural' : 'Jurídico' }}
                            </span>
                        </td>
                        <td class="font-mono">{{ $cliente->documento() ?? '—' }}</td>
                        <td>{{ implode(', ', $cliente->numerosTelefono()) ?: '—' }}</td>
                        <td>{{ $cliente->correo() ?? '—' }}</td>
                        <td>{{ $cliente->created_at?->format('d/m/Y') }}</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                @if ($papelera)
                                    @can('usar', 'clientes.restore')
                                        <form method="POST" action="{{ route('clientes.restore', $cliente->id) }}">
                                            @csrf
                                            <button type="submit" class="tabla-accion text-green-800">Restaurar</button>
                                        </form>
                                    @endcan
                                @else
                                    <a href="{{ route('clientes.show', $cliente->id) }}" class="tabla-accion text-marca">Ver</a>
                                    @can('usar', 'clientes.edit')
                                        <a href="{{ route('clientes.edit', $cliente->id) }}" class="tabla-accion text-marca">Editar</a>
                                    @endcan
                                    @can('usar', 'clientes.destroy')
                                        <form method="POST" action="{{ route('clientes.destroy', $cliente->id) }}"
                                              onsubmit="return confirm('¿Enviar a «{{ addslashes($cliente->nombreMostrar()) }}» a la papelera?')">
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
        {{ $clientes->links() }}
    </div>
@endif
