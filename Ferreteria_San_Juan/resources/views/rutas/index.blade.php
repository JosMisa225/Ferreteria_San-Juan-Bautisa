@extends('layouts.app')

@section('title', 'Rutas')

@section('content')
    <x-encabezado titulo="Rutas de reparto" descripcion="Viajes de reparto con su vehículo y su personal.">
        @can('usar', 'rutas.create')
            @if ($faltaPersonal)
                {{-- Sin conductor o sin repartidor libres hoy no hay viaje: el botón no lleva a ningún lado. --}}
                <button type="button" class="btn btn-primario cursor-not-allowed opacity-50" disabled aria-describedby="falta-personal">
                    <x-icono nombre="mas" /> Nueva ruta
                </button>
            @else
                <a href="{{ route('rutas.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nueva ruta</a>
            @endif
        @endcan
    </x-encabezado>

    @error('ruta')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror
    @if ($faltaPersonal && ! $errors->has('ruta'))
        <div id="falta-personal" class="aviso-atencion mb-6" role="status">{{ $faltaPersonal }} Vea el personal de hoy debajo de la tabla.</div>
    @endif

    <section class="listado">
        <form method="GET" action="{{ route('rutas.index') }}" data-list-form data-region="rutas-region"
              class="listado-filtros grid grid-cols-2 gap-3 lg:grid-cols-6" role="search" aria-label="Buscar rutas">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <div class="relative">
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="Código, placa, personal u observación" class="campo pl-9">
                </div>
            </div>
            <div>
                <label for="estado_ruta_id" class="etiqueta">Estado</label>
                <select id="estado_ruta_id" name="estado_ruta_id" class="campo">
                    <option value="">Todos</option>
                    @foreach ($estados as $estado)
                        <option value="{{ $estado->id }}" @selected(($filtros['estado_ruta_id'] ?? null) == $estado->id)>{{ $estado->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="vehiculo_id" class="etiqueta">Vehículo</label>
                <select id="vehiculo_id" name="vehiculo_id" class="campo">
                    <option value="">Todos</option>
                    @foreach ($vehiculos as $vehiculo)
                        <option value="{{ $vehiculo->id }}" @selected(($filtros['vehiculo_id'] ?? null) == $vehiculo->id)>{{ $vehiculo->descripcion() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="fecha_desde" class="etiqueta">Desde</label>
                <input id="fecha_desde" name="fecha_desde" type="date" value="{{ $filtros['fecha_desde'] ?? '' }}" class="campo">
            </div>
            <div>
                <label for="fecha_hasta" class="etiqueta">Hasta</label>
                <input id="fecha_hasta" name="fecha_hasta" type="date" value="{{ $filtros['fecha_hasta'] ?? '' }}" class="campo">
            </div>
            <div class="col-span-full flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('rutas.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" permiso="rutas.restore" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="listado-estado"></p>

        <div id="rutas-region" data-list-region>
            @include('rutas._tabla')
        </div>
    </section>

    {{-- Quién puede salir hoy: libre o en qué ruta va. --}}
    <section class="mt-6 grid gap-4 lg:grid-cols-2 lg:items-start" aria-label="Personal de reparto de hoy">
        @foreach (['conductores' => 'Conductores', 'repartidores' => 'Repartidores'] as $lista => $titulo)
            @php($libres = $personal[$lista]->whereNull('ocupado')->count())
            <div class="tarjeta">
                <h2 class="mb-1 flex flex-wrap items-baseline justify-between gap-2 text-lg font-medium">
                    {{ $titulo }}
                    <span class="text-sm font-normal {{ $libres ? 'text-tinta-suave' : 'text-red-700' }}">{{ $libres }} de {{ $personal[$lista]->count() }} disponibles</span>
                </h2>
                @if ($personal[$lista]->isEmpty())
                    <p class="text-sm text-tinta-suave">No hay empleados con cargo {{ implode(' o ', config('ferreteria.rutas.cargos_'.($lista === 'conductores' ? 'conductor' : 'repartidor'))) }}.</p>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($personal[$lista] as $empleado)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                <span>
                                    {{ $empleado['texto'] }}
                                    @if ($lista === 'repartidores')<span class="text-sm text-tinta-suave">· {{ $empleado['detalle'] }}</span>@endif
                                </span>
                                @if ($empleado['ocupado'])
                                    <span class="insignia bg-amber-100 text-amber-800">En {{ $empleado['ocupado'] }}</span>
                                @else
                                    <span class="insignia bg-green-100 text-green-800">Disponible</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endforeach
    </section>
@endsection
