@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="listado-resumen">
    {{ $cais->total() }} CAI{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($cais->isEmpty())
    <p class="listado-vacio">
        No se encontraron CAI con esos criterios.
    </p>
@else
    <div class="listado-tabla overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de CAI</caption>
            <thead>
                <tr>
                    <th scope="col">Código</th>
                    <th scope="col">Punto</th>
                    <th scope="col" class="text-right">Rango</th>
                    <th scope="col" class="text-right">Disponibles</th>
                    <th scope="col">Fecha límite</th>
                    <th scope="col">Situación</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($cais as $cai)
                    <tr>
                        <td class="font-mono text-xs">{{ $cai->codigo }}</td>
                        <td class="font-mono">{{ $cai->establecimiento }}-{{ $cai->punto_emision }}-{{ $cai->tipo_documento }}</td>
                        <td class="text-right">{{ $cai->rango_inicial }}–{{ $cai->rango_final }}</td>
                        <td class="text-right">{{ number_format($cai->disponibles()) }}</td>
                        <td>{{ $cai->fecha_limite_emision?->format('d/m/Y') }}</td>
                        <td>
                            @include('cai._situacion', ['cai' => $cai])
                            @if ($aviso = $cai->aviso())
                                <span class="block text-xs text-amber-700">{{ $aviso }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="acciones">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('cai.restore', $cai->id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-secundario btn-restaurar"><x-icono nombre="restaurar" class="size-4" /> Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('cai.show', $cai->id) }}" class="btn-icono" title="Ver"><x-icono nombre="ojo" /><span class="sr-only">Ver</span></a>
                                    <a href="{{ route('cai.edit', $cai->id) }}" class="btn-icono hover:text-marca" title="Editar"><x-icono nombre="lapiz" /><span class="sr-only">Editar</span></a>
                                    @if ($cai->situacion() === 'Inactivo')
                                        <form method="POST" action="{{ route('cai.activar', $cai->id) }}"
                                              onsubmit="return confirm('¿Activar el CAI {{ $cai->codigo }}? El CAI activo actual se desactivará.')">
                                            @csrf
                                            <button type="submit" class="tabla-accion text-green-800">Activar</button>
                                        </form>
                                    @endif
                                    @unless ($cai->tieneFacturas())
                                        <form method="POST" action="{{ route('cai.destroy', $cai->id) }}"
                                              onsubmit="return confirm('¿Enviar el CAI {{ $cai->codigo }} a la papelera?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-icono hover:bg-red-50 hover:text-red-700" title="Eliminar"><x-icono nombre="papelera" /><span class="sr-only">Eliminar</span></button>
                                        </form>
                                    @endunless
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="listado-paginas">
        {{ $cais->links() }}
    </div>
@endif
