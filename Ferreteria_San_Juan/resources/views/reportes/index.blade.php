{{--
    Reportes del administrador para un rango de fechas (ReporteQuery, la misma que la API).
    Se imprimen con el navegador: el menú, las pestañas y el formulario no salen en papel.
--}}
@extends('layouts.app')

@section('title', 'Reportes')

@php
    $r = $reporte;
    $lempiras = fn ($monto) => 'L '.number_format((float) $monto, 2);
    $cantidad = fn ($valor) => rtrim(rtrim(number_format((float) $valor, 2), '0'), '.');
    $fecha = fn (string $dia) => \Carbon\Carbon::parse($dia)->translatedFormat('d M Y');
    $hoy = today();
    $rapidos = [
        'Hoy' => [$hoy, $hoy],
        'Últimos 7 días' => [$hoy->copy()->subDays(6), $hoy],
        'Este mes' => [$hoy->copy()->startOfMonth(), $hoy],
        'Mes anterior' => [$hoy->copy()->subMonthNoOverflow()->startOfMonth(), $hoy->copy()->subMonthNoOverflow()->endOfMonth()],
        'Este año' => [$hoy->copy()->startOfYear(), $hoy],
    ];
    $maxDia = max(array_column($r['ventas_por_dia'], 'total') ?: [0]);
@endphp

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="titulo">Reportes</h1>
            <p class="mt-1 text-tinta-suave">
                Del {{ $fecha($r['desde']) }} al {{ $fecha($r['hasta']) }}.
                <span class="hidden print:inline">Generado el {{ now()->translatedFormat('d M Y, h:i a') }} por {{ auth()->user()->name }}.</span>
            </p>
        </div>
        <button type="button" onclick="window.print()" class="btn btn-secundario print:hidden">
            <x-icono nombre="imprimir" /> Imprimir
        </button>
    </div>

    {{-- Rango de fechas. --}}
    <section class="tarjeta mb-6 print:hidden" aria-label="Rango de fechas">
        <form method="GET" action="{{ route('reportes.index') }}#resultados" class="flex flex-wrap items-end gap-3" novalidate data-form-reporte>
            <div>
                <label for="desde" class="etiqueta">Desde</label>
                <input id="desde" name="desde" type="date" value="{{ old('desde', $r['desde']) }}" max="{{ $hoy->toDateString() }}" class="campo"
                       @error('desde') aria-invalid="true" aria-describedby="desde-error" @enderror>
            </div>
            <div>
                <label for="hasta" class="etiqueta">Hasta</label>
                <input id="hasta" name="hasta" type="date" value="{{ old('hasta', $r['hasta']) }}" max="{{ $hoy->toDateString() }}" class="campo"
                       @error('hasta') aria-invalid="true" aria-describedby="hasta-error" @enderror>
            </div>
            {{-- Sin botón: el reporte se actualiza solo al elegir las fechas (reporte.js). Sin JavaScript sí hace falta. --}}
            <noscript><button type="submit" class="btn btn-primario">Ver reporte</button></noscript>
            <p data-actualizando class="hidden min-h-11 items-center gap-2 text-sm text-tinta-suave" role="status">
                <svg class="size-4 animate-spin motion-reduce:animate-none" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.3" stroke-width="3" />
                    <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                </svg>
                Actualizando el reporte…
            </p>
            @error('desde')<p id="desde-error" class="campo-error w-full">{{ $message }}</p>@enderror
            @error('hasta')<p id="hasta-error" class="campo-error w-full">{{ $message }}</p>@enderror
        </form>
        <div class="mt-4 flex flex-wrap gap-2" aria-label="Rangos rápidos">
            @foreach ($rapidos as $nombre => [$desde, $hasta])
                @php($activo = $desde->toDateString() === $r['desde'] && $hasta->toDateString() === $r['hasta'])
                <a href="{{ route('reportes.index', ['desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString()]) }}#resultados"
                   @if ($activo) aria-current="true" @endif
                   class="inline-flex min-h-10 items-center rounded-full border px-4 text-sm font-medium transition-colors {{ $activo ? 'border-acero bg-acero text-white' : 'border-linea bg-white text-tinta hover:border-acero/40' }}">
                    {{ $nombre }}
                </a>
            @endforeach
        </div>
    </section>

    {{-- Cambiar las fechas y los rangos rápidos traen aquí (#resultados): se ve que el reporte cambió. --}}
    <h2 id="resultados" tabindex="-1" class="mb-4 scroll-mt-20 text-lg font-semibold focus:outline-none print:hidden" data-resultados>
        Reporte del {{ $fecha($r['desde']) }} al {{ $fecha($r['hasta']) }}
    </h2>

    @unless ($r['hay_datos'])
        <div class="aviso-atencion mb-6" role="status">
            No hay ventas ni compras del {{ $fecha($r['desde']) }} al {{ $fecha($r['hasta']) }}.
            @if ($r['registros']['desde'])
                Los movimientos registrados van del {{ $fecha($r['registros']['desde']) }} al {{ $fecha($r['registros']['hasta']) }}.
            @endif
        </div>
    @endunless

    {{-- Resumen. --}}
    <ul class="grid gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-4" aria-label="Resumen del periodo">
        @foreach ([
            ['Vendido', $lempiras($r['resumen']['vendido']), $r['resumen']['ventas'].($r['resumen']['ventas'] === 1 ? ' venta' : ' ventas').' pagadas · ISV incluido'],
            ['Ticket promedio', $lempiras($r['resumen']['ticket_promedio']), 'Por venta pagada'],
            ['Comprado', $lempiras($r['resumen']['comprado']), $r['resumen']['compras'].($r['resumen']['compras'] === 1 ? ' compra' : ' compras').' a proveedores'],
            ['Anulado', $lempiras($r['resumen']['anulado']), $r['resumen']['anuladas'].($r['resumen']['anuladas'] === 1 ? ' venta anulada' : ' ventas anuladas').' · '.$r['resumen']['pedidos_entregados'].' pedidos entregados'],
        ] as [$nombre, $valor, $detalle])
            <li class="tarjeta min-w-0 {{ $loop->first ? 'border-l-4 border-l-marca-viva' : '' }}">
                <span class="block text-sm font-medium text-tinta-suave">{{ $nombre }}</span>
                <span class="mt-1 block font-mono text-2xl font-semibold whitespace-nowrap text-tinta">{{ $valor }}</span>
                <span class="mt-1 block text-sm text-tinta-suave">{{ $detalle }}</span>
            </li>
        @endforeach
    </ul>

    {{-- Ventas por día: barra proporcional al total del día; los números van al lado. --}}
    <section class="tarjeta mt-6 break-inside-avoid" aria-labelledby="titulo-dias">
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
            <h2 id="titulo-dias" class="text-lg font-medium">Ventas por día</h2>
            <a href="{{ route('ventas.index', ['fecha_desde' => $r['desde'], 'fecha_hasta' => $r['hasta']]) }}" class="enlace text-sm print:hidden">Ver las ventas</a>
        </div>
        @if ($r['ventas_por_dia'])
            <div class="overflow-x-auto">
                <table class="tabla">
                    <caption class="sr-only">Ventas pagadas por día</caption>
                    <thead>
                        <tr>
                            <th scope="col">Día</th>
                            <th scope="col" class="w-1/2"><span class="sr-only">Proporción</span></th>
                            <th scope="col" class="text-right">Ventas</th>
                            <th scope="col" class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($r['ventas_por_dia'] as $dia)
                            <tr>
                                <td class="whitespace-nowrap">{{ \Carbon\Carbon::parse($dia['dia'])->translatedFormat('D d M') }}</td>
                                <td aria-hidden="true">
                                    <span class="block h-3 rounded-full bg-marca-viva print:bg-acero" style="width: {{ $maxDia > 0 ? max(2, round($dia['total'] / $maxDia * 100)) : 0 }}%"></span>
                                </td>
                                <td class="text-right font-mono">{{ $dia['cantidad'] }}</td>
                                <td class="text-right font-mono whitespace-nowrap">{{ $lempiras($dia['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-tinta-suave">No hubo ventas pagadas en estas fechas.</p>
        @endif
    </section>

    {{-- Más vendidos, a todo el ancho. --}}
    <section class="tarjeta mt-6 min-w-0 break-inside-avoid" aria-labelledby="titulo-top">
            <h2 id="titulo-top" class="mb-3 text-lg font-medium">Productos más vendidos</h2>
            @if ($r['mas_vendidos'])
                <div class="overflow-x-auto">
                    <table class="tabla">
                        <caption class="sr-only">Los {{ \App\Queries\ReporteQuery::LIMITE }} productos con más unidades vendidas</caption>
                        <thead>
                            <tr>
                                <th scope="col" class="w-10">#</th>
                                <th scope="col">Producto</th>
                                <th scope="col" class="text-right">Cantidad</th>
                                <th scope="col" class="text-right">Vendido</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($r['mas_vendidos'] as $producto)
                                <tr>
                                    <td class="font-mono text-tinta-suave">{{ $loop->iteration }}</td>
                                    <td>
                                        <a href="{{ route('productos.show', $producto['id']) }}" class="enlace">
                                            <span class="font-mono text-sm">{{ $producto['codigo'] }}</span> · {{ $producto['nombre'] }}
                                        </a>
                                    </td>
                                    <td class="text-right font-mono whitespace-nowrap">{{ $cantidad($producto['cantidad']) }} {{ $producto['unidad'] }}</td>
                                    <td class="text-right font-mono whitespace-nowrap">{{ $lempiras($producto['total']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-tinta-suave">Sin productos vendidos en estas fechas.</p>
            @endif
        </section>

    {{-- Columnas equilibradas: cada panel cae donde haya espacio, sin huecos debajo de los cortos. --}}
    <div class="mt-6 gap-6 xl:columns-2 [&>section]:mb-6 [&>section]:w-full [&>section]:break-inside-avoid [&>section]:last:mb-0">

        @foreach ([
            ['titulo' => 'Por método de pago', 'filas' => $r['por_metodo'], 'columna' => 'Método', 'clave' => 'nombre', 'vacio' => 'Sin ventas en estas fechas.'],
            ['titulo' => 'Por cajero', 'filas' => $r['por_empleado'], 'columna' => 'Empleado', 'clave' => 'empleado', 'vacio' => 'Sin ventas en estas fechas.'],
        ] as $tabla)
            @php($suma = array_sum(array_column($tabla['filas'], 'total')))
            <section class="tarjeta min-w-0 overflow-x-auto break-inside-avoid" aria-label="{{ $tabla['titulo'] }}">
                <h2 class="mb-3 text-lg font-medium">{{ $tabla['titulo'] }}</h2>
                @if ($tabla['filas'])
                    <table class="tabla">
                        <thead>
                            <tr>
                                <th scope="col">{{ $tabla['columna'] }}</th>
                                <th scope="col" class="text-right">Ventas</th>
                                <th scope="col" class="text-right">Total</th>
                                <th scope="col" class="text-right">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tabla['filas'] as $fila)
                                <tr>
                                    <td>{{ $fila[$tabla['clave']] }}</td>
                                    <td class="text-right font-mono">{{ $fila['cantidad'] }}</td>
                                    <td class="text-right font-mono whitespace-nowrap">{{ $lempiras($fila['total']) }}</td>
                                    <td class="text-right font-mono text-tinta-suave">{{ $suma > 0 ? round($fila['total'] / $suma * 100) : 0 }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="text-tinta-suave">{{ $tabla['vacio'] }}</p>
                @endif
            </section>
        @endforeach

        {{-- Compras. --}}
        <section class="tarjeta min-w-0 overflow-x-auto break-inside-avoid" aria-labelledby="titulo-compras">
            <h2 id="titulo-compras" class="mb-3 text-lg font-medium">Compras por proveedor</h2>
            @if ($r['por_proveedor'])
                <table class="tabla">
                    <thead>
                        <tr>
                            <th scope="col">Proveedor</th>
                            <th scope="col" class="text-right">Compras</th>
                            <th scope="col" class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($r['por_proveedor'] as $fila)
                            <tr>
                                <td>{{ $fila['proveedor'] }}</td>
                                <td class="text-right font-mono">{{ $fila['compras'] }}</td>
                                <td class="text-right font-mono whitespace-nowrap">{{ $lempiras($fila['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="text-tinta-suave">No hubo compras en estas fechas.</p>
            @endif
        </section>

        {{-- Pedidos. --}}
        <section class="tarjeta min-w-0 overflow-x-auto break-inside-avoid" aria-labelledby="titulo-pedidos">
            <h2 id="titulo-pedidos" class="mb-3 text-lg font-medium">Pedidos registrados</h2>
            @if ($r['pedidos_por_estado'])
                <dl class="grid grid-cols-2 gap-x-6 gap-y-2 sm:grid-cols-3">
                    @foreach ($r['pedidos_por_estado'] as $fila)
                        <div>
                            <dt class="text-sm text-tinta-suave">{{ $fila['estado'] }}</dt>
                            <dd class="font-mono text-lg font-semibold">{{ $fila['cantidad'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            @else
                <p class="text-tinta-suave">No se registraron pedidos en estas fechas.</p>
            @endif

            <h3 class="mt-5 mb-2 font-medium">Entregas por personal de reparto</h3>
            @if ($r['entregas_por_empleado'])
                <table class="tabla">
                    <thead>
                        <tr>
                            <th scope="col">Empleado</th>
                            <th scope="col" class="text-right">Entregados</th>
                            <th scope="col" class="text-right">No recibidos</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($r['entregas_por_empleado'] as $fila)
                            <tr>
                                <td>{{ $fila['empleado'] }}</td>
                                <td class="text-right font-mono">{{ $fila['entregados'] }}</td>
                                <td class="text-right font-mono">{{ $fila['no_recibidos'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="text-sm text-tinta-suave">Ninguna entrega en ruta terminó en estas fechas.</p>
            @endif
        </section>

        {{-- Existencia baja: estado actual. --}}
        <section class="tarjeta min-w-0 overflow-x-auto break-inside-avoid" aria-labelledby="titulo-existencia">
            <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="titulo-existencia" class="text-lg font-medium">Existencia baja <span class="text-sm font-normal text-tinta-suave">(hoy)</span></h2>
                @if ($r['existencia_baja']['total'] > count($r['existencia_baja']['productos']))
                    <a href="{{ route('productos.index', ['stock' => 'bajo']) }}" class="enlace text-sm print:hidden">Ver los {{ $r['existencia_baja']['total'] }}</a>
                @endif
            </div>
            @if ($r['existencia_baja']['productos'])
                <table class="tabla">
                    <thead>
                        <tr>
                            <th scope="col">Producto</th>
                            <th scope="col" class="text-right">Hay</th>
                            <th scope="col" class="text-right">Mínimo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($r['existencia_baja']['productos'] as $producto)
                            <tr>
                                <td>
                                    <a href="{{ route('productos.show', $producto['id']) }}" class="enlace">
                                        <span class="font-mono text-sm">{{ $producto['codigo'] }}</span> · {{ $producto['nombre'] }}
                                    </a>
                                </td>
                                <td class="text-right font-mono whitespace-nowrap {{ $producto['existencia'] <= 0 ? 'font-semibold text-red-700' : '' }}">{{ $cantidad($producto['existencia']) }} {{ $producto['unidad'] }}</td>
                                <td class="text-right font-mono whitespace-nowrap text-tinta-suave">{{ $cantidad($producto['minima']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="text-tinta-suave">Todos los productos activos están sobre su mínimo.</p>
            @endif
        </section>
    </div>
@endsection
