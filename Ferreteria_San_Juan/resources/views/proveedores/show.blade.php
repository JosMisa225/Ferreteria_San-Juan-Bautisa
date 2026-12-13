@extends('layouts.app')

@section('title', $proveedor->empresa->razon_social)

@section('content')
    @php
        $empresa = $proveedor->empresa;
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="titulo">{{ $empresa->razon_social }}</h1>
            <p class="mt-1 text-sm text-tinta-suave">
                Proveedor · RTN <span class="font-mono">{{ $empresa->rtn }}</span>
                @if ($empresa->cliente)
                    · <a href="{{ route('clientes.show', $empresa->cliente->id) }}" class="enlace">también es cliente</a>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('proveedores.edit', $proveedor->id) }}" class="btn btn-primario">Editar</a>
            <form method="POST" action="{{ route('proveedores.destroy', $proveedor->id) }}"
                  onsubmit="return confirm('¿Enviar este proveedor a la papelera? La empresa y sus contactos se conservan.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-peligro">Eliminar</button>
            </form>
        </div>
    </div>

    <dl class="grid gap-x-6 gap-y-3 tarjeta sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            'Correo' => $empresa->correo ?? '—',
            'Dirección' => $empresa->direccion ?? '—',
            'Teléfonos' => $empresa->telefonos->pluck('numero')->join(', ') ?: '—',
            'Registrado' => $proveedor->created_at?->format('d/m/Y H:i').' por usuario #'.$proveedor->created_by,
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-tinta-suave">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="mt-6 tarjeta">
        <h2 class="mb-3 text-lg font-medium">Contactos</h2>

        @if ($proveedor->contactos->isEmpty())
            <p class="mb-4 text-sm text-tinta-suave">Este proveedor todavía no tiene contactos.</p>
        @else
            <div class="mb-6 overflow-x-auto">
                <table class="tabla">
                    <caption class="sr-only">Contactos del proveedor</caption>
                    <thead>
                        <tr>
                            <th scope="col">Nombre</th>
                            <th scope="col">Cargo</th>
                            <th scope="col">Teléfonos</th>
                            <th scope="col">Correo</th>
                            <th scope="col"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($proveedor->contactos as $contacto)
                            <tr>
                                <td>{{ $contacto->persona->nombreCompleto() }}</td>
                                <td>{{ $contacto->cargo?->nombre }}</td>
                                <td>{{ $contacto->persona->telefonos->pluck('numero')->join(', ') ?: '—' }}</td>
                                <td>{{ $contacto->persona->correo ?? '—' }}</td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('proveedores.contactos.destroy', [$proveedor->id, $contacto->id]) }}"
                                          onsubmit="return confirm('¿Quitar a {{ $contacto->persona->nombreCompleto() }} como contacto?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tabla-accion text-red-700">Quitar</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

                <form method="POST" action="{{ route('proveedores.contactos.store', $proveedor->id) }}" class="space-y-3 border-t border-slate-200 pt-4" novalidate>
            @csrf
            <h3 class="font-medium">Agregar contacto</h3>
            <p class="text-sm text-tinta-suave">Escriba un teléfono o un correo, al menos uno. El DNI es opcional. Si ya existe una persona con ese DNI, se usa la registrada y no hace falta escribir su nombre.</p>
            <div class="grid gap-3 sm:grid-cols-3">
                @foreach ([
                    'nombre' => ['Nombre', 'text', 100],
                    'apellido' => ['Apellido', 'text', 100],
                    'dni' => ['DNI (13 dígitos)', 'text', 13],
                    'correo' => ['Correo', 'email', 150],
                    'telefono' => ['Teléfono', 'tel', 20],
                ] as $nombre => [$etiqueta, $tipo, $max])
                    <div>
                        <label for="contacto-{{ $nombre }}" class="etiqueta">{{ $etiqueta }}</label>
                        <input id="contacto-{{ $nombre }}" name="{{ $nombre }}" type="{{ $tipo }}" maxlength="{{ $max }}" value="{{ old($nombre) }}"
                               class="campo"
                               @error($nombre) aria-invalid="true" aria-describedby="contacto-{{ $nombre }}-error" @enderror>
                        @error($nombre)<p id="contacto-{{ $nombre }}-error" class="campo-error">{{ $message }}</p>@enderror
                    </div>
                @endforeach
                <div>
                    <label for="cargo_contacto_id" class="etiqueta">Cargo <span class="text-red-600" aria-hidden="true">*</span></label>
                    <select id="cargo_contacto_id" name="cargo_contacto_id" required class="campo" @error('cargo_contacto_id') aria-invalid="true" @enderror>
                        @foreach ($cargos as $cargo)
                            <option value="{{ $cargo->id }}" @selected(old('cargo_contacto_id') == $cargo->id)>{{ $cargo->nombre }}</option>
                        @endforeach
                    </select>
                    @error('cargo_contacto_id')<p class="campo-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <button type="submit" class="btn btn-secundario">Agregar contacto</button>
        </form>
    </section>

    <a href="{{ route('proveedores.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
