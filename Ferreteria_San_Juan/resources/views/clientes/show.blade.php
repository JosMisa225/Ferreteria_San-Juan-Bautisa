{{--
    Ficha de cliente (estilo CRM): encabezado con avatar, datos de identidad,
    contacto, direcciones de entrega e historial comercial (solo de los
    módulos que el rol puede ver; ver ClienteController::historial()).
--}}
@extends('layouts.app')

@section('title', $cliente->nombreMostrar())

@php
    $natural = $cliente->tipo() === 'natural';
    $persona = $cliente->persona;
    $empresa = $cliente->empresa;
    $iniciales = $natural
        ? mb_strtoupper(mb_substr($persona?->primer_nombre ?? '', 0, 1).mb_substr($persona?->primer_apellido ?? '', 0, 1))
        : null;
    $telefonos = $cliente->numerosTelefono();
    $lempiras = fn ($monto) => 'L '.number_format((float) $monto, 2);
@endphp

@section('content')
    <x-ficha :titulo="$cliente->nombreMostrar()" :iniciales="$iniciales" :icono="$natural ? null : 'empresa'" :volver="route('clientes.index')">
        <x-slot:estado>
            <span class="insignia insignia-punto {{ $natural ? 'bg-sky-50 text-sky-800' : 'bg-violet-50 text-violet-800' }}">
                {{ $natural ? 'Persona natural' : 'Persona jurídica' }}
            </span>
            @if ($empresa?->proveedor)
                <span class="insignia bg-slate-100 text-slate-700">También es proveedor</span>
            @endif
            @if ($persona?->empleado)
                <span class="insignia bg-slate-100 text-slate-700">También es empleado</span>
            @endif
        </x-slot:estado>
        <x-slot:meta>
            <span class="font-mono">{{ $cliente->documento() ?? 'Sin documento' }}</span>
            @if ($empresa?->proveedor)
                @can('usar', 'proveedores.show')
                    · <a href="{{ route('proveedores.show', $empresa->proveedor->id) }}" class="enlace">Ver como proveedor</a>
                @endcan
            @endif
            @if ($persona?->empleado)
                @can('usar', 'empleados.show')
                    · <a href="{{ route('empleados.show', $persona->empleado->id) }}" class="enlace">Ver como empleado</a>
                @endcan
            @endif
        </x-slot:meta>
        <x-slot:acciones>
            @if ($persona && ! $persona->empleado()->withTrashed()->exists())
                @can('usar', 'empleados.create')
                    <a href="{{ route('empleados.create', ['cliente' => $cliente->id]) }}" class="btn btn-secundario"><x-icono nombre="usuario" class="size-4" /> Contratar como empleado</a>
                @endcan
            @endif
            @can('usar', 'clientes.edit')
                <a href="{{ route('clientes.edit', $cliente->id) }}" class="btn btn-primario"><x-icono nombre="lapiz" class="size-4" /> Editar</a>
            @endcan
            @can('usar', 'clientes.destroy')
                <form method="POST" action="{{ route('clientes.destroy', $cliente->id) }}"
                      onsubmit="return confirm('¿Enviar este cliente a la papelera?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-secundario text-red-700 hover:bg-red-50"><x-icono nombre="papelera" class="size-4" /> Eliminar</button>
                </form>
            @endcan
        </x-slot:acciones>
        @if (array_filter($historial))
            <x-slot:cifras>
                @foreach (['ventas' => 'Ventas', 'cotizaciones' => 'Cotizaciones', 'pedidos' => 'Pedidos'] as $clave => $nombre)
                    @if ($historial[$clave])
                        <x-ficha-cifra :etiqueta="$nombre">{{ $historial[$clave]['total'] }}</x-ficha-cifra>
                    @endif
                @endforeach
                <x-ficha-cifra etiqueta="Cliente desde">{{ $cliente->created_at?->translatedFormat('M Y') }}</x-ficha-cifra>
            </x-slot:cifras>
        @endif
    </x-ficha>

    @error('cliente')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <div class="grid gap-6 lg:grid-cols-[minmax(0,19rem)_minmax(0,1fr)] xl:grid-cols-[minmax(0,22rem)_minmax(0,1fr)]">
        {{-- Identidad y contacto. --}}
        <div class="space-y-6">
            <x-ficha-seccion :titulo="$natural ? 'Datos personales' : 'Datos de la empresa'" :icono="$natural ? 'usuario' : 'empresa'">
                <dl class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2">
                    @if ($natural)
                        <x-dato etiqueta="DNI" mono>{{ $persona->dni }}</x-dato>
                        <x-dato etiqueta="RTN" mono>{{ $persona->rtn }}</x-dato>
                        <x-dato etiqueta="Nombres" ancho>{{ $persona->nombres }}</x-dato>
                        <x-dato etiqueta="Apellidos" ancho>{{ $persona->apellidos }}</x-dato>
                        <x-dato etiqueta="Nacimiento">{{ $persona->fecha_nacimiento?->format('d/m/Y') }}</x-dato>
                        <x-dato etiqueta="Sexo">{{ ['M' => 'Masculino', 'F' => 'Femenino'][$persona->sexo] ?? '' }}</x-dato>
                    @else
                        <x-dato etiqueta="Razón social" ancho>{{ $empresa?->razon_social }}</x-dato>
                        <x-dato etiqueta="RTN" mono ancho>{{ $empresa?->rtn }}</x-dato>
                        <x-dato etiqueta="Dirección fiscal" ancho>{{ $empresa?->direccion }}</x-dato>
                    @endif
                </dl>
            </x-ficha-seccion>

            <x-ficha-seccion titulo="Contacto" icono="correo">
                <dl class="space-y-3">
                    <x-dato etiqueta="Correo">
                        @if ($cliente->correo())<a href="mailto:{{ $cliente->correo() }}" class="enlace">{{ $cliente->correo() }}</a>@endif
                    </x-dato>
                    <x-dato etiqueta="Teléfonos">
                        @foreach ($telefonos as $numero)
                            <a href="tel:{{ preg_replace('/\D/', '', $numero) }}" class="enlace mr-3 inline-flex min-h-9 items-center font-mono text-sm">{{ $numero }}</a>
                        @endforeach
                    </x-dato>
                </dl>
            </x-ficha-seccion>
        </div>

        <div class="min-w-0 space-y-6">
            {{-- Direcciones de entrega: tarjetas compactas. --}}
            <x-ficha-seccion titulo="Direcciones de entrega" icono="ubicacion">
                <x-slot:accion>
                    @can('usar', 'direcciones.create')
                        <a href="{{ route('direcciones.create', ['cliente_id' => $cliente->id]) }}" class="btn btn-secundario min-h-9 lg:min-h-9"><x-icono nombre="mas" class="size-4" /> Agregar dirección</a>
                    @endcan
                </x-slot:accion>
                @error('direccion')<p class="mb-3 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
                @if ($cliente->direcciones->isEmpty())
                    <p class="text-sm text-tinta-suave">Sin direcciones registradas. Se necesitan para los pedidos a domicilio.</p>
                @else
                    <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        @foreach ($cliente->direcciones as $direccion)
                            <li class="flex gap-3 rounded-lg border border-linea p-3">
                                <x-icono nombre="ubicacion" class="mt-0.5 size-5 shrink-0 text-acero-medio" />
                                <div class="min-w-0 flex-1">
                                    <p class="font-medium">{{ $direccion->ciudad }}</p>
                                    <p class="text-sm">{{ $direccion->direccion }}</p>
                                    @if ($direccion->referencia)<p class="text-sm text-tinta-suave">{{ $direccion->referencia }}</p>@endif
                                </div>
                                <div class="acciones items-start">
                                    @can('usar', 'direcciones.edit')
                                        <a href="{{ route('direcciones.edit', $direccion->id) }}" class="btn-icono hover:text-marca" title="Editar"><x-icono nombre="lapiz" /><span class="sr-only">Editar dirección de {{ $direccion->ciudad }}</span></a>
                                    @endcan
                                    @can('usar', 'direcciones.destroy')
                                        <form method="POST" action="{{ route('direcciones.destroy', $direccion->id) }}"
                                              onsubmit="return confirm('¿Enviar esta dirección a la papelera?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-icono hover:bg-red-50 hover:text-red-700" title="Eliminar"><x-icono nombre="papelera" /><span class="sr-only">Eliminar dirección de {{ $direccion->ciudad }}</span></button>
                                        </form>
                                    @endcan
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($direccionesEliminadas->isNotEmpty() && auth()->user()->can('usar', 'direcciones.restore'))
                    <details class="mt-4">
                        <summary class="text-sm font-medium text-tinta-suave hover:text-tinta">Direcciones en la papelera ({{ $direccionesEliminadas->count() }})</summary>
                        <ul class="mt-2 divide-y divide-linea">
                            @foreach ($direccionesEliminadas as $eliminada)
                                <li class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm text-tinta-suave">
                                    <span>{{ $eliminada->direccion }}, {{ $eliminada->ciudad }}</span>
                                    <form method="POST" action="{{ route('direcciones.restore', $eliminada->id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-secundario btn-restaurar"><x-icono nombre="restaurar" class="size-4" /> Restaurar</button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </x-ficha-seccion>

            {{-- Historial comercial: solo lo que el rol puede ver. --}}
            @if ($historial['ventas'])
                <x-ficha-seccion titulo="Ventas recientes" icono="venta" plano>
                    <x-slot:accion>
                        @if ($historial['ventas']['total'] > 5)
                            <a href="{{ route('ventas.index', ['q' => $cliente->documento()]) }}" class="enlace text-sm">Ver las {{ $historial['ventas']['total'] }}</a>
                        @endif
                    </x-slot:accion>
                    @if ($historial['ventas']['recientes']->isEmpty())
                        <p class="p-4 text-sm text-tinta-suave sm:px-5">Todavía no tiene ventas.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="tabla">
                                <caption class="sr-only">Ventas más recientes del cliente</caption>
                                <thead><tr><th scope="col" class="pl-4 sm:pl-5">Factura</th><th scope="col">Fecha</th><th scope="col">Estado</th><th scope="col" class="pr-4 text-right sm:pr-5">Total</th></tr></thead>
                                <tbody>
                                    @foreach ($historial['ventas']['recientes'] as $venta)
                                        <tr>
                                            <td class="pl-4 font-mono text-xs sm:pl-5"><a href="{{ route('ventas.show', $venta->id) }}" class="enlace">{{ $venta->factura?->numero() ?? 'Venta #'.$venta->id }}</a></td>
                                            <td class="whitespace-nowrap">{{ $venta->fecha?->format('d/m/Y') }}</td>
                                            <td>@include('ventas._estado', ['estado' => $venta->estado])</td>
                                            <td class="pr-4 text-right font-mono whitespace-nowrap sm:pr-5">{{ $lempiras($venta->total) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-ficha-seccion>
            @endif

            @if ($historial['cotizaciones'] || $historial['pedidos'])
                <div class="grid gap-6 xl:grid-cols-2">
                    @foreach (['cotizaciones' => ['Cotizaciones', 'documento', 'cotizaciones', 'cotizaciones._estado'], 'pedidos' => ['Pedidos', 'pedido', 'pedidos', 'pedidos._estado']] as $clave => [$nombre, $icono, $ruta, $estado])
                        @if ($historial[$clave])
                            <x-ficha-seccion :titulo="$nombre" :icono="$icono">
                                @forelse ($historial[$clave]['recientes'] as $registro)
                                    <a href="{{ route($ruta.'.show', $registro->id) }}" class="-mx-2 flex min-h-11 items-center justify-between gap-3 rounded-md px-2 hover:bg-superficie-2">
                                        <span class="min-w-0">
                                            <span class="block font-mono text-sm font-medium">{{ $registro->codigo }}</span>
                                            <span class="block text-xs text-tinta-suave">{{ $registro->fecha?->format('d/m/Y') }}{{ $clave === 'pedidos' ? ' · '.$registro->tipoEntrega?->nombre : '' }}</span>
                                        </span>
                                        @include($estado, ['estado' => $registro->estado])
                                    </a>
                                @empty
                                    <p class="text-sm text-tinta-suave">Todavía no tiene {{ mb_strtolower($nombre) }}.</p>
                                @endforelse
                                @if ($historial[$clave]['total'] > 5)
                                    <p class="mt-2 text-xs text-tinta-suave">Se muestran 5 de {{ $historial[$clave]['total'] }}.</p>
                                @endif
                            </x-ficha-seccion>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <x-auditoria :modelo="$cliente" />
@endsection
