{{--
    Panel del repartidor (rutas.index con rol Repartidor), pensado para el teléfono:
    en vez de la tabla, sus rutas por etapa. «En camino» trae las entregas con los
    botones para marcarlas ahí mismo; «Por salir» y «Historial» solo informan.
    Variables: $enCamino, $porSalir (colecciones) y $historial (paginado). RutaQuery::delRepartidor().
--}}
@extends('layouts.app')

@section('title', 'Mis rutas')

@php
    $dia = fn ($fecha) => match (true) {
        $fecha->isToday() => 'Hoy',
        $fecha->isTomorrow() => 'Mañana',
        $fecha->isYesterday() => 'Ayer',
        default => $fecha->translatedFormat('D j M'),
    };
    $ciudades = fn ($ruta) => $ruta->entregas->map(fn ($e) => $e->pedido?->direccion?->ciudad)->filter()->unique()->join(', ');
@endphp

@section('content')
    <x-encabezado titulo="Mis rutas" descripcion="Marque cada pedido en cuanto lo entregue." />

    <nav class="no-imprimir mb-6 grid grid-cols-3 gap-2 sm:flex" aria-label="Secciones">
        @foreach (['en-camino' => ['En camino', $enCamino->count()], 'por-salir' => ['Por salir', $porSalir->count()], 'historial' => ['Historial', $historial->total()]] as $ancla => [$texto, $total])
            <a href="#{{ $ancla }}" class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full border border-linea bg-superficie px-2 text-sm font-medium whitespace-nowrap text-tinta hover:border-acero/40 sm:px-4">
                {{ $texto }} <span class="rounded-full bg-slate-100 px-1.5 text-xs text-tinta-suave">{{ $total }}</span>
            </a>
        @endforeach
    </nav>

    {{-- En camino: lo que hay que hacer ahora. --}}
    <section id="en-camino" class="scroll-mt-20" aria-labelledby="titulo-en-camino">
        <h2 id="titulo-en-camino" class="mb-3 text-lg font-semibold">En camino</h2>
        @forelse ($enCamino as $ruta)
            @php
                $pendientes = $ruta->entregas->filter->estaPendiente();
                $marcadas = $ruta->entregas->reject->estaPendiente();
                $total = $ruta->entregas->count();
            @endphp
            <article id="ruta-{{ $ruta->id }}" class="tarjeta mb-4 scroll-mt-20 p-0" aria-labelledby="ruta-{{ $ruta->id }}-titulo">
                <header class="border-b border-linea p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 id="ruta-{{ $ruta->id }}-titulo" class="font-mono text-base font-semibold">
                            <a href="{{ route('rutas.show', $ruta->id) }}" class="hover:text-marca hover:underline">{{ $ruta->codigo }}</a>
                        </h3>
                        @include('rutas._estado', ['estado' => $ruta->estado])
                    </div>
                    <p class="mt-1 text-sm text-tinta-suave">
                        {{ $ruta->vehiculo?->descripcion() }} · Conduce {{ $ruta->conductor()?->nombreEmpleado() ?? 'sin conductor' }}
                    </p>
                    @if ($total > 0)
                        <p class="mt-3 text-sm font-medium">{{ $marcadas->count() }} de {{ $total }} {{ $total === 1 ? 'pedido marcado' : 'pedidos marcados' }}</p>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-200" role="progressbar"
                             aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $marcadas->count() }}" aria-label="Pedidos marcados de {{ $ruta->codigo }}">
                            <div class="h-full rounded-full bg-marca" style="width: {{ round($marcadas->count() / $total * 100) }}%"></div>
                        </div>
                    @endif
                </header>

                <div class="px-4">
                    @if ($ruta->tieneEstado('De regreso'))
                        <p class="flex items-start gap-2 py-4 text-sm text-green-800">
                            <x-icono nombre="listo" class="size-5 shrink-0" /> Ya marcaron todos los pedidos. Bodega finaliza la ruta cuando el vehículo regrese.
                        </p>
                    @endif
                    @if ($total === 0)
                        <p class="py-4 text-sm text-tinta-suave">Esta ruta salió sin pedidos asignados.</p>
                    @endif
                    @foreach ($pendientes as $entrega)
                        @include('rutas._entrega', ['volver' => 'mis-rutas'])
                    @endforeach
                </div>

                @if ($marcadas->isNotEmpty())
                    <details class="border-t border-linea">
                        <summary class="flex min-h-12 cursor-pointer items-center gap-2 px-4 text-sm font-medium text-tinta-suave hover:text-tinta">
                            <x-icono nombre="chevron-abajo" class="size-4" /> Ya marcados ({{ $marcadas->count() }})
                        </summary>
                        <div class="px-4">
                            @foreach ($marcadas as $entrega)
                                @include('rutas._entrega', ['volver' => 'mis-rutas'])
                            @endforeach
                        </div>
                    </details>
                @endif
            </article>
        @empty
            <p class="listado-vacio mx-0">No va en ninguna ruta en este momento. Cuando bodega inicie una de sus rutas, sus pedidos aparecerán aquí.</p>
        @endforelse
    </section>

    {{-- Por salir: rutas programadas en las que va. --}}
    <section id="por-salir" class="mt-8 scroll-mt-20" aria-labelledby="titulo-por-salir">
        <h2 id="titulo-por-salir" class="mb-3 text-lg font-semibold">Por salir</h2>
        @if ($porSalir->isEmpty())
            <p class="listado-vacio mx-0">No tiene rutas programadas.</p>
        @else
            <ul class="grid gap-3 sm:grid-cols-2">
                @foreach ($porSalir as $ruta)
                    <li>
                        <a href="{{ route('rutas.show', $ruta->id) }}" class="cifra flex-col items-stretch gap-1">
                            <span class="flex items-center justify-between gap-2">
                                <span class="font-mono font-semibold text-tinta">{{ $ruta->codigo }}</span>
                                <span class="text-sm font-medium text-tinta">{{ $dia($ruta->fecha) }}</span>
                            </span>
                            <span class="text-sm text-tinta-suave">{{ $ruta->vehiculo?->descripcion() }}</span>
                            <span class="text-sm text-tinta-suave">
                                {{ $ruta->entregas->count() }} {{ $ruta->entregas->count() === 1 ? 'pedido' : 'pedidos' }}{{ ($lugar = $ciudades($ruta)) ? ' · '.$lugar : '' }}
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Historial: rutas terminadas o canceladas. --}}
    <section id="historial" class="mt-8 scroll-mt-20" aria-labelledby="titulo-historial">
        <h2 id="titulo-historial" class="mb-3 text-lg font-semibold">Historial</h2>
        @if ($historial->isEmpty())
            <p class="listado-vacio mx-0">Aún no tiene rutas terminadas.</p>
        @else
            <ul class="listado divide-y divide-linea">
                @foreach ($historial as $ruta)
                    <li>
                        <a href="{{ route('rutas.show', $ruta->id) }}" class="flex min-h-14 items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50">
                            <span class="min-w-0">
                                <span class="block font-mono font-medium text-tinta">{{ $ruta->codigo }}</span>
                                <span class="block text-sm text-tinta-suave">
                                    {{ $ruta->fecha->format('d/m/Y') }} · {{ $ruta->entregadas_count }} de {{ $ruta->entregas_count }} entregados
                                </span>
                            </span>
                            <span class="flex shrink-0 items-center gap-2">
                                @include('rutas._estado', ['estado' => $ruta->estado])
                                <x-icono nombre="chevron-derecha" class="size-4 text-tinta-suave" />
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            @if ($historial->hasPages())
                <div class="mt-3">{{ $historial->links() }}</div>
            @endif
        @endif
    </section>
@endsection
