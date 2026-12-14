@extends('layouts.app')

@section('title', 'Ruta '.$ruta->codigo)

@section('content')
    @php
        $entregas = $ruta->entregas;
        $pendientes = $entregas->filter->estaPendiente();
        $marcadas = $entregas->count() - $pendientes->count();
        $paso = match (true) {
            $ruta->tieneEstado('Programada') && $entregas->isEmpty() => 'Asígnele pedidos desde cada pedido a domicilio antes de iniciarla.',
            $ruta->tieneEstado('Programada') => 'Lista para salir cuando sus pedidos estén preparados y tenga conductor.',
            $ruta->tieneEstado('En curso') => "En camino: {$marcadas} de {$entregas->count()} entregas marcadas por el repartidor.",
            $ruta->tieneEstado('De regreso') => 'Todas las entregas están marcadas. Finalícela cuando el vehículo llegue a la ferretería.',
            default => null,
        };
    @endphp

    <x-ficha :titulo="'Ruta '.$ruta->codigo" icono="mapa" :volver="route('rutas.index')">
        <x-slot:estado>
            @include('rutas._estado', ['estado' => $ruta->estado])
        </x-slot:estado>
        <x-slot:meta>{{ $ruta->vehiculo?->descripcion() }}</x-slot:meta>
        <x-slot:acciones>
            @if ($ruta->tieneEstado('Programada'))
                @can('usar', 'rutas.iniciar')
                    <form method="POST" action="{{ route('rutas.iniciar', $ruta->id) }}"
                          onsubmit="return confirm('¿Iniciar la ruta? Se registrará la hora de salida y ya no se podrá editar.')">
                        @csrf
                        <button type="submit" class="btn btn-primario">Iniciar ruta</button>
                    </form>
                @endcan
                @can('usar', 'rutas.edit')
                    <a href="{{ route('rutas.edit', $ruta->id) }}" class="btn btn-secundario">Editar</a>
                @endcan
                @can('usar', 'rutas.cancelar')
                    <form method="POST" action="{{ route('rutas.cancelar', $ruta->id) }}"
                          onsubmit="return confirm('¿Cancelar esta ruta? No se podrá reactivar.')">
                        @csrf
                        <button type="submit" class="btn btn-peligro">Cancelar ruta</button>
                    </form>
                @endcan
            @elseif ($ruta->tieneEstado('De regreso'))
                @can('usar', 'rutas.finalizar')
                    <form method="POST" action="{{ route('rutas.finalizar', $ruta->id) }}"
                          onsubmit="return confirm('¿El vehículo ya regresó? Se registrará la hora de regreso.')">
                        @csrf
                        <button type="submit" class="btn btn-primario">Finalizar ruta</button>
                    </form>
                @endcan
            @endif
            @if ($ruta->tieneEstado('Programada', 'Cancelada'))
                @can('usar', 'rutas.destroy')
                    <form method="POST" action="{{ route('rutas.destroy', $ruta->id) }}"
                          onsubmit="return confirm('¿Enviar esta ruta a la papelera?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-peligro">Eliminar</button>
                    </form>
                @endcan
            @endif
        </x-slot:acciones>
        <x-slot:cifras>
            <x-ficha-cifra etiqueta="Fecha" destacado>{{ $ruta->fecha?->format('d/m/Y') }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Entregas">{{ $marcadas }} de {{ $entregas->count() }} marcadas</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Salida">{{ $ruta->hora_salida?->format('d/m/Y H:i') ?? '—' }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Regreso">{{ $ruta->hora_regreso?->format('d/m/Y H:i') ?? '—' }}</x-ficha-cifra>
        </x-slot:cifras>
    </x-ficha>

    @if ($paso)
        <div class="mb-6 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
            <p class="flex items-center gap-2"><x-icono nombre="info" class="size-5 shrink-0" /> {{ $paso }}</p>
            @if ($ruta->tieneEstado('En curso') && $entregas->isNotEmpty())
                <div class="mt-2 h-2 w-full max-w-md overflow-hidden rounded-full bg-white" role="progressbar"
                     aria-valuemin="0" aria-valuemax="{{ $entregas->count() }}" aria-valuenow="{{ $marcadas }}" aria-label="Entregas marcadas">
                    <div class="h-full rounded-full bg-marca" style="width: {{ round($marcadas / $entregas->count() * 100) }}%"></div>
                </div>
            @endif
        </div>
    @endif

    @error('ruta')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror


    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,20rem)] lg:items-start">
        <x-ficha-seccion titulo="Entregas" icono="pedido">
            @forelse ($entregas as $entrega)
                @include('rutas._entrega', ['volver' => 'ruta'])
            @empty
                <p class="text-sm text-tinta-suave">Aún no lleva pedidos. Se asignan desde el detalle de cada pedido a domicilio.</p>
            @endforelse
        </x-ficha-seccion>

        <div class="space-y-6">
            <x-ficha-seccion titulo="Personal" icono="personas">
                @if ($ruta->personal->isEmpty())
                    <p class="text-sm text-tinta-suave">Sin personal asignado: edite la ruta para elegir conductor y repartidores antes de iniciarla.</p>
                @else
                    <ul class="space-y-3">
                        @foreach ($ruta->personal as $participacion)
                            <li class="flex items-center justify-between gap-3">
                                <span class="min-w-0">
                                    <span class="block font-medium">{{ $participacion->nombreEmpleado() }}</span>
                                    <span class="block text-xs text-tinta-suave">{{ $participacion->empleado?->cargo?->nombre }}</span>
                                </span>
                                <span class="insignia bg-slate-100 text-slate-700">{{ $participacion->rol?->nombre }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ficha-seccion>
            @if ($ruta->observacion)
                <x-ficha-seccion titulo="Observación" icono="documento">
                    <p class="text-sm whitespace-pre-line">{{ $ruta->observacion }}</p>
                </x-ficha-seccion>
            @endif
        </div>
    </div>

    <x-auditoria :modelo="$ruta" />
@endsection
