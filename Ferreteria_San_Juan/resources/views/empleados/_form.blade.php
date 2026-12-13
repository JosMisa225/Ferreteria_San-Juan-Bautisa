{{-- Formulario compartido de crear/editar: persona, empleo y cuenta de acceso. --}}
@php
    $persona = $empleado->persona;
    $usuario = $empleado->usuario;
    $conCuenta = $usuario !== null || (bool) old('crear_cuenta');
    // Rol que da cada cargo; vacío = ese cargo no tiene cuenta (Vendedor, Ayudante).
    $rolDe = fn ($cargo) => \App\Models\Rol::nombreParaCargo($cargo->nombre) ?? '';
    $cargoActual = $cargos->firstWhere('id', (int) old('cargo_id', $empleado->cargo_id));
@endphp

<fieldset class="grid gap-4 sm:grid-cols-3">
    <legend class="mb-2 text-lg font-medium">Datos personales</legend>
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
        <x-confirmar-registrado campo="dni" class="sm:col-span-3" />
    @endunless
</fieldset>

<fieldset class="grid gap-4 sm:grid-cols-3">
    <legend class="mb-2 text-lg font-medium">Empleo</legend>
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
</fieldset>

<p data-sin-cuenta @if (! $cargoActual || $rolDe($cargoActual) !== '') hidden @endif
   class="rounded-lg border border-dashed border-linea p-4 text-tinta-suave">
    Este cargo no tiene acceso al sistema, así que no se le crea cuenta. Puede ir como personal en una ruta de reparto.
</p>

<fieldset data-cuenta class="space-y-4 rounded-lg border border-linea p-4" @if ($cargoActual && $rolDe($cargoActual) === '' && ! $usuario) hidden @endif>
    <legend class="px-1 text-lg font-medium">Cuenta de acceso <span class="text-sm font-normal text-tinta-suave">(opcional)</span></legend>

    @if ($usuario)
        <p class="text-sm text-tinta-suave">Deje la contraseña vacía para conservar la actual. Si la cambia, sus sesiones abiertas se cierran.</p>
    @else
        <label class="flex items-center gap-2">
            <input type="hidden" name="crear_cuenta" value="0">
            <input type="checkbox" name="crear_cuenta" value="1" @checked($conCuenta)>
            Crear una cuenta para que este empleado inicie sesión
        </label>
        <p class="text-sm text-tinta-suave">Sin marcar, los campos de abajo se ignoran.</p>
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="usuario" class="etiqueta">Nombre de usuario</label>
            <input id="usuario" name="usuario" type="text" maxlength="50" autocomplete="off"
                   value="{{ old('usuario', $usuario?->name) }}" class="campo font-mono"
                   @error('usuario') aria-invalid="true" aria-describedby="usuario-error" @enderror>
            @error('usuario')<p id="usuario-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="email" class="etiqueta">Correo de acceso (para iniciar sesión)</label>
            <input id="email" name="email" type="email" maxlength="255" autocomplete="off"
                   value="{{ old('email', $usuario?->email) }}" class="campo"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')<p id="email-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <p class="etiqueta">Rol</p>
            <p class="flex min-h-11 items-center font-medium" data-rol-texto aria-live="polite">
                {{ $cargoActual ? ($rolDe($cargoActual) ?: '—') : 'Según el cargo' }}
            </p>
            <p class="text-sm text-tinta-suave">Se asigna solo, según el cargo.</p>
        </div>
        <div></div>
        <div>
            <label for="password" class="etiqueta">{{ $usuario ? 'Nueva contraseña' : 'Contraseña' }}</label>
            <input id="password" name="password" type="password" autocomplete="new-password"
                   class="campo"
                   @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            <p class="mt-1 text-sm text-tinta-suave">Mínimo 8 caracteres, con letras y números.</p>
            @error('password')<p id="password-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="etiqueta">Confirmar contraseña</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                   class="campo">
        </div>
    </div>
</fieldset>
