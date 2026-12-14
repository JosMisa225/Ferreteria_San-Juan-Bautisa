{{--
    Una entrega de la ruta, como tarjeta: cliente, teléfono (se puede tocar para llamar),
    dirección, lo que hay que cobrar y, mientras va en camino, los botones para marcarla.
    Lo usan rutas.show (volver=ruta) y el panel del repartidor (volver=mis-rutas).
    Variables: $entrega, $ruta, $volver.
--}}
@php
    $pedido = $entrega->pedido;
    $enCamino = $entrega->estaPendiente() && $ruta->tieneEstado('En curso');
    $telefonos = $pedido->cliente?->numerosTelefono() ?? [];
@endphp
<article class="flex flex-wrap items-start justify-between gap-3 border-b border-linea py-4 first:pt-0 last:border-0 last:pb-0">
    <div class="min-w-0 flex-1 basis-64">
        <p class="flex flex-wrap items-center gap-2">
            <a href="{{ route('pedidos.show', $pedido->id) }}" class="enlace font-mono">{{ $pedido->codigo }}</a>
            @if ($entrega->resultado)
                @include('pedidos._estado', ['estado' => $entrega->resultado])
                <span class="text-sm text-tinta-suave">{{ $entrega->fecha_resultado?->format('H:i') }} · {{ \App\Models\User::etiqueta($entrega->updated_by) }}</span>
            @else
                <span class="insignia bg-slate-100 text-slate-700">{{ $ruta->tieneEstado('En curso') ? 'En camino' : 'Asignado' }}</span>
            @endif
        </p>
        <p class="mt-1 font-medium">{{ $pedido->cliente?->nombreMostrar() }}</p>
        <p class="text-tinta-suave">{{ $pedido->direccion?->textoCompleto() }}</p>
        <p class="mt-1 flex flex-wrap gap-x-3 text-sm">
            @forelse ($telefonos as $numero)
                <a href="tel:{{ preg_replace('/\D/', '', $numero) }}" class="enlace inline-flex min-h-9 items-center font-mono">{{ $numero }}</a>
            @empty
                <span class="text-tinta-suave">Sin teléfono</span>
            @endforelse
        </p>
        @if ($entrega->observacion)
            <p class="mt-1 text-sm">Observación: {{ $entrega->observacion }}</p>
        @endif
    </div>
    <div class="flex w-full flex-col gap-2 sm:w-auto sm:items-end">
        <p class="text-sm sm:text-right">
            @if ($pedido->esDeMostrador())
                <span class="text-tinta-suave">Ya pagado</span>
            @else
                <span class="text-tinta-suave">Cobrar ({{ $pedido->metodoPago?->nombre }})</span>
                <span class="block font-mono text-base font-semibold">L {{ number_format($pedido->totalACobrar(), 2) }}</span>
            @endif
        </p>
        @if ($enCamino)
            <div class="grid grid-cols-2 gap-2 sm:flex sm:justify-end">
                @if ($pedido->rolPuede(auth()->user(), 'entregar'))
                    <form method="POST" action="{{ route('pedidos.entregar', $pedido->id) }}"
                          onsubmit="return confirm('¿Se entregó {{ $pedido->codigo }}{{ $pedido->esDeMostrador() ? '' : ' y se cobró' }}?')">
                        @csrf
                        <input type="hidden" name="volver" value="{{ $volver }}">
                        <button type="submit" class="btn btn-primario w-full"><x-icono nombre="listo" class="size-5" /> Entregado</button>
                    </form>
                @endif
                @if ($pedido->rolPuede(auth()->user(), 'no-recibido'))
                    <button type="button" data-abrir-dialogo="no-recibido-{{ $pedido->id }}" class="btn btn-secundario w-full">No recibido</button>
                    <x-dialogo-motivo id="no-recibido-{{ $pedido->id }}" titulo="{{ $pedido->codigo }}: no recibido"
                                      :accion="route('pedidos.no-recibido', $pedido->id)" campo="observacion" :requerido="false"
                                      etiqueta="¿Qué pasó?" boton="Marcar no recibido" :peligro="false" :ocultos="['volver' => $volver]"
                                      aviso="Llegaron y nadie lo recibió. Queda sin entregar ni cobrar; bodega podrá enviarlo en otra ruta." />
                @endif
            </div>
        @endif
    </div>
</article>
