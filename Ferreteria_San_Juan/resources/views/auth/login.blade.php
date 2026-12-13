{{--
    Inicio de sesión. Página propia (no usa layouts.app): tarjeta flotante centrada de dos columnas.
    Izquierda: identidad (azul marino, logo). Derecha: formulario (blanco).
    La autenticación sigue igual: POST login.attempt con CSRF, LoginRequest y AuthController.
    resources/js/login.js agrega: ver contraseña, validación al salir del campo y estado de carga.
    Sin JavaScript el formulario funciona igual y el servidor valida.
--}}
@php
    // «Credenciales inválidas» no es de un campo: se muestra arriba del formulario.
    $errorCredenciales = $errors->first('email') === 'Credenciales inválidas.';
    $errorCorreo = $errorCredenciales ? null : $errors->first('email');
    $errorClave = $errors->first('password');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Iniciar sesión · {{ config('ferreteria.nombre') }}</title>
    <link rel="icon" type="image/webp" href="{{ asset('img/logo.webp') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-slate-100 font-login text-tinta antialiased [background-image:none]">
    <div class="flex min-h-dvh flex-col items-center justify-center gap-6 px-4 py-6 sm:px-6 sm:py-10">
    <div class="grid w-full max-w-5xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm md:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">

        {{-- Identidad: en celular es una franja compacta arriba. --}}
        <aside class="flex flex-col gap-10 bg-acero px-6 py-6 text-white sm:px-8 md:justify-between md:px-10 md:py-10 lg:px-12">
            <p class="hidden text-sm font-medium tracking-wide text-slate-300 md:block">{{ config('ferreteria.nombre') }}</p>

            <div class="flex items-center gap-4 md:flex-col md:items-start md:gap-7">
                <div class="shrink-0 rounded-xl bg-white p-2 md:p-3">
                    <img src="{{ asset('img/logo.webp') }}" alt="{{ config('ferreteria.nombre') }}" width="1254" height="1254"
                         class="h-auto w-16 sm:w-20 md:w-44 lg:w-52">
                </div>
                <div>
                    <p class="text-lg font-semibold leading-snug md:hidden">{{ config('ferreteria.nombre') }}</p>
                    <h2 class="hidden text-2xl font-semibold leading-tight tracking-tight md:block lg:text-3xl">Sistema de gestión</h2>
                    <span class="mt-4 hidden h-1 w-10 rounded-full bg-marca-viva md:block" aria-hidden="true"></span>
                    <p class="text-sm text-slate-300 md:mt-4 md:max-w-xs md:text-base md:leading-relaxed">
                        Ventas, inventario, pedidos y reparto<span class="hidden md:inline"> en un solo lugar</span>.
                    </p>
                </div>
            </div>

            <p class="hidden text-sm text-slate-400 md:block">Choluteca, Honduras</p>
        </aside>

        {{-- Formulario. --}}
        <main id="contenido" class="flex flex-col px-6 py-8 sm:px-10 md:py-12 lg:px-14">
            <div class="flex flex-1 items-center justify-center">
                <div class="w-full max-w-sm">
                    <p class="inline-flex items-center gap-1.5 rounded-full border border-marca/25 bg-marca/5 px-3 py-1 text-xs font-medium text-marca">
                        <x-icono nombre="escudo" class="size-4" /> Acceso exclusivo para empleados
                    </p>
                    <h1 class="mt-5 text-2xl font-semibold tracking-tight sm:text-3xl">Iniciar sesión</h1>
                    <p class="mt-2 text-slate-600">Ingrese con el correo y la contraseña de su cuenta de empleado.</p>

                    @if (session('status'))
                        <p class="mt-6 flex items-start gap-2 rounded-lg border border-green-200 bg-green-50 px-3 py-2.5 text-sm text-green-800" role="status">
                            <x-icono nombre="listo" class="mt-px size-5" /> {{ session('status') }}
                        </p>
                    @endif

                    @if ($errorCredenciales)
                        <div class="mt-6 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-sm text-red-800" role="alert" id="credenciales-error">
                            <x-icono nombre="alerta" class="mt-px size-5" />
                            <p><span class="font-semibold">El correo o la contraseña no son correctos.</span> Revíselos e intente de nuevo. Si su cuenta fue desactivada, consulte al administrador.</p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.attempt') }}" class="mt-8 space-y-5" novalidate data-form-login>
                        @csrf

                        <div data-campo-login>
                            <label for="email" class="mb-1.5 block text-sm font-medium">Correo electrónico</label>
                            <div class="relative">
                                <x-icono nombre="correo" class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-slate-400" />
                                <input id="email" name="email" type="email" inputmode="email" value="{{ old('email') }}"
                                       required maxlength="255" autocomplete="username" autocapitalize="none" spellcheck="false"
                                       @if (! $errorClave) autofocus @endif placeholder="usuario@ferreteria.hn"
                                       class="peer h-12 w-full rounded-lg border border-slate-300 bg-white pr-3 pl-11 text-base text-tinta transition-colors duration-150 placeholder:text-slate-400 hover:border-slate-400 focus:border-marca focus:ring-3 focus:ring-marca/15 focus:outline-none aria-invalid:border-red-600 aria-invalid:focus:ring-red-600/15 motion-reduce:transition-none"
                                       aria-describedby="email-error"
                                       @if ($errorCorreo || $errorCredenciales) aria-invalid="true" @endif>
                            </div>
                            <p id="email-error" data-error class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700" @if (! $errorCorreo) hidden @endif>
                                <x-icono nombre="alerta" class="mt-px size-4" /><span data-texto>{{ $errorCorreo }}</span>
                            </p>
                        </div>

                        <div data-campo-login>
                            <label for="password" class="mb-1.5 block text-sm font-medium">Contraseña</label>
                            <div class="relative">
                                <x-icono nombre="candado" class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-slate-400" />
                                <input id="password" name="password" type="password" required maxlength="255" autocomplete="current-password"
                                       @if ($errorClave) autofocus @endif
                                       class="h-12 w-full rounded-lg border border-slate-300 bg-white pr-12 pl-11 text-base text-tinta transition-colors duration-150 hover:border-slate-400 focus:border-marca focus:ring-3 focus:ring-marca/15 focus:outline-none aria-invalid:border-red-600 aria-invalid:focus:ring-red-600/15 motion-reduce:transition-none"
                                       aria-describedby="password-error password-mayus"
                                       @if ($errorClave) aria-invalid="true" @endif>
                                {{-- Solo se muestra con JavaScript (sin él no serviría). --}}
                                <button type="button" data-ver-clave hidden aria-controls="password" aria-pressed="false" aria-label="Mostrar contraseña"
                                        class="absolute top-1/2 right-1 grid size-10 -translate-y-1/2 place-items-center rounded-md text-slate-500 transition-colors hover:bg-slate-100 hover:text-tinta motion-reduce:transition-none">
                                    <x-icono nombre="ojo" class="size-5" data-icono-ver />
                                    <x-icono nombre="ojo-tachado" class="hidden size-5" data-icono-ocultar />
                                </button>
                            </div>
                            <p id="password-mayus" class="mt-1.5 text-sm text-amber-700" hidden>Bloq Mayús está activado.</p>
                            <p id="password-error" data-error class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700" @if (! $errorClave) hidden @endif>
                                <x-icono nombre="alerta" class="mt-px size-4" /><span data-texto>{{ $errorClave }}</span>
                            </p>
                        </div>

                        <button type="submit" data-entrar
                                class="flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-marca px-4 text-base font-semibold text-white transition-colors duration-150 hover:bg-marca-oscura disabled:cursor-wait disabled:opacity-80 motion-reduce:transition-none">
                            <svg data-cargando class="hidden size-5 animate-spin motion-reduce:animate-none" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.3" stroke-width="3" />
                                <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                            </svg>
                            <span data-texto-boton>Entrar</span>
                        </button>
                        <p data-estado-envio class="sr-only" aria-live="polite"></p>
                    </form>

                    <p class="mt-8 border-t border-slate-200 pt-6 text-sm text-slate-600">
                        ¿Olvidó su contraseña o no puede entrar? Pídale al administrador del sistema que la restablezca.
                    </p>
                </div>
            </div>

        </main>
    </div>
        <footer class="flex w-full max-w-5xl flex-wrap justify-center gap-x-4 gap-y-1 px-2 text-xs text-slate-600 sm:justify-between">
            <span>© {{ now()->year }} {{ config('ferreteria.nombre') }}</span>
            <span>Uso interno · La sesión se cierra al cerrar el navegador</span>
        </footer>
    </div>
</body>
</html>
