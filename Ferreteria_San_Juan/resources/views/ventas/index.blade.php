@extends('layouts.app')

@section('title', 'Ventas')

@section('content')
    <x-encabezado titulo="Ventas" descripcion="Ventas del punto de venta con su factura.">
        @can('usar', 'ventas.create')
            <a href="{{ route('ventas.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nueva venta</a>
        @endcan
    </x-encabezado>

    @php
        $hoy = today()->toDateString();
        $inicioMes = today()->startOfMonth()->toDateString();
        $ventasTexto = fn (int $n) => $n.($n === 1 ? ' venta pagada' : ' ventas pagadas');
    @endphp
    <ul class="mb-5 grid gap-3 sm:grid-cols-3" aria-label="Indicadores de ventas">
        <li><x-indicador titulo="Vendido hoy" :valor="'L '.number_format($indicadores['hoy']['total'], 2)" icono="venta" tono="marca"
                         :detalle="$ventasTexto($indicadores['hoy']['cantidad'])"
                         :enlace="route('ventas.index', ['fecha_desde' => $hoy, 'fecha_hasta' => $hoy])" /></li>
        <li><x-indicador titulo="Vendido este mes" :valor="'L '.number_format($indicadores['mes']['total'], 2)" icono="grafica"
                         :detalle="$ventasTexto($indicadores['mes']['cantidad'])"
                         :enlace="route('ventas.index', ['fecha_desde' => $inicioMes, 'fecha_hasta' => $hoy])" /></li>
        <li><x-indicador titulo="Anuladas este mes" :valor="number_format($indicadores['anuladas_mes']['cantidad'])" icono="agotado"
                         :tono="$indicadores['anuladas_mes']['cantidad'] ? 'peligro' : 'neutral'"
                         :detalle="'L '.number_format($indicadores['anuladas_mes']['total'], 2).' devueltos al inventario'"
                         :enlace="route('ventas.index', array_filter(['estado_venta_id' => $anulada, 'fecha_desde' => $inicioMes, 'fecha_hasta' => $hoy]))" /></li>
    </ul>

    @error('venta')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <section class="listado">
        <form method="GET" action="{{ route('ventas.index') }}" data-list-form data-region="ventas-region"
              class="listado-filtros grid grid-cols-2 gap-3 lg:grid-cols-6" role="search" aria-label="Buscar ventas">
            <div class="col-span-2">
                <label for="q" class="etiqueta">Buscar</label>
                <div class="relative">
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="q" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="100" autocomplete="off"
                       placeholder="N.º de factura o venta, cotización, cliente"
                       class="campo pl-9">
                </div>
            </div>
            <div>
                <label for="estado_venta_id" class="etiqueta">Estado</label>
                <select id="estado_venta_id" name="estado_venta_id" class="campo">
                    <option value="">Todos</option>
                    @foreach ($estados as $estado)
                        <option value="{{ $estado->id }}" @selected(($filtros['estado_venta_id'] ?? null) == $estado->id)>{{ $estado->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="metodo_pago_id" class="etiqueta">Método de pago</label>
                <select id="metodo_pago_id" name="metodo_pago_id" class="campo">
                    <option value="">Todos</option>
                    @foreach ($metodos as $metodo)
                        <option value="{{ $metodo->id }}" @selected(($filtros['metodo_pago_id'] ?? null) == $metodo->id)>{{ $metodo->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="fecha_desde" class="etiqueta">Desde</label>
                <input id="fecha_desde" name="fecha_desde" type="date" value="{{ $filtros['fecha_desde'] ?? '' }}"
                       class="campo">
            </div>
            <div>
                <label for="fecha_hasta" class="etiqueta">Hasta</label>
                <input id="fecha_hasta" name="fecha_hasta" type="date" value="{{ $filtros['fecha_hasta'] ?? '' }}"
                       class="campo">
            </div>
            <div class="col-span-full flex flex-wrap items-center gap-2">
                <button type="submit" class="btn btn-secundario">Buscar</button>
                <a href="{{ route('ventas.index') }}" data-list-clear class="btn btn-secundario">Limpiar</a>
                <x-ver-eliminados :filtros="$filtros" />
            </div>
        </form>

        <p data-list-status aria-live="polite" class="listado-estado"></p>

        <div id="ventas-region" data-list-region>
            @include('ventas._tabla')
        </div>
    </section>
@endsection
