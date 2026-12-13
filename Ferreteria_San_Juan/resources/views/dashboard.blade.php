@extends('layouts.app')

@section('title', 'Inicio')

@section('content')
    {{-- Bienvenida: banda azul marino con la franja de seguridad y las acciones rápidas. --}}
    <section class="tarjeta-marca relative mb-6 overflow-hidden" aria-labelledby="bienvenida">
        <div class="franja absolute inset-x-0 top-0 h-1.5" aria-hidden="true"></div>
        <div class="relative flex flex-wrap items-center justify-between gap-4 pt-2">
            <div class="flex items-center gap-4">
                <x-emblema tamano="size-14" />
                <div>
                    <p class="text-xs font-semibold tracking-[0.2em] text-marca-viva uppercase">Ferretería San Juan Bautista</p>
                    <h1 id="bienvenida" class="text-2xl font-semibold sm:text-3xl">Bienvenido, {{ auth()->user()->name }}</h1>
                    <p class="mt-1 text-slate-300">Resumen del {{ now()->translatedFormat('l j \d\e F \d\e Y') }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                @can('usar', 'ventas.create')
                    <a href="{{ route('ventas.create') }}" class="btn btn-primario"><x-icono nombre="mas" /> Nueva venta</a>
                @endcan
                @can('usar', 'pedidos.create')
                    <a href="{{ route('pedidos.create') }}" class="btn border-white/30 bg-white/10 text-white hover:bg-white hover:text-acero"><x-icono nombre="mas" /> Nuevo pedido</a>
                @endcan
            </div>
        </div>
    </section>

    @if ($aviso_cai)
        <p class="aviso-atencion mb-6" role="status">{{ $aviso_cai }}
            @can('usar', 'cai.index') <a href="{{ route('cai.index') }}" class="enlace font-medium">Revisar CAI</a> @endcan
        </p>
    @endif

    {{-- Las ventas solo llegan si el rol puede verlas. --}}
    <ul class="grid grid-cols-2 gap-3 sm:gap-4 {{ $ventas_hoy ? 'xl:grid-cols-4' : 'sm:grid-cols-3' }}">
        @foreach (array_filter([
            $ventas_hoy ? ['Ventas de hoy', 'L '.number_format($ventas_hoy['total'], 2),
                $ventas_hoy['cantidad'].($ventas_hoy['cantidad'] === 1 ? ' venta' : ' ventas').' · L '.number_format($ventas_mes['total'], 2).' este mes',
                route('ventas.index', ['fecha_desde' => today()->toDateString(), 'fecha_hasta' => today()->toDateString()])] : null,
            ['Pedidos pendientes', $total_pedidos, 'Por entregar o retirar', route('pedidos.index')],
            ['Rutas en curso', $total_rutas_en_curso, 'Vehículos repartiendo', route('rutas.index')],
            ['Poca existencia', $total_productos, 'Productos en o bajo el mínimo', route('productos.index', ['stock' => 'bajo'])],
        ]) as $i => [$nombre, $valor, $detalle, $enlace])
            @php($colores = [
                'bg-linear-to-br from-marca-viva to-marca text-white',
                'bg-linear-to-br from-acero to-acero-claro text-white',
                'bg-linear-to-br from-acero-claro to-[#2e5a8f] text-white',
                'bg-white text-tinta ring-2 ring-marca-viva/70',
            ][$loop->index % 4])
            <li class="min-w-0">
                <a href="{{ $enlace }}" class="cifra {{ $colores }}">
                    <span class="block text-sm font-medium opacity-85">{{ $nombre }}</span>
                    <span class="mt-1 block font-mono text-2xl font-semibold break-words sm:text-3xl">{{ $valor }}</span>
                    <span class="mt-1 block text-sm opacity-80">{{ $detalle }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    <section class="tarjeta mt-6" aria-labelledby="titulo-pedidos">
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <h2 id="titulo-pedidos" class="text-lg font-medium">Próximas entregas</h2>
            <a href="{{ route('pedidos.index') }}" class="enlace inline-flex min-h-11 items-center">Ver pedidos</a>
        </div>
        @if ($pedidos->isEmpty())
            <p class="text-tinta-suave">No hay pedidos pendientes.</p>
        @else
            <div class="overflow-x-auto">
                <table class="tabla">
                    <caption class="sr-only">Pedidos pendientes más próximos</caption>
                    <thead>
                        <tr>
                            <th scope="col">Pedido</th>
                            <th scope="col">Cliente</th>
                            <th scope="col">Entrega</th>
                            <th scope="col">Estimada</th>
                            <th scope="col">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pedidos as $pedido)
                            <tr>
                                <td class="font-mono"><a href="{{ route('pedidos.show', $pedido->id) }}" class="enlace">{{ $pedido->codigo }}</a></td>
                                <td class="min-w-36">{{ $pedido->cliente?->nombreMostrar() }}</td>
                                <td class="whitespace-nowrap">{{ $pedido->tipoEntrega?->nombre }}{{ $pedido->ruta ? ' · '.$pedido->ruta->codigo : '' }}</td>
                                <td class="whitespace-nowrap">
                                    {{ $pedido->fecha_entrega_estimada?->format('d/m/Y H:i') ?? '—' }}
                                    @if ($pedido->fecha_entrega_estimada?->isPast())
                                        <span class="insignia bg-red-100 text-red-800">Atrasado</span>
                                    @endif
                                </td>
                                <td>@include('pedidos._estado', ['estado' => $pedido->estado])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="tarjeta min-w-0" aria-labelledby="titulo-rutas">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                <h2 id="titulo-rutas" class="text-lg font-medium">Rutas de hoy</h2>
                <a href="{{ route('rutas.index') }}" class="enlace inline-flex min-h-11 items-center">Ver rutas</a>
            </div>
            @forelse ($rutas as $ruta)
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 py-3 last:border-0">
                    <div class="min-w-0">
                        <a href="{{ route('rutas.show', $ruta->id) }}" class="enlace font-mono">{{ $ruta->codigo }}</a>
                        <p class="text-sm">{{ $ruta->vehiculo?->descripcion() }} · {{ $ruta->conductor()?->nombreEmpleado() ?? 'Sin conductor' }}</p>
                        <p class="text-sm text-tinta-suave">
                            {{ $ruta->pedidos_count === 0 ? 'Sin pedidos' : $ruta->pedidos_pendientes_count.' de '.$ruta->pedidos_count.' pedidos por entregar' }}
                            @unless ($ruta->fecha->isToday()) · del {{ $ruta->fecha->format('d/m/Y') }} @endunless
                        </p>
                    </div>
                    @include('rutas._estado', ['estado' => $ruta->estado])
                </div>
            @empty
                <p class="text-tinta-suave">No hay rutas en curso ni programadas para hoy.</p>
            @endforelse
            @if ($total_rutas > $rutas->count())
                <p class="mt-2 text-sm text-tinta-suave">Se muestran {{ $rutas->count() }} de {{ $total_rutas }}.</p>
            @endif
        </section>

        <section class="tarjeta min-w-0" aria-labelledby="titulo-existencia">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                <h2 id="titulo-existencia" class="text-lg font-medium">Productos con poca existencia</h2>
                <a href="{{ route('productos.index', ['stock' => 'bajo']) }}" class="enlace inline-flex min-h-11 items-center">Ver {{ $total_productos > $productos->count() ? "los $total_productos" : 'productos' }}</a>
            </div>
            @forelse ($productos as $producto)
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-3 last:border-0">
                    <div class="min-w-0">
                        <a href="{{ route('productos.show', $producto->id) }}" class="enlace">{{ $producto->nombre }}</a>
                        <p class="font-mono text-sm text-tinta-suave">{{ $producto->codigo }}</p>
                    </div>
                    <p class="text-right text-sm whitespace-nowrap">
                        @if ((float) $producto->existencia <= 0)
                            <span class="insignia bg-red-100 text-red-800">Agotado</span>
                        @else
                            <span class="font-medium">Hay {{ (float) $producto->existencia }} {{ $producto->unidadMedida?->abreviatura }}</span>
                        @endif
                        <br><span class="text-tinta-suave">Mínimo {{ (float) $producto->existencia_minima }}</span>
                    </p>
                </div>
            @empty
                <p class="text-tinta-suave">Todos los productos están por encima de su mínimo.</p>
            @endforelse
        </section>
    </div>

    {{-- Accesos a los módulos del sistema, en el orden del planteamiento, con sus pestañas. --}}
    <section class="mt-8" aria-labelledby="titulo-modulos">
        <h2 id="titulo-modulos" class="titulo mb-4 text-xl sm:text-2xl">Módulos</h2>
        <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach (\App\Support\Modulos::visibles(auth()->user()) as $modulo)
                <li class="tarjeta group relative flex flex-col gap-3 overflow-hidden border-t-4 border-t-marca-viva">
                    <div class="flex items-center gap-3">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-acero text-marca-viva shadow-md transition-colors group-hover:bg-marca group-hover:text-white">
                            <x-icono :nombre="$modulo['icono']" class="size-6" />
                        </span>
                        <div>
                            <p class="font-mono text-xs text-tinta-suave">Módulo {{ $modulo['numero'] }}</p>
                            <a href="{{ route($modulo['pestanas'][0][0].'.index') }}" class="text-lg font-semibold text-tinta after:absolute after:inset-0 hover:text-marca">{{ $modulo['nombre'] }}</a>
                        </div>
                    </div>
                    <p class="flex flex-wrap gap-1.5">
                        @foreach ($modulo['pestanas'] as [, $texto])
                            <span class="insignia bg-acero/5 text-acero">{{ $texto }}</span>
                        @endforeach
                    </p>
                </li>
            @endforeach
        </ul>
    </section>
@endsection
