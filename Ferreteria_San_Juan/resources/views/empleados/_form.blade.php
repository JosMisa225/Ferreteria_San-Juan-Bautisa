{{-- Formulario compartido de crear/editar: persona, empleo y cuenta de acceso. --}}
@php
    $campo = 'w-full rounded border px-3 py-2 focus:border-blue-500 focus:outline-none';
    $borde = fn ($nombre) => $errors->has($nombre) ? 'border-red-500' : 'border-gray-300';
    $persona = $empleado->persona;
    $usuario = $empleado->usuario;
    $conCuenta = $usuario !== null || (bool) old('crear_cuenta');
@endphp

<fieldset class="grid gap-4 sm:grid-cols-3">
    <legend class="mb-2 text-lg font-medium">Datos personales</legend>
    @foreach ([
        ['dni', 'DNI (13 dígitos, sin guiones)', 'text', 13, true],
        ['nombre', 'Nombre', 'text', 100, true],
        ['apellido', 'Apellido', 'text', 100, true],
        ['correo', 'Correo personal', 'email', 150, false],
    ] as [$nombre, $etiqueta, $tipo, $max, $requerido])
        <div>
            <label for="{{ $nombre }}" class="mb-1 block text-sm font-medium">{{ $etiqueta }} @if ($requerido)<span class="text-red-600" aria-hidden="true">*</span>@endif</label>
            <input id="{{ $nombre }}" name="{{ $nombre }}" type="{{ $tipo }}" maxlength="{{ $max }}" @required($requerido)
                   @if ($nombre === 'dni') inputmode="numeric" @endif
                   value="{{ old($nombre, $persona?->$nombre) }}" class="{{ $campo }} {{ $borde($nombre) }}"
                   @error($nombre) aria-invalid="true" aria-describedby="{{ $nombre }}-error" @enderror>
            @error($nombre)<p id="{{ $nombre }}-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    @endforeach
    <div>
        <label for="sexo" class="mb-1 block text-sm font-medium">Sexo</label>
        <select id="sexo" name="sexo" class="{{ $campo }} {{ $borde('sexo') }}">
            <option value="">Sin especificar</option>
            <option value="M" @selected(old('sexo', $persona?->sexo) === 'M')>Masculino</option>
            <option value="F" @selected(old('sexo', $persona?->sexo) === 'F')>Femenino</option>
        </select>
        @error('sexo')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    @unless ($empleado->exists)
        <p class="text-sm text-gray-500 sm:col-span-3">Si el DNI ya es de una persona registrada (por ejemplo, un cliente), se usa esa persona y se actualizan sus datos.</p>
    @endunless
</fieldset>

<fieldset class="grid gap-4 sm:grid-cols-3">
    <legend class="mb-2 text-lg font-medium">Empleo</legend>
    <div>
        <label for="cargo_id" class="mb-1 block text-sm font-medium">Cargo <span class="text-red-600" aria-hidden="true">*</span></label>
        <select id="cargo_id" name="cargo_id" required class="{{ $campo }} {{ $borde('cargo_id') }}"
                @error('cargo_id') aria-invalid="true" aria-describedby="cargo_id-error" @enderror>
            <option value="">— Seleccione —</option>
            @foreach ($cargos as $cargo)
                <option value="{{ $cargo->id }}" @selected(old('cargo_id', $empleado->cargo_id) == $cargo->id)>{{ $cargo->nombre }}</option>
            @endforeach
        </select>
        @error('cargo_id')<p id="cargo_id-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="fecha_contratacion" class="mb-1 block text-sm font-medium">Fecha de contratación <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="fecha_contratacion" name="fecha_contratacion" type="date" required max="{{ now()->toDateString() }}"
               value="{{ old('fecha_contratacion', $empleado->fecha_contratacion?->toDateString() ?? now()->toDateString()) }}"
               class="{{ $campo }} {{ $borde('fecha_contratacion') }}"
               @error('fecha_contratacion') aria-invalid="true" aria-describedby="fecha_contratacion-error" @enderror>
        @error('fecha_contratacion')<p id="fecha_contratacion-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
</fieldset>

<fieldset class="space-y-4 rounded border border-gray-200 p-4">
    <legend class="px-1 text-lg font-medium">Cuenta de acceso</legend>

    @if ($usuario)
        <p class="text-sm text-gray-600">Deje la contraseña vacía para conservar la actual. Si la cambia, sus sesiones abiertas se cierran.</p>
    @else
        <label class="flex items-center gap-2">
            <input type="hidden" name="crear_cuenta" value="0">
            <input type="checkbox" name="crear_cuenta" value="1" @checked($conCuenta)>
            Crear una cuenta para que este empleado inicie sesión
        </label>
        <p class="text-xs text-gray-500">Sin marcar, los campos de abajo se ignoran.</p>
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="usuario" class="mb-1 block text-sm font-medium">Nombre de usuario</label>
            <input id="usuario" name="usuario" type="text" maxlength="50" autocomplete="off"
                   value="{{ old('usuario', $usuario?->name) }}" class="{{ $campo }} {{ $borde('usuario') }} font-mono"
                   @error('usuario') aria-invalid="true" aria-describedby="usuario-error" @enderror>
            @error('usuario')<p id="usuario-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="email" class="mb-1 block text-sm font-medium">Correo de acceso (para iniciar sesión)</label>
            <input id="email" name="email" type="email" maxlength="255" autocomplete="off"
                   value="{{ old('email', $usuario?->email) }}" class="{{ $campo }} {{ $borde('email') }}"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')<p id="email-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="rol_id" class="mb-1 block text-sm font-medium">Rol</label>
            <select id="rol_id" name="rol_id" class="{{ $campo }} {{ $borde('rol_id') }}"
                    @error('rol_id') aria-invalid="true" aria-describedby="rol_id-error" @enderror>
                <option value="">— Seleccione —</option>
                @foreach ($roles as $rol)
                    <option value="{{ $rol->id }}" @selected(old('rol_id', $usuario?->rol_id) == $rol->id)>{{ $rol->nombre }}</option>
                @endforeach
            </select>
            @error('rol_id')<p id="rol_id-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div></div>
        <div>
            <label for="password" class="mb-1 block text-sm font-medium">{{ $usuario ? 'Nueva contraseña' : 'Contraseña' }}</label>
            <input id="password" name="password" type="password" autocomplete="new-password"
                   class="{{ $campo }} {{ $borde('password') }}"
                   @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            <p class="mt-1 text-xs text-gray-500">Mínimo 8 caracteres, con letras y números.</p>
            @error('password')<p id="password-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="mb-1 block text-sm font-medium">Confirmar contraseña</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                   class="{{ $campo }} border-gray-300">
        </div>
    </div>
</fieldset>
