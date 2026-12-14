{{--
    Ficha comercial y logística del pedido. Encabezado con estado, tipo de entrega
    (domicilio o retiro en tienda, con color distinto) e importe; productos con su
    resumen; seguimiento con fechas reales y viajes; y a la derecha cliente,
    entrega y pago. Lo logístico (dirección, ruta, asignar ruta) solo aparece si
    es a domicilio. Las acciones y sus reglas son las mismas de antes.
--}}
@extends('layouts.app')

@section('title', 'Pedido '.$pedido->codigo)

@section('content')
    @php
        $domicilio = $pedido->esADomicilio();
        $mostrador = $pedido->esDeMostrador();
        $cancelado = $pedido->tieneEstado('Cancelado');
        $dinero = fn ($valor) => 'L '.number_format((float) $valor, 2);

        $usuario = auth()->user();
        // Ruta asignada que todavía no tiene resultado (programada o en camino).
        $asignada = $pedido->entregas->first(fn ($e) => $e->estaPendiente())?->ruta;

        // Qué falta para entregarlo y quién lo hace.
        $siguiente = match (true) {
            $pedido->tieneEstado('Recibido') && $domicilio => 'Siguiente paso: bodega lo prepara'.($asignada ? '.' : ' y le asigna una ruta.'),
            $pedido->tieneEstado('Recibido') => 'Siguiente paso: preparar los productos para que el cliente los retire.',
            $pedido->tieneEstado('Preparando') && $domicilio && ! $asignada => 'Siguiente paso: bodega le asigna una ruta.',
            $pedido->tieneEstado('Preparando') && $domicilio => 'Siguiente paso: bodega inicia la ruta '.$asignada->codigo.'; el pedido pasará a «En ruta».',
            $pedido->tieneEstado('Preparando') => 'Listo para que el cliente lo retire.',
            $pedido->tieneEstado('En ruta') => 'En camino: el repartidor o el conductor marca si se entregó o no se recibió.',
            $pedido->tieneEstado('No recibido') && ! $asignada => 'Nadie lo recibió: bodega puede enviarlo en otra ruta, o se cancela.',
            $pedido->tieneEstado('No recibido') => 'Volverá a salir en la ruta '.$asignada->codigo.'.',
            default => null,
        };
        $telefonos = $pedido->cliente?->numerosTelefono() ?? [];
    @endphp

    <x-ficha :titulo="'Pedido '.$pedido->codigo" :icono="$domicilio ? 'camion' : 'pedido'" :volver="route('pedidos.index')">
        <x-slot:estado>
            @include('pedidos._estado', ['estado' => $pedido->estado])
            <span @class(['insignia', 'bg-sky-50 text-sky-800' => $domicilio, 'bg-slate-100 text-slate-700' => ! $domicilio])>
                <x-icono :nombre="$domicilio ? 'camion' : 'empresa'" class="size-3.5" /> {{ $domicilio ? 'A domicilio' : 'Retiro en tienda' }}
            </span>
        </x-slot:estado>
        <x-slot:meta>
            {{ $pedido->cliente?->nombreMostrar() }} · registrado el {{ $pedido->fecha?->format('d/m/Y H:i') }}
        </x-slot:meta>
        <x-slot:acciones>
            @if ($pedido->tieneEstado('Recibido') && $pedido->rolPuede($usuario, 'preparar'))
                <form method="POST" action="{{ route('pedidos.preparar', $pedido->id) }}"
                      onsubmit="return confirm('¿Preparar el pedido? {{ $mostrador ? 'Ya' : 'Los productos saldrán del inventario y ya' }} no se podrá editar.')">
                    @csrf
                    <button type="submit" class="btn btn-primario">Preparar</button>
                </form>
            @endif
            @if ($pedido->tieneEstado('Recibido'))
                @can('usar', 'pedidos.edit')
                    <a href="{{ route('pedidos.edit', $pedido->id) }}" class="btn btn-secundario"><x-icono nombre="lapiz" class="size-4" /> Editar</a>
                @endcan
            @endif
            @if ($pedido->tieneEstado('Preparando') && $pedido->rolPuede($usuario, 'regresar'))
                <form method="POST" action="{{ route('pedidos.regresar', $pedido->id) }}"
                      onsubmit="return confirm('¿Volver el pedido a «Recibido»? {{ $mostrador ? '' : 'Los productos regresarán al inventario.' }}')">
                    @csrf
                    <button type="submit" class="btn btn-secundario">Volver a recibido</button>
                </form>
            @endif
            @if ($pedido->tieneEstado($domicilio ? 'En ruta' : 'Preparando') && $pedido->rolPuede($usuario, 'entregar'))
                <form method="POST" action="{{ route('pedidos.entregar', $pedido->id) }}"
                      onsubmit="return confirm('{{ $mostrador ? '¿Marcar como entregado?' : '¿Se entregó y se cobró? Se registrará la venta.' }}')">
                    @csrf
                    <button type="submit" class="btn btn-exito"><x-icono nombre="listo" class="size-4" /> Marcar entregado</button>
                </form>
            @endif
            @if ($pedido->tieneEstado('En ruta') && $pedido->rolPuede($usuario, 'no-recibido'))
                <button type="button" data-abrir-dialogo="dialogo-no-recibido" class="btn btn-secundario">No recibido</button>
                <x-dialogo-motivo id="dialogo-no-recibido" titulo="{{ $pedido->codigo }}: no recibido" :accion="route('pedidos.no-recibido', $pedido->id)"
                                  campo="observacion" :requerido="false" etiqueta="¿Qué pasó?" boton="Marcar no recibido" :peligro="false"
                                  aviso="Llegaron y nadie lo recibió. Queda sin entregar ni cobrar; bodega podrá enviarlo en otra ruta." />
            @endif
            @if ($pedido->tieneEstado('Recibido', 'Preparando', 'No recibido'))
                @can('usar', 'pedidos.cancelar')
                    <form method="POST" action="{{ route('pedidos.cancelar', $pedido->id) }}"
                          onsubmit="return confirm('¿Cancelar este pedido? Úselo cuando el cliente ya no lo quiere: queda en el historial como «Cancelado»{{ $pedido->tieneEstado('Preparando', 'No recibido') && ! $mostrador ? ' y los productos regresan al inventario' : '' }}. No se podrá reactivar.')">
                        @csrf
                        <button type="submit" class="btn btn-secundario text-red-700 hover:bg-red-50"><x-icono nombre="baja" class="size-4" /> Cancelar pedido</button>
                    </form>
                @endcan
            @endif
            @if ($pedido->tieneEstado('Recibido', 'Cancelado'))
                @can('usar', 'pedidos.destroy')
                    <form method="POST" action="{{ route('pedidos.destroy', $pedido->id) }}"
                          onsubmit="return confirm('¿Enviar este pedido a la papelera? Úselo si se registró por error: deja de aparecer en el listado y se puede restaurar desde «Ver eliminados».')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-secundario text-red-700 hover:bg-red-50"><x-icono nombre="papelera" class="size-4" /> Eliminar</button>
                    </form>
                @endcan
            @endif
        </x-slot:acciones>
        <x-slot:cifras>
            @if ($cancelado)
                <x-ficha-cifra etiqueta="Productos con ISV" destacado mono>{{ $dinero($pedido->totalProductos()) }}</x-ficha-cifra>
            @else
                <x-ficha-cifra :etiqueta="$pedido->tieneEstado('Entregado') ? 'Cobrado al entregar' : 'Por cobrar al entregar'" destacado mono>{{ $dinero($pedido->totalACobrar()) }}</x-ficha-cifra>
            @endif
            <x-ficha-cifra etiqueta="Entrega estimada">{{ $pedido->fecha_entrega_estimada?->format('d/m/Y H:i') ?? '—' }}</x-ficha-cifra>
            <x-ficha-cifra :etiqueta="$domicilio ? 'Ruta' : 'Pago'">
                @if ($domicilio)
                    <span class="font-mono">{{ $pedido->ruta?->codigo ?? 'Sin ruta' }}</span>
                @else
                    {{ $mostrador ? 'Ya pagado' : $pedido->metodoPago?->nombre.' al recibir' }}
                @endif
            </x-ficha-cifra>
            <x-ficha-cifra etiqueta="Entregado">{{ $pedido->fecha_entrega?->format('d/m/Y H:i') ?? '—' }}</x-ficha-cifra>
        </x-slot:cifras>
    </x-ficha>

    @error('pedido')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    @if ($siguiente)
        <p class="mb-6 flex items-center gap-2 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
            <x-icono nombre="info" class="size-5 shrink-0" /> {{ $siguiente }}
        </p>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,22rem)] lg:items-start">
        <div class="min-w-0 space-y-6">
            <x-ficha-seccion titulo="Productos" icono="producto" plano>
                <div class="overflow-x-auto">
                    <table class="tabla">
                        <caption class="sr-only">Productos del pedido {{ $pedido->codigo }}</caption>
                        <thead>
                            <tr>
                                <th scope="col" class="pl-4 sm:pl-5">Producto</th>
                                <th scope="col" class="text-right">Cantidad</th>
                                <th scope="col" class="text-right">Precio (L)</th>
                                <th scope="col" class="pr-4 text-right sm:pr-5">Subtotal (L)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pedido->detalles as $linea)
                                <tr>
                                    <td class="pl-4 sm:pl-5">
                                        <span class="block font-medium">{{ $linea->producto?->nombre }}</span>
                                        <span class="block font-mono text-xs text-tinta-suave">{{ $linea->producto?->codigo }}</span>
                                    </td>
                                    <td class="text-right whitespace-nowrap tabular-nums">{{ (float) $linea->cantidad }} {{ $linea->producto?->unidadMedida?->abreviatura }}</td>
                                    <td class="text-right font-mono">{{ number_format((float) $linea->precio_unitario, 2) }}</td>
                                    <td class="pr-4 text-right font-mono sm:pr-5">{{ number_format($linea->subtotal(), 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{-- El envío se muestra aparte: no forma parte del total de productos. --}}
                <dl class="ml-auto max-w-sm space-y-1 border-t border-linea px-4 py-4 text-sm sm:px-5">
                    <div class="flex justify-between gap-4"><dt class="text-tinta-suave">Productos con ISV{{ $mostrador ? ' (ya pagados)' : '' }}</dt><dd class="font-mono">{{ $dinero($pedido->totalProductos()) }}</dd></div>
                    @if ($domicilio)
                        <div class="flex justify-between gap-4"><dt class="text-tinta-suave">Envío</dt><dd class="font-mono">{{ $dinero($pedido->costo_envio) }}</dd></div>
                    @endif
                    @unless ($cancelado)
                        <div class="flex justify-between gap-4 border-t border-linea pt-2 text-base"><dt class="font-semibold">{{ $pedido->tieneEstado('Entregado') ? 'Cobrado al entregar' : 'Por cobrar al entregar' }}</dt><dd class="font-mono text-lg font-semibold">{{ $dinero($pedido->totalACobrar()) }}</dd></div>
                    @endunless
                </dl>
            </x-ficha-seccion>

            {{-- Seguimiento con fechas reales: registro, viajes (rutas) y entrega. --}}
            <x-ficha-seccion :titulo="$domicilio ? 'Viajes y seguimiento' : 'Seguimiento'" icono="movimiento">
                <ol class="relative space-y-4 border-l-2 border-linea pl-5">
                    <li class="relative">
                        <span class="absolute top-1 -left-[1.6rem] size-3 rounded-full border-2 border-superficie bg-acero-medio" aria-hidden="true"></span>
                        <p class="text-sm font-medium">Registrado</p>
                        <p class="text-xs text-tinta-suave">{{ $pedido->fecha?->format('d/m/Y H:i') }} · {{ $pedido->empleado?->persona?->nombreCompleto() }}</p>
                    </li>
                    @foreach ($pedido->entregas as $entrega)
                        <li class="relative">
                            <span @class(['absolute top-1 -left-[1.6rem] size-3 rounded-full border-2 border-superficie', 'bg-amber-500' => ! $entrega->resultado, 'bg-red-600' => $entrega->resultado?->nombre === 'No recibido', 'bg-green-600' => $entrega->resultado && $entrega->resultado->nombre !== 'No recibido']) aria-hidden="true"></span>
                            <p class="flex flex-wrap items-center gap-2 text-sm font-medium">
                                Viaje en
                                @can('usar', 'rutas.show')
                                    <a href="{{ route('rutas.show', $entrega->ruta_id) }}" class="enlace font-mono">{{ $entrega->ruta?->codigo }}</a>
                                @else
                                    <span class="font-mono">{{ $entrega->ruta?->codigo }}</span>
                                @endcan
                                @if ($entrega->resultado)
                                    @include('pedidos._estado', ['estado' => $entrega->resultado])
                                @else
                                    <span class="insignia bg-slate-100 text-slate-700">Pendiente</span>
                                @endif
                            </p>
                            <p class="text-xs text-tinta-suave">{{ $entrega->ruta?->fecha?->format('d/m/Y') }}@if ($entrega->observacion) · {{ $entrega->observacion }}@endif</p>
                        </li>
                    @endforeach
                    @if ($pedido->fecha_entrega)
                        <li class="relative">
                            <span class="absolute top-1 -left-[1.6rem] size-3 rounded-full border-2 border-superficie bg-green-600" aria-hidden="true"></span>
                            <p class="text-sm font-medium">Entregado</p>
                            <p class="text-xs text-tinta-suave">{{ $pedido->fecha_entrega->format('d/m/Y H:i') }}</p>
                        </li>
                    @elseif ($cancelado)
                        <li class="relative">
                            <span class="absolute top-1 -left-[1.6rem] size-3 rounded-full border-2 border-superficie bg-slate-500" aria-hidden="true"></span>
                            <p class="text-sm font-medium">Cancelado</p>
                        </li>
                    @elseif ($pedido->fecha_entrega_estimada)
                        <li class="relative">
                            <span class="absolute top-1 -left-[1.6rem] size-3 rounded-full border-2 border-dashed border-linea-fuerte bg-superficie" aria-hidden="true"></span>
                            <p class="text-sm font-medium text-tinta-suave">Entrega estimada</p>
                            <p class="text-xs text-tinta-suave">{{ $pedido->fecha_entrega_estimada->format('d/m/Y H:i') }}</p>
                        </li>
                    @endif
                </ol>
            </x-ficha-seccion>

            @if ($domicilio && $pedido->tieneEstado('Recibido', 'Preparando', 'No recibido') && $pedido->rolPuede($usuario, 'ruta'))
                <x-ficha-seccion titulo="Ruta de reparto" icono="mapa">
                    <form method="POST" action="{{ route('pedidos.ruta', $pedido->id) }}">
                        @csrf
                        @method('PUT')
                        <label for="ruta_id" class="etiqueta">Asignar a una ruta programada</label>
                        <div class="flex flex-wrap gap-3">
                            <select id="ruta_id" name="ruta_id" class="campo min-w-0 flex-1 basis-60"
                                    @error('ruta_id') aria-invalid="true" aria-describedby="ruta_id-error" @enderror>
                                <option value="">Sin ruta</option>
                                {{-- Una ruta lleva pedidos de una sola ciudad: las de otra ciudad salen deshabilitadas. --}}
                                @foreach ($rutas as $ruta)
                                    @php
                                        $destino = $ruta->pedidos->firstWhere('id', '!=', $pedido->id)?->direccion;
                                        $otraCiudad = $destino && $pedido->direccion && $destino->ciudadComparable() !== $pedido->direccion->ciudadComparable();
                                    @endphp
                                    <option value="{{ $ruta->id }}" @selected($asignada?->id == $ruta->id) @disabled($otraCiudad && $asignada?->id != $ruta->id)>
                                        {{ $ruta->codigo }} · {{ $ruta->fecha->format('d/m/Y') }} · {{ $ruta->vehiculo?->descripcion() }}{{ $destino ? ' · '.$destino->ciudad : ' · sin pedidos' }}{{ $otraCiudad ? ' (otra ciudad)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-secundario">Guardar ruta</button>
                        </div>
                        @error('ruta_id')<p id="ruta_id-error" class="campo-error">{{ $message }}</p>@enderror
                        @if ($rutas->isEmpty())
                            <p class="mt-1 text-sm text-tinta-suave">No hay rutas programadas: cree una aquí abajo.</p>
                        @else
                            <p class="mt-1 text-sm text-tinta-suave">Cada ruta lleva pedidos de una sola ciudad{{ $pedido->direccion ? ': este va a '.$pedido->direccion->ciudad : '' }}.</p>
                        @endif
                    </form>
                    @can('usar', 'pedidos.ruta-nueva')
                        {{-- Ruta nueva sin salir del pedido: el personal se asigna después en Rutas. --}}
                        <details class="mt-4 border-t border-linea pt-3" @if ($rutas->isEmpty() || $errors->hasAny(['vehiculo_id', 'fecha'])) open @endif>
                            <summary class="flex min-h-11 items-center gap-2 text-sm font-medium"><x-icono nombre="mas" class="size-4" /> Crear una ruta nueva para este pedido</summary>
                            <form method="POST" action="{{ route('pedidos.ruta-nueva', $pedido->id) }}" class="mt-3 grid gap-4 sm:grid-cols-[10rem_1fr_auto] sm:items-end">
                                @csrf
                                <div>
                                    <label for="ruta-fecha" class="etiqueta">Fecha</label>
                                    <input id="ruta-fecha" name="fecha" type="date" required min="{{ today()->toDateString() }}" class="campo"
                                           value="{{ old('fecha', ($pedido->fecha_entrega_estimada && $pedido->fecha_entrega_estimada->gte(today())) ? $pedido->fecha_entrega_estimada->toDateString() : today()->toDateString()) }}"
                                           @error('fecha') aria-invalid="true" aria-describedby="ruta-fecha-error" @enderror>
                                    @error('fecha')<p id="ruta-fecha-error" class="campo-error">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="ruta-vehiculo" class="etiqueta">Vehículo</label>
                                    <select id="ruta-vehiculo" name="vehiculo_id" required class="campo"
                                            @error('vehiculo_id') aria-invalid="true" aria-describedby="ruta-vehiculo-error" @enderror>
                                        <option value="">— Seleccione —</option>
                                        @foreach ($vehiculos as $vehiculo)
                                            <option value="{{ $vehiculo->id }}" @selected(old('vehiculo_id') == $vehiculo->id)>{{ $vehiculo->descripcion() }}</option>
                                        @endforeach
                                    </select>
                                    @error('vehiculo_id')<p id="ruta-vehiculo-error" class="campo-error">{{ $message }}</p>@enderror
                                </div>
                                <button type="submit" class="btn btn-primario">Crear y asignar</button>
                                <p class="text-sm text-tinta-suave sm:col-span-3">Solo se crea si ese día hay un conductor y un repartidor libres; se asignan después en Rutas, antes de iniciarla.</p>
                            </form>
                        </details>
                    @endcan
                </x-ficha-seccion>
            @endif
        </div>

        <div class="space-y-6">
            <x-ficha-seccion titulo="Cliente" icono="usuario">
                <p class="font-medium">
                    @if ($pedido->cliente?->trashed() || ! $usuario->can('usar', 'clientes.show'))
                        {{ $pedido->cliente?->nombreMostrar() }}
                    @else
                        <a href="{{ route('clientes.show', $pedido->cliente_id) }}" class="enlace">{{ $pedido->cliente?->nombreMostrar() }}</a>
                    @endif
                </p>
                <p class="font-mono text-sm text-tinta-suave">{{ $pedido->cliente?->documento() ?? 'Sin documento' }}</p>
                @if ($telefonos)
                    <p class="mt-2 flex flex-wrap gap-x-3">
                        @foreach ($telefonos as $numero)
                            <a href="tel:{{ preg_replace('/\D/', '', $numero) }}" class="enlace inline-flex min-h-9 items-center font-mono text-sm">{{ $numero }}</a>
                        @endforeach
                    </p>
                @endif
            </x-ficha-seccion>

            @if ($domicilio)
                <x-ficha-seccion titulo="Entrega" icono="ubicacion">
                    <dl class="space-y-3">
                        <x-dato etiqueta="Dirección">{{ $pedido->direccion?->textoCompleto() }}</x-dato>
                        @if ($pedido->ruta)
                            <x-dato etiqueta="Ruta">
                                @can('usar', 'rutas.show')
                                    <a href="{{ route('rutas.show', $pedido->ruta->id) }}" class="enlace font-mono">{{ $pedido->ruta->codigo }}</a>
                                @else
                                    <span class="font-mono">{{ $pedido->ruta->codigo }}</span>
                                @endcan
                                · {{ $pedido->ruta->fecha?->format('d/m/Y') }}
                            </x-dato>
                        @endif
                    </dl>
                </x-ficha-seccion>
            @endif

            <x-ficha-seccion titulo="Pago" icono="billete">
                <dl class="space-y-3">
                    <x-dato etiqueta="Origen">{{ $mostrador ? 'Entrega de una venta' : 'Encargo (paga al recibir)' }}</x-dato>
                    <x-dato etiqueta="Pago">{{ $mostrador ? 'Productos ya pagados' : $pedido->metodoPago?->nombre.' al recibir' }}</x-dato>
                    <x-dato etiqueta="Venta">
                        @if ($pedido->venta && ! $pedido->venta->trashed() && $usuario->can('usar', 'ventas.show'))
                            <a href="{{ route('ventas.show', $pedido->venta_id) }}" class="enlace font-mono">#{{ $pedido->venta_id }}</a>
                        @elseif ($pedido->venta_id)
                            <span class="font-mono">#{{ $pedido->venta_id }}</span>
                        @else
                            <span class="font-normal text-tinta-suave">{{ $cancelado ? '—' : 'Se registra al entregar' }}</span>
                        @endif
                    </x-dato>
                </dl>
            </x-ficha-seccion>

            @if ($pedido->observacion)
                <x-ficha-seccion titulo="Observación" icono="documento">
                    <p class="text-sm whitespace-pre-line">{{ $pedido->observacion }}</p>
                </x-ficha-seccion>
            @endif
        </div>
    </div>

    <x-auditoria :modelo="$pedido" />
@endsection
