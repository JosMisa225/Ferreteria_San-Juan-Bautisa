{{-- Menú principal agrupado. Se usa en el lateral (escritorio) y en el desplegable (celular). --}}
@php
    // grupo => [prefijo de ruta, texto, icono]
    $grupos = [
        'Ventas' => [
            ['ventas', 'Ventas', 'venta'],
            ['pedidos', 'Pedidos', 'pedido'],
            ['cotizaciones', 'Cotizaciones', 'documento'],
            ['clientes', 'Clientes', 'personas'],
            ['cai', 'CAI', 'numeral'],
        ],
        'Inventario' => [
            ['productos', 'Productos', 'producto'],
            ['compras', 'Compras', 'entrada'],
            ['proveedores', 'Proveedores', 'empresa'],
            ['inventario', 'Kardex', 'movimiento'],
        ],
        'Reparto' => [
            ['rutas', 'Rutas', 'mapa'],
            ['vehiculos', 'Vehículos', 'camion'],
        ],
        'Administración' => [
            ['empleados', 'Empleados', 'usuario'],
        ],
    ];
    // Solo los módulos que su rol puede ver; un grupo sin módulos no aparece.
    $grupos = array_filter(array_map(
        fn ($enlaces) => array_filter($enlaces, fn ($enlace) => auth()->user()->can('usar', $enlace[0].'.index')),
        $grupos,
    ));
@endphp

<nav aria-label="Principal" class="space-y-4">
    <a href="{{ route('dashboard') }}" class="menu-enlace" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
        <x-icono nombre="inicio" /> Inicio
    </a>
    @foreach ($grupos as $grupo => $enlaces)
        <div>
            <p class="mb-1 px-3 text-sm text-slate-400">{{ $grupo }}</p>
            <ul>
                @foreach ($enlaces as [$ruta, $texto, $icono])
                    <li>
                        <a href="{{ route($ruta.'.index') }}" class="menu-enlace" @if (request()->routeIs($ruta.'.*') || ($ruta === 'clientes' && request()->routeIs('direcciones.*'))) aria-current="page" @endif>
                            <x-icono :nombre="$icono" /> {{ $texto }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>
