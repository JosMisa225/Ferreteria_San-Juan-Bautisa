@php
    $papelera = ($filtros['ver'] ?? null) === 'eliminados';
@endphp

<p class="mb-2 text-sm text-tinta-suave">
    {{ $direcciones->total() }} {{ $direcciones->total() === 1 ? 'dirección' : 'direcciones' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($direcciones->isEmpty())
    <p class="rounded border border-dashed border-linea p-6 text-center text-tinta-suave">
        No se encontraron direcciones con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de direcciones de clientes</caption>
            <thead>
                <tr>
                    <th scope="col">Cliente</th>
                    <th scope="col">Dirección</th>
                    <th scope="col">Referencia</th>
                    <th scope="col">Ciudad</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($direcciones as $direccion)
                    <tr>
                        <td>
                            <a href="{{ route('clientes.show', $direccion->cliente_id) }}" class="enlace">{{ $direccion->cliente?->nombreMostrar() }}</a>
                        </td>
                        <td>{{ $direccion->direccion }}</td>
                        <td class="text-tinta-suave">{{ $direccion->referencia ?? '—' }}</td>
                        <td>{{ $direccion->ciudad }}</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                @if ($papelera)
                                    @can('usar', 'direcciones.restore')
                                        <form method="POST" action="{{ route('direcciones.restore', $direccion->id) }}">
                                            @csrf
                                            <button type="submit" class="tabla-accion text-green-800">Restaurar</button>
                                        </form>
                                    @endcan
                                @else
                                    <a href="{{ route('direcciones.show', $direccion->id) }}" class="tabla-accion text-marca">Ver</a>
                                    @can('usar', 'direcciones.edit')
                                        <a href="{{ route('direcciones.edit', $direccion->id) }}" class="tabla-accion text-marca">Editar</a>
                                    @endcan
                                    @can('usar', 'direcciones.destroy')
                                        <form method="POST" action="{{ route('direcciones.destroy', $direccion->id) }}"
                                              onsubmit="return confirm('¿Enviar esta dirección a la papelera?')">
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
        {{ $direcciones->links() }}
    </div>
@endif
