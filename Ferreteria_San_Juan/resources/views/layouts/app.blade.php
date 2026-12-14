<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Inicio') · {{ config('ferreteria.nombre') }}</title>
    <link rel="icon" type="image/webp" href="{{ asset('img/logo-azul.webp') }}">
    {{-- Aplica el menú contraído antes de pintar, para que no salte al cargar. --}}
    <script>try { if (localStorage.getItem('menu') === 'compacto') document.documentElement.dataset.menu = 'compacto'; } catch (e) {}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-fondo font-sans text-tinta">
    @auth
        <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2">Saltar al contenido</a>

        {{-- Celular y tableta: barra superior con el perfil; <details> abre el menú sin JavaScript. --}}
        <header class="sticky top-0 z-30 bg-acero text-white lg:hidden">
            <div class="flex h-(--spacing-barra) items-center gap-2 px-3">
                <a href="{{ route('dashboard') }}" class="flex min-w-0 flex-1 items-center gap-2.5 font-semibold">
                    <x-emblema tamano="size-9" />
                    <span class="truncate">{{ config('ferreteria.nombre') }}</span>
                </a>
                @include('layouts._perfil', ['oscuro' => true])
                <details class="group/menu" data-desplegable>
                    <summary class="btn-icono size-11 list-none text-white hover:bg-white/10 hover:text-white" aria-label="Abrir menú">
                        <x-icono nombre="menu" class="size-6" />
                    </summary>
                    <div class="fixed inset-x-0 top-(--spacing-barra) max-h-[calc(100dvh-var(--spacing-barra))] overflow-y-auto border-t border-white/10 bg-acero p-3 shadow-lg scheme-dark">
                        @include('layouts._menu', ['lugar' => 'movil'])
                    </div>
                </details>
            </div>
        </header>

        {{-- Escritorio: menú lateral fijo que se puede contraer a solo iconos. --}}
        <aside id="menu-lateral" class="fixed inset-y-0 left-0 z-20 hidden w-(--spacing-menu) flex-col bg-acero transition-[width] duration-200 motion-reduce:transition-none lg:flex compacto:w-(--spacing-menu-compacto)">
            <a href="{{ route('dashboard') }}" class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-4 leading-tight font-semibold text-white compacto:justify-center compacto:px-0"
               title="{{ config('ferreteria.nombre') }}">
                <x-emblema tamano="size-10" />
                <span class="min-w-0 compacto:sr-only">
                    <span class="block text-[0.65rem] font-semibold tracking-[0.2em] text-marca-viva uppercase">Ferretería</span>
                    <span class="block truncate text-sm">San Juan Bautista</span>
                </span>
            </a>
            <div class="flex-1 overflow-x-hidden overflow-y-auto px-3 py-4 scheme-dark">
                @include('layouts._menu', ['lugar' => 'lateral'])
            </div>
            <div class="shrink-0 border-t border-white/10 p-3">
                <button type="button" data-contraer-menu aria-controls="menu-lateral" aria-expanded="true"
                        class="menu-enlace w-full" title="Contraer menú">
                    <x-icono nombre="contraer" class="transition-transform duration-200 compacto:rotate-180" />
                    <span class="compacto:sr-only" data-contraer-texto>Contraer menú</span>
                </button>
            </div>
        </aside>

        {{-- Escritorio: barra superior con la ruta de navegación y el perfil. --}}
        <header class="sticky top-0 z-10 hidden h-(--spacing-barra) items-center justify-between gap-4 border-b border-linea bg-superficie/95 px-8 backdrop-blur lg:ml-(--spacing-menu) lg:flex compacto:lg:ml-(--spacing-menu-compacto)">
            @include('layouts._migas')
            @include('layouts._perfil', ['oscuro' => false])
        </header>
    @endauth

    <main id="contenido" class="px-4 py-5 sm:px-6 lg:py-6 @auth lg:ml-(--spacing-menu) lg:px-8 compacto:lg:ml-(--spacing-menu-compacto) @endauth">
        <div class="mx-auto max-w-7xl">
            @auth
                <div class="mb-4 lg:hidden">@include('layouts._migas')</div>
            @endauth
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
