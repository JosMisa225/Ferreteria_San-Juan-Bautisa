{{--
    Ficha comercial de un producto: precio y disponibilidad arriba (lo que más se
    consulta), foto, datos del catálogo e inventario, y acceso al kardex si el rol puede.
--}}
@extends('layouts.app')

@section('title', $producto->nombre)

@php
    $existencia = (float) $producto->existencia;
    $minima = (float) $producto->existencia_minima;
    $unidad = $producto->unidadMedida?->abreviatura;
    [$disponibilidad, $tono, $iconoEstado] = match (true) {
        $existencia <= 0 => ['Sin existencia', 'bg-red-50 text-red-800', 'agotado'],
        $producto->bajoExistencia() => ['Bajo el mínimo', 'bg-amber-50 text-amber-800', 'alerta'],
        default => ['Disponible', 'bg-green-50 text-green-800', 'listo'],
    };
    $activo = $producto->estadoProducto?->nombre === 'Activo';
@endphp

@section('content')
    <x-ficha :titulo="$producto->nombre" icono="producto" :volver="route('productos.index')">
        <x-slot:estado>
            <span @class(['insignia insignia-punto', 'bg-green-50 text-green-800' => $activo, 'bg-slate-100 text-slate-700' => ! $activo])>{{ $producto->estadoProducto?->nombre ?? 'Sin estado' }}</span>
        </x-slot:estado>
        <x-slot:meta>
            <span class="font-mono">{{ $producto->codigo }}</span> · {{ $producto->categoria?->nombre ?? 'Sin categoría' }}{{ $producto->marca ? ' · '.$producto->marca->nombre : '' }}
        </x-slot:meta>
        <x-slot:acciones>
            @can('usar', 'inventario.index')
                <a href="{{ route('inventario.index', ['producto_id' => $producto->id]) }}" class="btn btn-secundario"><x-icono nombre="movimiento" class="size-4" /> Ver kardex</a>
            @endcan
            @can('usar', 'productos.edit')
                <a href="{{ route('productos.edit', $producto->id) }}" class="btn btn-primario"><x-icono nombre="lapiz" class="size-4" /> Editar</a>
            @endcan
            @can('usar', 'productos.destroy')
                <form method="POST" action="{{ route('productos.destroy', $producto->id) }}"
                      onsubmit="return confirm('¿Enviar este producto a la papelera?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-secundario text-red-700 hover:bg-red-50"><x-icono nombre="papelera" class="size-4" /> Eliminar</button>
                </form>
            @endcan
        </x-slot:acciones>
        <x-slot:cifras>
            <x-ficha-cifra etiqueta="Precio de venta" destacado mono>L {{ number_format((float) $producto->precio_venta, 2) }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Existencia" destacado>{{ $existencia }} <span class="text-base font-normal text-tinta-suave">{{ $unidad }}</span></x-ficha-cifra>
            <x-ficha-cifra etiqueta="Mínimo">{{ $minima }} {{ $unidad }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Disponibilidad">
                <span class="insignia {{ $tono }}"><x-icono :nombre="$iconoEstado" class="size-3.5" /> {{ $disponibilidad }}</span>
            </x-ficha-cifra>
        </x-slot:cifras>
    </x-ficha>

    <div class="grid gap-6 md:grid-cols-[minmax(0,16rem)_1fr] lg:grid-cols-[minmax(0,20rem)_1fr]">
        {{-- Foto completa, sin recortar. Sin foto: un recuadro bajo, no un cuadrado vacío. --}}
        <div @class(['grid place-items-center overflow-hidden rounded-xl border border-linea bg-superficie shadow-superficie', 'aspect-square p-4' => $producto->imagen, 'min-h-32 p-6 md:self-start' => ! $producto->imagen])>
            @if ($producto->imagen)
                <img src="{{ $producto->urlImagen() }}" alt="Foto de {{ $producto->nombre }}" class="size-full object-contain">
            @else
                <span class="flex flex-col items-center gap-2 text-sm text-tinta-suave">
                    <x-icono nombre="foto" class="size-8" /> Sin foto
                </span>
            @endif
        </div>

        <div class="space-y-6">
            <x-ficha-seccion titulo="Catálogo" icono="etiqueta">
                <dl class="grid grid-cols-2 gap-x-6 gap-y-3 lg:grid-cols-3">
                    <x-dato etiqueta="Código" mono>{{ $producto->codigo }}</x-dato>
                    <x-dato etiqueta="Categoría">{{ $producto->categoria?->nombre }}</x-dato>
                    <x-dato etiqueta="Marca">{{ $producto->marca?->nombre }}</x-dato>
                    <x-dato etiqueta="Modelo">{{ $producto->modelo }}</x-dato>
                    <x-dato etiqueta="Medida">{{ $producto->medida }}</x-dato>
                    <x-dato etiqueta="Unidad de medida">{{ $producto->unidadMedida ? "{$producto->unidadMedida->nombre} ({$producto->unidadMedida->abreviatura})" : '' }}</x-dato>
                    <x-dato etiqueta="Descripción" ancho><span class="font-normal whitespace-pre-line">{{ $producto->descripcion }}</span></x-dato>
                </dl>
            </x-ficha-seccion>

            <x-ficha-seccion titulo="Inventario" icono="movimiento">
                <p class="text-sm">
                    Hay <strong class="tabular-nums">{{ $existencia }} {{ $unidad }}</strong> y el mínimo es <span class="tabular-nums">{{ $minima }} {{ $unidad }}</span>.
                    @if ($existencia <= 0)
                        Está agotado: no se puede vender hasta que entre mercadería.
                    @elseif ($producto->bajoExistencia())
                        Conviene reabastecer.
                    @endif
                </p>
            </x-ficha-seccion>

            {{-- Los proveedores se relacionan por categoría: aquí salen los que surten la de este producto. --}}
            <x-ficha-seccion titulo="Proveedores" icono="empresa">
                @if ($ultimaCompra)
                    <x-slot:accion>
                        <span class="text-sm text-tinta-suave">
                            Última compra: <span class="tabular-nums">{{ $ultimaCompra->compra->fecha->format('d/m/Y') }}</span>
                            a <span class="font-mono tabular-nums text-tinta">L {{ number_format((float) $ultimaCompra->costo_unitario, 2) }}</span>
                        </span>
                    </x-slot:accion>
                @endif

                @forelse ($proveedores as $proveedor)
                    @php($esUltimo = $ultimaCompra?->compra->proveedor_id === $proveedor->id)
                    <div @class(['flex flex-wrap items-start justify-between gap-x-4 gap-y-1 py-3 first:pt-0 last:pb-0', 'border-t border-linea' => ! $loop->first])>
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2 font-medium">
                                @can('usar', 'proveedores.show')
                                    <a href="{{ route('proveedores.show', $proveedor->id) }}" class="enlace">{{ $proveedor->empresa->razon_social }}</a>
                                @else
                                    {{ $proveedor->empresa->razon_social }}
                                @endcan
                                @if ($esUltimo)
                                    <span class="insignia bg-green-50 text-green-800"><x-icono nombre="listo" class="size-3.5" /> Última compra</span>
                                @endif
                            </p>
                            @if ($proveedor->empresa->correo)
                                <p class="text-sm text-tinta-suave">{{ $proveedor->empresa->correo }}</p>
                            @endif
                        </div>
                        <div class="text-sm sm:text-right">
                            @foreach ($proveedor->empresa->telefonos as $telefono)
                                <span class="block"><a href="tel:{{ preg_replace('/\D/', '', $telefono->numero) }}" class="enlace font-mono">{{ $telefono->numero }}</a>@if ($telefono->contacto) <span class="text-tinta-suave">· {{ $telefono->contacto }}</span>@endif</span>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-tinta-suave">Ningún proveedor surte la categoría {{ $producto->categoria?->nombre ?? 'de este producto' }}.</p>
                @endforelse
            </x-ficha-seccion>
        </div>
    </div>

    <x-auditoria :modelo="$producto" />
@endsection
