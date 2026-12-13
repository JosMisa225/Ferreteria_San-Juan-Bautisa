<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Inicio') · {{ config('ferreteria.nombre') }}</title>
    <link rel="icon" type="image/webp" href="{{ asset('img/logo.webp') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-fondo text-tinta">
    @auth
        <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2">Saltar al contenido</a>

        {{-- Celular y tableta: barra superior; <details> abre el menú sin JavaScript. --}}
        <header class="sticky top-0 z-30 bg-acero text-white lg:hidden">
            <div class="franja h-1.5" aria-hidden="true"></div>
            <details>
                <summary class="flex min-h-14 list-none items-center justify-between gap-3 px-4 [&::-webkit-details-marker]:hidden">
                    <span class="flex items-center gap-3 font-semibold"><x-emblema tamano="size-9" /> {{ config('ferreteria.nombre') }}</span>
                    <span class="flex items-center gap-2"><x-icono nombre="menu" class="size-6" /> Menú</span>
                </summary>
                <div class="max-h-[calc(100dvh-3.875rem)] overflow-y-auto border-t border-acero-claro scheme-dark">
                    <div class="p-3">@include('layouts._menu')</div>
                    @include('layouts._cuenta')
                </div>
            </details>
        </header>

        {{-- Escritorio: menú lateral fijo. --}}
        <aside class="fixed inset-y-0 left-0 z-20 hidden w-60 flex-col bg-acero lg:flex">
            <div class="franja h-1.5 shrink-0" aria-hidden="true"></div>
            <a href="{{ route('dashboard') }}" class="flex shrink-0 items-center gap-3 px-5 py-5 leading-tight font-semibold text-white">
                <x-emblema />
                <span><span class="block text-xs font-medium tracking-[0.2em] text-marca-viva uppercase">Ferretería</span> San Juan Bautista</span>
            </a>
            <div class="flex-1 overflow-y-auto px-3 pb-4 scheme-dark">
                @include('layouts._menu')
            </div>
            @include('layouts._cuenta')
        </aside>
    @endauth

    <main id="contenido" class="px-4 py-6 sm:px-6 lg:py-8 @auth lg:ml-60 lg:px-8 @endauth">
        <div class="mx-auto max-w-6xl">
            @include('layouts._pestanas')

            @if (session('status'))
                <div class="aviso-exito" role="status">{{ session('status') }}</div>
            @endif

            @yield('content')
        </div>
    </main>
    @stack('dialogos')
</body>
</html>
