@extends('layouts.app')

@section('title', $proveedor->empresa->razon_social)

@section('content')
    @php
        $empresa = $proveedor->empresa;
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">{{ $empresa->razon_social }}</h1>
            <p class="mt-1 text-sm text-gray-600">
                Proveedor · RTN <span class="font-mono">{{ $empresa->rtn }}</span>
                @if ($empresa->cliente)
                    · <a href="{{ route('clientes.show', $empresa->cliente->id) }}" class="text-blue-700 hover:underline">también es cliente</a>
                @endif
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('proveedores.edit', $proveedor->id) }}" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Editar</a>
            <form method="POST" action="{{ route('proveedores.destroy', $proveedor->id) }}"
                  onsubmit="return confirm('¿Enviar este proveedor a la papelera? La empresa y sus contactos se conservan.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded border border-red-300 px-4 py-2 text-red-700 hover:bg-red-50">Eliminar</button>
            </form>
        </div>
    </div>

    <dl class="grid gap-x-6 gap-y-3 rounded bg-white p-6 shadow sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            'Correo' => $empresa->correo ?? '—',
            'Dirección' => $empresa->direccion ?? '—',
            'Teléfonos' => $empresa->telefonos->pluck('numero')->join(', ') ?: '—',
            'Registrado' => $proveedor->created_at?->format('d/m/Y H:i').' por usuario #'.$proveedor->created_by,
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-gray-500">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="mt-6 rounded bg-white p-6 shadow">
        <h2 class="mb-3 text-lg font-medium">Contactos</h2>

        @if ($proveedor->contactos->isEmpty())
            <p class="mb-4 text-sm text-gray-500">Este proveedor todavía no tiene contactos.</p>
        @else
            <div class="mb-6 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <caption class="sr-only">Contactos del proveedor</caption>
                    <thead class="bg-gray-50 text-left">
                        <tr>
                            <th scope="col" class="px-3 py-2">Nombre</th>
                            <th scope="col" class="px-3 py-2">Cargo</th>
                            <th scope="col" class="px-3 py-2">Teléfonos</th>
                            <th scope="col" class="px-3 py-2">Correo</th>
                            <th scope="col" class="px-3 py-2"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($proveedor->contactos as $contacto)
                            <tr>
                                <td class="px-3 py-2">{{ $contacto->persona->nombreCompleto() }}</td>
                                <td class="px-3 py-2">{{ $contacto->cargo?->nombre }}</td>
                                <td class="px-3 py-2">{{ $contacto->persona->telefonos->pluck('numero')->join(', ') ?: '—' }}</td>
                                <td class="px-3 py-2">{{ $contacto->persona->correo ?? '—' }}</td>
                                <td class="px-3 py-2 text-right">
                                    <form method="POST" action="{{ route('proveedores.contactos.destroy', [$proveedor->id, $contacto->id]) }}"
                                          onsubmit="return confirm('¿Quitar a {{ $contacto->persona->nombreCompleto() }} como contacto?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-700 hover:underline">Quitar</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @php
            $campo = 'w-full rounded border px-3 py-2 focus:border-blue-500 focus:outline-none';
            $borde = fn ($nombre) => $errors->has($nombre) ? 'border-red-500' : 'border-gray-300';
        @endphp
        <form method="POST" action="{{ route('proveedores.contactos.store', $proveedor->id) }}" class="space-y-3 border-t border-gray-200 pt-4" novalidate>
            @csrf
            <h3 class="font-medium">Agregar contacto</h3>
            <p class="text-xs text-gray-500">El DNI es opcional. Si ya existe una persona con ese DNI, se usa la registrada y no hace falta escribir su nombre.</p>
            <div class="grid gap-3 sm:grid-cols-3">
                @foreach ([
                    'nombre' => ['Nombre', 'text', 100],
                    'apellido' => ['Apellido', 'text', 100],
                    'dni' => ['DNI (13 dígitos)', 'text', 13],
                    'correo' => ['Correo', 'email', 150],
                    'telefono' => ['Teléfono', 'tel', 20],
                ] as $nombre => [$etiqueta, $tipo, $max])
                    <div>
                        <label for="contacto-{{ $nombre }}" class="mb-1 block text-sm">{{ $etiqueta }}</label>
                        <input id="contacto-{{ $nombre }}" name="{{ $nombre }}" type="{{ $tipo }}" maxlength="{{ $max }}" value="{{ old($nombre) }}"
                               class="{{ $campo }} {{ $borde($nombre) }}"
                               @error($nombre) aria-invalid="true" aria-describedby="contacto-{{ $nombre }}-error" @enderror>
                        @error($nombre)<p id="contacto-{{ $nombre }}-error" class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                @endforeach
                <div>
                    <label for="cargo_contacto_id" class="mb-1 block text-sm">Cargo <span class="text-red-600" aria-hidden="true">*</span></label>
                    <select id="cargo_contacto_id" name="cargo_contacto_id" required class="{{ $campo }} {{ $borde('cargo_contacto_id') }}">
                        @foreach ($cargos as $cargo)
                            <option value="{{ $cargo->id }}" @selected(old('cargo_contacto_id') == $cargo->id)>{{ $cargo->nombre }}</option>
                        @endforeach
                    </select>
                    @error('cargo_contacto_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <button type="submit" class="rounded bg-gray-800 px-4 py-2 text-white hover:bg-gray-700">Agregar contacto</button>
        </form>
    </section>

    <a href="{{ route('proveedores.index') }}" class="mt-6 inline-block text-blue-700 hover:underline">← Volver al listado</a>
@endsection
