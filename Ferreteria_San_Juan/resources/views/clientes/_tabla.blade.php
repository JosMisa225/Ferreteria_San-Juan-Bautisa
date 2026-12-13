@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="listado-resumen">
    {{ $clientes->total() }} {{ $clientes->total() === 1 ? 'cliente' : 'clientes' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($clientes->isEmpty())
    <p class="listado-vacio">
        No se encontraron clientes con esos criterios.
    </p>
@else
    <div class="listado-tabla overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de clientes</caption>
            <thead>
                <tr>
                    <th scope="col">Cliente</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">Teléfonos</th>
                    <th scope="col">Correo</th>
                    <th scope="col">Registrado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($clientes as $cliente)
                    <tr>
                        @php($natural = $cliente->tipo() === 'natural')
                        <td>
                            <div class="flex min-w-56 items-center gap-3">
                                <span @class(['grid size-9 shrink-0 place-items-center rounded-full text-xs font-semibold', 'bg-sky-50 text-sky-800' => $natural, 'bg-violet-50 text-violet-800' => ! $natural]) aria-hidden="true">
                                    <x-icono :nombre="$natural ? 'usuario' : 'empresa'" class="size-4" />
                                </span>
                                <div class="min-w-0">
                                    <a href="{{ route('clientes.show', $cliente->id) }}" class="block font-medium text-tinta hover:text-marca hover:underline">{{ $cliente->nombreMostrar() }}</a>
                                    <span class="font-mono text-xs text-tinta-suave">{{ $cliente->documento() ?? 'Sin documento' }}</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="insignia insignia-punto {{ $natural ? 'bg-sky-50 text-sky-800' : 'bg-violet-50 text-violet-800' }}">
                                {{ $natural ? 'Natural' : 'Jurídico' }}
                            </span>
                        </td>
                        <td class="font-mono text-xs whitespace-nowrap">
                            @forelse ($cliente->numerosTelefono() as $numero)
                                <span class="block">{{ $numero }}</span>
                            @empty
                                —
                            @endforelse
                        </td>
                        <td class="max-w-56 truncate" title="{{ $cliente->correo() }}">{{ $cliente->correo() ?? '—' }}</td>
                        <td class="whitespace-nowrap">{{ $cliente->created_at?->format('d/m/Y') }}</td>
                        <td>
                            <div class="acciones">
                                @if ($papelera)
                                    @can('usar', 'clientes.restore')
                                        <form method="POST" action="{{ route('clientes.restore', $cliente->id) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-secundario btn-restaurar"><x-icono nombre="restaurar" class="size-4" /> Restaurar</button>
                                        </form>
                                    @endcan
                                @else
                                    <a href="{{ route('clientes.show', $cliente->id) }}" class="btn-icono" title="Ver"><x-icono nombre="ojo" /><span class="sr-only">Ver</span></a>
                                    @can('usar', 'clientes.edit')
                                        <a href="{{ route('clientes.edit', $cliente->id) }}" class="btn-icono hover:text-marca" title="Editar"><x-icono nombre="lapiz" /><span class="sr-only">Editar</span></a>
                                    @endcan
                                    @can('usar', 'clientes.destroy')
                                        <form method="POST" action="{{ route('clientes.destroy', $cliente->id) }}"
                                              onsubmit="return confirm('¿Enviar a «{{ addslashes($cliente->nombreMostrar()) }}» a la papelera?')">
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
        {{ $clientes->links() }}
    </div>
@endif
