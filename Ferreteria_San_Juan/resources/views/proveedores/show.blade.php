@extends('layouts.app')

@section('title', $proveedor->empresa->razon_social)

@section('content')
    @php
        $empresa = $proveedor->empresa;
    @endphp

    <x-ficha :titulo="$empresa->razon_social" icono="empresa" :volver="route('proveedores.index')">
        <x-slot:estado>
            <span class="insignia bg-violet-50 text-violet-800">Proveedor</span>
            @if ($empresa->cliente)<span class="insignia bg-slate-100 text-slate-700">También es cliente</span>@endif
        </x-slot:estado>
        <x-slot:meta>
            RTN <span class="font-mono">{{ $empresa->rtn }}</span>
            @if ($empresa->cliente)
                @can('usar', 'clientes.show') · <a href="{{ route('clientes.show', $empresa->cliente->id) }}" class="enlace">Ver como cliente</a>@endcan
            @endif
        </x-slot:meta>
        <x-slot:acciones>
            @unless ($empresa->cliente)
                <form method="POST" action="{{ route('proveedores.cliente', $proveedor->id) }}"
                      onsubmit="return confirm('¿Registrar a esta empresa también como cliente? Se usarán sus datos y teléfonos.')">
                    @csrf
                    <button type="submit" class="btn btn-secundario"><x-icono nombre="personas" class="size-4" /> Añadir como cliente</button>
                </form>
            @endunless
            <a href="{{ route('proveedores.edit', $proveedor->id) }}" class="btn btn-primario"><x-icono nombre="lapiz" class="size-4" /> Editar</a>
            <form method="POST" action="{{ route('proveedores.destroy', $proveedor->id) }}"
                  onsubmit="return confirm('¿Enviar este proveedor a la papelera? Su empresa se conserva.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-secundario text-red-700 hover:bg-red-50"><x-icono nombre="papelera" class="size-4" /> Eliminar</button>
            </form>
        </x-slot:acciones>
    </x-ficha>

    <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
        <x-ficha-seccion titulo="Contacto" icono="correo">
            <dl class="space-y-3">
                <x-dato etiqueta="Correo">@if ($empresa->correo)<a href="mailto:{{ $empresa->correo }}" class="enlace">{{ $empresa->correo }}</a>@endif</x-dato>
                <x-dato etiqueta="Dirección">{{ $empresa->direccion }}</x-dato>
                <x-dato etiqueta="Teléfonos">
                    @foreach ($empresa->telefonos as $telefono)
                        <span class="block"><a href="tel:{{ preg_replace('/\D/', '', $telefono->numero) }}" class="enlace font-mono text-sm">{{ $telefono->numero }}</a>@if ($telefono->contacto) <span class="text-sm font-normal text-tinta-suave">· {{ $telefono->contacto }}</span>@endif</span>
                    @endforeach
                </x-dato>
            </dl>
        </x-ficha-seccion>

        <x-ficha-seccion titulo="Qué surte" icono="producto">
            <p class="mb-2 text-xs font-medium text-tinta-suave">Categorías</p>
            <p class="flex flex-wrap gap-1.5">
                @forelse ($proveedor->categorias as $categoria)
                    <span class="insignia bg-slate-100 text-slate-700">{{ $categoria->nombre }}</span>
                @empty
                    <span class="text-sm text-tinta-suave">—</span>
                @endforelse
            </p>
        </x-ficha-seccion>
    </div>

    <x-auditoria :modelo="$proveedor" />
@endsection
