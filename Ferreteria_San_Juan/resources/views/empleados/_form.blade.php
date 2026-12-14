{{-- Formulario compartido de crear/editar en tres secciones: persona y contacto, empleo y cuenta de usuario. Nunca muestra contraseñas guardadas. --}}
@php
    $persona = $empleado->persona;
    $usuario = $empleado->usuario?->rolVigente() ? $empleado->usuario : null; // una cuenta antigua de repartidor no cuenta
    // Rol que da cada cargo; vacío = ese cargo no tiene cuenta (Vendedor, Ayudante).
    $rolDe = fn ($cargo) => \App\Models\Rol::nombreParaCargo($cargo->nombre) ?? '';
    $cargoActual = $cargos->firstWhere('id', (int) old('cargo_id', $empleado->cargo_id));
    // La cuenta es obligatoria para los cargos con rol y no existe para los demás.
    // Sin cargo elegido se muestra (sin JavaScript no podría aparecer después); con JavaScript se oculta hasta elegirlo.
    $sinAcceso = $cargoActual && $rolDe($cargoActual) === '';
    $obligatorio = '<span class="text-red-600" aria-hidden="true">*</span>';
@endphp

{{-- Una sección por fila, con los campos en la misma rejilla (2 y 4 columnas): sin huecos, haya o no cuenta. --}}
<div class="grid gap-5">
<x-seccion titulo="Información personal y contacto" icono="usuario">
<div class="grid gap-x-4 gap-y-3 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ([
        ['dni', 'DNI (13 dígitos, sin guiones)', 'text', 13, true],
        ['primer_nombre', 'Primer nombre', 'text', 50, true],
        ['segundo_nombre', 'Segundo nombre', 'text', 50, false],
        ['primer_apellido', 'Primer apellido', 'text', 50, true],
        ['segundo_apellido', 'Segundo apellido', 'text', 50, false],
        ['fecha_nacimiento', 'Fecha de nacimiento', 'date', 10, true],
        ['correo', 'Correo personal', 'email', 150, false],
    ] as [$nombre, $etiqueta, $tipo, $max, $requerido])
        <div>
            <label for="{{ $nombre }}" class="etiqueta">{{ $etiqueta }} @if ($requerido)<span class="text-red-600" aria-hidden="true">*</span>@endif</label>
            <input id="{{ $nombre }}" name="{{ $nombre }}" type="{{ $tipo }}" maxlength="{{ $max }}" @required($requerido)
                   @if ($nombre === 'dni') inputmode="numeric" @endif
                   @if ($tipo === 'date') min="1900-01-01" max="{{ now()->subYears(\App\Models\Persona::EDAD_MINIMA)->toDateString() }}" @endif
                   value="{{ old($nombre, $persona?->$nombre instanceof \DateTimeInterface ? $persona->$nombre->format('Y-m-d') : $persona?->$nombre) }}" class="campo"
                   @error($nombre) aria-invalid="true" aria-describedby="{{ $nombre }}-error" @enderror>
            @error($nombre)<p id="{{ $nombre }}-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
    @endforeach
    <div>
        <label for="sexo" class="etiqueta">Sexo</label>
        <select id="sexo" name="sexo" class="campo" @error('sexo') aria-invalid="true" @enderror>
            <option value="">Sin especificar</option>
            <option value="M" @selected(old('sexo', $persona?->sexo) === 'M')>Masculino</option>
            <option value="F" @selected(old('sexo', $persona?->sexo) === 'F')>Femenino</option>
        </select>
        @error('sexo')<p class="campo-error">{{ $message }}</p>@enderror
    </div>
    @unless ($empleado->exists)
        @if (($desdeCliente ?? null) && ! old('dni'))
            {{-- Viene de la ficha de un cliente: se contrata a esa misma persona, con sus datos registrados. --}}
            <input type="hidden" name="confirmar_dni" value="{{ $desdeCliente->dni }}">
            <p class="flex items-start gap-2 rounded-lg border border-sky-200 bg-sky-50 p-3 text-sm text-sky-900 sm:col-span-full">
                <x-icono nombre="info" class="mt-0.5 size-4 shrink-0" />
                {{ $desdeCliente->nombreCompleto() }} ya es cliente: se usarán sus datos registrados, sin cambiarlos.
            </p>
        @endif
        <x-confirmar-registrado campo="dni" class="sm:col-span-full" />
    @endunless
</div>
</x-seccion>

<x-seccion titulo="Información laboral" icono="empresa" descripcion="El cargo define el rol en el sistema.">
<div class="grid gap-x-4 gap-y-3 sm:grid-cols-2 xl:grid-cols-4">
    <div>
        <label for="cargo_id" class="etiqueta">Cargo <span class="text-red-600" aria-hidden="true">*</span></label>
        <select id="cargo_id" name="cargo_id" required class="campo"
                @error('cargo_id') aria-invalid="true" aria-describedby="cargo_id-error" @enderror>
            <option value="">— Seleccione —</option>
            @foreach ($cargos as $cargo)
                <option value="{{ $cargo->id }}" data-rol="{{ $rolDe($cargo) }}" @selected(old('cargo_id', $empleado->cargo_id) == $cargo->id)>{{ $cargo->nombre }}</option>
            @endforeach
        </select>
        @error('cargo_id')<p id="cargo_id-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
    <div>
        @if ($empleado->exists)
            <p class="etiqueta">Fecha de contratación</p>
            <p class="flex min-h-11 items-center">{{ $empleado->fecha_contratacion?->format('d/m/Y') }}</p>
        @else
            <label for="fecha_contratacion" class="etiqueta">Fecha de contratación <span class="text-red-600" aria-hidden="true">*</span></label>
            <input id="fecha_contratacion" name="fecha_contratacion" type="date" required max="{{ now()->toDateString() }}"
                   value="{{ old('fecha_contratacion', $empleado->fecha_contratacion?->toDateString() ?? now()->toDateString()) }}"
                   class="campo"
                   @error('fecha_contratacion') aria-invalid="true" aria-describedby="fecha_contratacion-error" @enderror>
            @error('fecha_contratacion')<p id="fecha_contratacion-error" class="campo-error">{{ $message }}</p>@enderror
        @endif
    </div>
    {{-- Junto al cargo, lo que significa: el rol que da o que no tiene cuenta. --}}
    <div data-con-rol @if ($sinAcceso) hidden @endif
         class="flex flex-wrap items-center gap-2 self-end rounded-lg bg-superficie-2 px-3 py-2.5 sm:col-span-2">
        <span class="text-sm text-tinta-suave">Rol en el sistema:</span>
        <span class="insignia bg-acero text-white" data-rol-texto aria-live="polite">{{ $cargoActual ? ($rolDe($cargoActual) ?: '—') : 'Según el cargo' }}</span>
        <span class="text-xs text-tinta-suave">Se asigna solo, según el cargo.</span>
    </div>
    <p data-sin-cuenta @if (! $cargoActual || $rolDe($cargoActual) !== '') hidden @endif
       class="flex items-center gap-2 self-end rounded-lg border border-dashed border-linea-fuerte bg-superficie-2 px-3 py-2.5 text-sm text-tinta-suave sm:col-span-2">
        <x-icono nombre="info" class="size-5 shrink-0" />
        Este cargo no tiene cuenta en el sistema. Puede salir en las rutas de reparto.
    </p>
</div>
</x-seccion>

<x-seccion titulo="Cuenta de usuario" icono="candado" descripcion="Obligatoria: su cargo entra al sistema." data-cuenta class="space-y-4" :hidden="$sinAcceso && ! $usuario">

    @if ($usuario)
        <p class="text-sm text-tinta-suave">Deje la contraseña vacía para conservar la actual. Si la cambia, sus sesiones abiertas se cierran.</p>
    @elseif ($empleado->exists)
        <p class="aviso-atencion text-sm">Este empleado todavía no tiene cuenta y su cargo la necesita: créela para poder guardar.</p>
    @endif

    <div class="grid gap-x-4 gap-y-3 sm:grid-cols-2 xl:grid-cols-4">
        <div>
            <label for="usuario" class="etiqueta">Nombre de usuario {!! $obligatorio !!}</label>
            <input id="usuario" name="usuario" type="text" maxlength="50" autocomplete="off"
                   value="{{ old('usuario', $usuario?->name) }}" class="campo font-mono"
                   @error('usuario') aria-invalid="true" aria-describedby="usuario-error" @enderror>
            @error('usuario')<p id="usuario-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="email" class="etiqueta">Correo de acceso (para iniciar sesión) {!! $obligatorio !!}</label>
            <input id="email" name="email" type="email" maxlength="255" autocomplete="off"
                   value="{{ old('email', $usuario?->email) }}" class="campo"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')<p id="email-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="etiqueta">{!! $usuario ? 'Nueva contraseña' : 'Contraseña '.$obligatorio !!}</label>
            <input id="password" name="password" type="password" autocomplete="new-password"
                   class="campo"
                   @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            <p class="mt-1 text-sm text-tinta-suave">Mínimo 8 caracteres, con letras y números.</p>
            @error('password')<p id="password-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="etiqueta">{!! $usuario ? 'Confirmar contraseña' : 'Confirmar contraseña '.$obligatorio !!}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                   class="campo">
        </div>
    </div>
</x-seccion>
</div>
