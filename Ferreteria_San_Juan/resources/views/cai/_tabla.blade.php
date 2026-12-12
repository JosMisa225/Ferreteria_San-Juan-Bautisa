@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="mb-2 text-sm text-gray-600">
    {{ $cais->total() }} CAI{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($cais->isEmpty())
    <p class="rounded border border-dashed border-gray-300 p-6 text-center text-gray-500">
        No se encontraron CAI con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <caption class="sr-only">Listado de CAI</caption>
            <thead class="bg-gray-50 text-left">
                <tr>
                    <th scope="col" class="px-3 py-2">Código</th>
                    <th scope="col" class="px-3 py-2">Punto</th>
                    <th scope="col" class="px-3 py-2 text-right">Rango</th>
                    <th scope="col" class="px-3 py-2 text-right">Disponibles</th>
                    <th scope="col" class="px-3 py-2">Fecha límite</th>
                    <th scope="col" class="px-3 py-2">Situación</th>
                    <th scope="col" class="px-3 py-2"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($cais as $cai)
                    <tr>
                        <td class="px-3 py-2 font-mono text-xs">{{ $cai->codigo }}</td>
                        <td class="px-3 py-2 font-mono">{{ $cai->establecimiento }}-{{ $cai->punto_emision }}-{{ $cai->tipo_documento }}</td>
                        <td class="px-3 py-2 text-right">{{ $cai->rango_inicial }}–{{ $cai->rango_final }}</td>
                        <td class="px-3 py-2 text-right">{{ number_format($cai->disponibles()) }}</td>
                        <td class="px-3 py-2">{{ $cai->fecha_limite_emision?->format('d/m/Y') }}</td>
                        <td class="px-3 py-2">
                            @include('cai._situacion', ['cai' => $cai])
                            @if ($aviso = $cai->aviso())
                                <span class="block text-xs text-amber-700">{{ $aviso }}</span>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            <div class="flex justify-end gap-2">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('cai.restore', $cai->id) }}">
                                        @csrf
                                        <button type="submit" class="text-green-700 hover:underline">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('cai.show', $cai->id) }}" class="text-blue-700 hover:underline">Ver</a>
                                    <a href="{{ route('cai.edit', $cai->id) }}" class="text-blue-700 hover:underline">Editar</a>
                                    @if ($cai->situacion() === 'Inactivo')
                                        <form method="POST" action="{{ route('cai.activar', $cai->id) }}"
                                              onsubmit="return confirm('¿Activar el CAI {{ $cai->codigo }}? El CAI activo actual se desactivará.')">
                                            @csrf
                                            <button type="submit" class="text-green-700 hover:underline">Activar</button>
                                        </form>
                                    @endif
                                    @unless ($cai->tieneFacturas())
                                        <form method="POST" action="{{ route('cai.destroy', $cai->id) }}"
                                              onsubmit="return confirm('¿Enviar el CAI {{ $cai->codigo }} a la papelera?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-700 hover:underline">Eliminar</button>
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
