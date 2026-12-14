{{--
    Inicio de sesión. Página propia (no usa layouts.app): tarjeta centrada de dos paneles (máx. 960 px).
    Izquierda: logo y una línea de descripción (azul marino). Derecha: formulario (blanco).
    El aviso de «sesión cerrada» sale como notificación temporal (toast); los errores de acceso
    se quedan dentro del formulario.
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
    <link rel="icon" type="image/webp" href="{{ asset('img/logo-azul.webp') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-slate-100 font-login text-tinta antialiased [background-image:none]">
    @if (session('status'))
        {{-- Toast: se cierra solo a los 5 s (resources/js/login.js) o con la X. Sin JS se queda visible. --}}
        <div data-toast role="status" aria-live="polite"
             class="fixed inset-x-4 top-4 z-50 mx-auto flex max-w-sm items-center gap-3 rounded-lg border border-green-200 bg-white py-2.5 pr-2 pl-3 text-sm text-tinta shadow-lg transition-opacity duration-200 motion-reduce:transition-none sm:inset-x-auto sm:right-4">
            <x-icono nombre="listo" class="size-5 shrink-0 text-green-700" />
            <p class="flex-1">{{ session('status') }}</p>
            <button type="button" data-cerrar-toast aria-label="Cerrar aviso"
                    class="grid size-8 shrink-0 place-items-center rounded-md text-slate-500 hover:bg-slate-100 hover:text-tinta">
                <x-icono nombre="cerrar" class="size-4" />
            </button>
        </div>
    @endif

    <div class="flex min-h-dvh flex-col items-center justify-center gap-4 px-4 py-6 sm:px-6">
    <div class="grid w-full max-w-[960px] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm md:min-h-[500px] md:grid-cols-[5fr_6fr]">

        {{-- Identidad: logo y una línea. En celular solo el logo, arriba. --}}
        <aside class="flex flex-col items-center justify-center gap-5 bg-logo px-6 py-6 text-center md:px-10 md:py-10">
            <img src="{{ asset('img/logo-azul.webp') }}" alt="{{ config('ferreteria.nombre') }}" width="1254" height="1254"
                 class="h-auto w-32 sm:w-36 md:w-56">
            <p class="hidden max-w-60 text-sm leading-relaxed text-slate-300 md:block">Ventas, inventario, pedidos y reparto en un solo lugar.</p>
        </aside>

        {{-- Formulario. --}}
        <main id="contenido" class="flex items-center justify-center bg-white px-6 py-8 sm:px-10 md:py-10">
                <div class="w-full max-w-sm">
                    <h1 class="text-2xl font-semibold tracking-tight">Iniciar sesión</h1>
                    <p class="mt-1 text-sm text-tinta-suave">Use su correo y contraseña de empleado.</p>

                    @if ($errorCredenciales)
                        <div class="mt-5 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-sm text-red-800" role="alert" id="credenciales-error">
                            <x-icono nombre="alerta" class="mt-px size-5 shrink-0" />
                            <p>El correo o la contraseña no son correctos.</p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-4" novalidate data-form-login>
                        @csrf

                        <div data-campo-login>
                            <label for="email" class="mb-1.5 block text-sm font-medium text-tinta">Correo electrónico</label>
                            <div class="relative">
                                <x-icono nombre="correo" class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-slate-400" />
                                <input id="email" name="email" type="email" inputmode="email" value="{{ old('email') }}"
                                       required maxlength="255" autocomplete="username" autocapitalize="none" spellcheck="false"
                                       @if (! $errorClave) autofocus @endif placeholder="nombre@ferreteria.hn"
                                       class="peer h-11 w-full rounded-lg border border-linea-fuerte bg-white pr-3 pl-11 text-base text-tinta transition-colors duration-150 placeholder:text-slate-400 hover:border-slate-400 focus:border-marca-viva focus:ring-3 focus:ring-marca-viva/25 focus:outline-none aria-invalid:border-red-600 aria-invalid:ring-2 aria-invalid:ring-red-600/20 aria-invalid:focus:ring-red-600/25 motion-reduce:transition-none"
                                       aria-describedby="email-error"
                                       @if ($errorCorreo || $errorCredenciales) aria-invalid="true" @endif>
                            </div>
                            <p id="email-error" data-error class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700" @if (! $errorCorreo) hidden @endif>
                                <x-icono nombre="alerta" class="mt-px size-4" /><span data-texto>{{ $errorCorreo }}</span>
                            </p>
                        </div>

                        <div data-campo-login>
                            <label for="password" class="mb-1.5 block text-sm font-medium text-tinta">Contraseña</label>
                            <div class="relative">
                                <x-icono nombre="candado" class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-slate-400" />
                                <input id="password" name="password" type="password" required maxlength="255" autocomplete="current-password"
                                       @if ($errorClave) autofocus @endif
                                       class="h-11 w-full rounded-lg border border-linea-fuerte bg-white pr-12 pl-11 text-base text-tinta transition-colors duration-150 hover:border-slate-400 focus:border-marca-viva focus:ring-3 focus:ring-marca-viva/25 focus:outline-none aria-invalid:border-red-600 aria-invalid:ring-2 aria-invalid:ring-red-600/20 aria-invalid:focus:ring-red-600/25 motion-reduce:transition-none"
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
                                class="flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-marca px-4 text-base font-semibold text-white transition-colors duration-150 hover:bg-marca-oscura disabled:cursor-wait disabled:opacity-80 motion-reduce:transition-none">
                            <svg data-cargando class="hidden size-5 animate-spin motion-reduce:animate-none" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.3" stroke-width="3" />
                                <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                            </svg>
                            <span data-texto-boton>Entrar</span>
                        </button>
                        <p data-estado-envio class="sr-only" aria-live="polite"></p>
                    </form>

                    <p class="mt-5 text-center text-sm text-tinta-suave">¿Olvidó su contraseña? Consulte al administrador.</p>
                </div>
        </main>
    </div>
        <footer class="text-center text-xs text-slate-500">© {{ now()->year }} {{ config('ferreteria.nombre') }}</footer>
    </div>
</body>
</html>
