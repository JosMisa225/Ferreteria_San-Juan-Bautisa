@extends('layouts.app')

@section('title', 'Vehículo '.$vehiculo->placa)

@section('content')
    <x-ficha :titulo="$vehiculo->modelo?->marca?->nombre.' '.$vehiculo->modelo?->nombre" icono="camion" :volver="route('vehiculos.index')">
        <x-slot:estado>
            <span class="placa">{{ $vehiculo->placa }}</span>
        </x-slot:estado>
        <x-slot:meta>{{ $vehiculo->tipoNombre() }}{{ $vehiculo->anio ? ' · '.$vehiculo->anio : '' }}{{ $vehiculo->color ? ' · '.$vehiculo->color : '' }}</x-slot:meta>
        <x-slot:acciones>
            @can('usar', 'vehiculos.edit')
                <a href="{{ route('vehiculos.edit', $vehiculo->id) }}" class="btn btn-primario"><x-icono nombre="lapiz" class="size-4" /> Editar</a>
            @endcan
            @can('usar', 'vehiculos.destroy')
                <form method="POST" action="{{ route('vehiculos.destroy', $vehiculo->id) }}"
                      onsubmit="return confirm('¿Enviar este vehículo a la papelera?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-secundario text-red-700 hover:bg-red-50"><x-icono nombre="papelera" class="size-4" /> Eliminar</button>
                </form>
            @endcan
        </x-slot:acciones>
        <x-slot:cifras>
            <x-ficha-cifra etiqueta="Tipo">{{ $vehiculo->tipoNombre() }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Año">{{ $vehiculo->anio ?? '—' }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Color">{{ $vehiculo->color ?? '—' }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Rutas realizadas">{{ $vehiculo->rutas_count }}</x-ficha-cifra>
        </x-slot:cifras>
    </x-ficha>

    <x-ficha-seccion titulo="Últimas rutas" icono="mapa" plano>
        @if ($vehiculo->rutas->isEmpty())
            <p class="p-4 text-sm text-tinta-suave sm:px-5">Todavía no ha salido en ninguna ruta.</p>
        @else
            <ul class="divide-y divide-linea">
                @foreach ($vehiculo->rutas as $ruta)
                    <li>
                        @can('usar', 'rutas.show')
                            <a href="{{ route('rutas.show', $ruta->id) }}" class="flex min-h-11 items-center justify-between gap-3 px-4 py-2 hover:bg-superficie-2 sm:px-5">
                        @else
                            <div class="flex min-h-11 items-center justify-between gap-3 px-4 py-2 sm:px-5">
                        @endcan
                            <span><span class="font-mono text-sm font-medium">{{ $ruta->codigo }}</span> <span class="text-sm text-tinta-suave">· {{ $ruta->fecha?->format('d/m/Y') }}</span></span>
                            @include('rutas._estado', ['estado' => $ruta->estado])
                        @can('usar', 'rutas.show')</a>@else</div>@endcan
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ficha-seccion>

    <x-auditoria :modelo="$vehiculo" />
@endsection
