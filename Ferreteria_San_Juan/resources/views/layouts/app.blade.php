<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Inicio') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 text-gray-900">
    @auth
        <header class="bg-white shadow">
            <nav class="mx-auto flex max-w-6xl items-center justify-between gap-6 px-4 py-3" aria-label="Principal">
                <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                    <a href="{{ route('dashboard') }}" class="font-semibold">{{ config('app.name') }}</a>
                    <a href="{{ route('productos.index') }}" class="text-sm hover:underline @if (request()->routeIs('productos.*')) font-semibold text-blue-700 @endif">Productos</a>
                    <a href="{{ route('clientes.index') }}" class="text-sm hover:underline @if (request()->routeIs('clientes.*')) font-semibold text-blue-700 @endif">Clientes</a>
                    <a href="{{ route('direcciones.index') }}" class="text-sm hover:underline @if (request()->routeIs('direcciones.*')) font-semibold text-blue-700 @endif">Direcciones</a>
                    <a href="{{ route('proveedores.index') }}" class="text-sm hover:underline @if (request()->routeIs('proveedores.*')) font-semibold text-blue-700 @endif">Proveedores</a>
                    <a href="{{ route('compras.index') }}" class="text-sm hover:underline @if (request()->routeIs('compras.*')) font-semibold text-blue-700 @endif">Compras</a>
                    <a href="{{ route('inventario.index') }}" class="text-sm hover:underline @if (request()->routeIs('inventario.*')) font-semibold text-blue-700 @endif">Kardex</a>
                    <a href="{{ route('vehiculos.index') }}" class="text-sm hover:underline @if (request()->routeIs('vehiculos.*')) font-semibold text-blue-700 @endif">Vehículos</a>
                    @can('administrar-empleados')
                        <a href="{{ route('empleados.index') }}" class="text-sm hover:underline @if (request()->routeIs('empleados.*')) font-semibold text-blue-700 @endif">Empleados</a>
                    @endcan
                    <a href="{{ route('cotizaciones.index') }}" class="text-sm hover:underline @if (request()->routeIs('cotizaciones.*')) font-semibold text-blue-700 @endif">Cotizaciones</a>
                    <a href="{{ route('ventas.index') }}" class="text-sm hover:underline @if (request()->routeIs('ventas.*')) font-semibold text-blue-700 @endif">Ventas</a>
                    <a href="{{ route('cai.index') }}" class="text-sm hover:underline @if (request()->routeIs('cai.*')) font-semibold text-blue-700 @endif">CAI</a>
                </div>
                <div class="flex shrink-0 items-center gap-4">
                    <span class="text-sm text-gray-600">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded bg-gray-800 px-3 py-1.5 text-sm text-white hover:bg-gray-700">
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            </nav>
        </header>
    @endauth

    <main class="mx-auto max-w-6xl px-4 py-8">
        @if (session('status'))
            <div class="mb-4 rounded border border-green-300 bg-green-50 px-4 py-2 text-green-800" role="status">
                {{ session('status') }}
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
