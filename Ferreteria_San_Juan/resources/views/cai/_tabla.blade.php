@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="mb-2 text-sm text-tinta-suave">
    {{ $cais->total() }} CAI{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($cais->isEmpty())
    <p class="rounded border border-dashed border-linea p-6 text-center text-tinta-suave">
        No se encontraron CAI con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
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
                            <div class="flex justify-end gap-1">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('cai.restore', $cai->id) }}">
                                        @csrf
                                        <button type="submit" class="tabla-accion text-green-800">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('cai.show', $cai->id) }}" class="tabla-accion text-marca">Ver</a>
                                    <a href="{{ route('cai.edit', $cai->id) }}" class="tabla-accion text-marca">Editar</a>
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
                                            <button type="submit" class="tabla-accion text-red-700">Eliminar</button>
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

    <div class="mt-4">
        {{ $cais->links() }}
    </div>
@endif
