@extends('layouts.app')

@section('title', 'Pedido '.$pedido->codigo)

@section('content')
    @php
        $domicilio = $pedido->esADomicilio();
        $mostrador = $pedido->esDeMostrador();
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
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="titulo">Pedido <span class="font-mono">{{ $pedido->codigo }}</span></h1>
            <p class="mt-1 flex flex-wrap items-center gap-2">
                @include('pedidos._estado', ['estado' => $pedido->estado])
                @if ($siguiente)<span class="text-sm text-tinta-suave">{{ $siguiente }}</span>@endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($pedido->tieneEstado('Recibido') && $pedido->rolPuede($usuario, 'preparar'))
                <form method="POST" action="{{ route('pedidos.preparar', $pedido->id) }}"
                      onsubmit="return confirm('¿Preparar el pedido? {{ $mostrador ? 'Ya' : 'Los productos saldrán del inventario y ya' }} no se podrá editar.')">
                    @csrf
                    <button type="submit" class="btn btn-primario">Preparar</button>
                </form>
            @endif
            @if ($pedido->tieneEstado('Recibido'))
                @can('usar', 'pedidos.edit')
                    <a href="{{ route('pedidos.edit', $pedido->id) }}" class="btn btn-secundario">Editar</a>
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
                    <button type="submit" class="btn btn-primario">Marcar entregado</button>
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
                        <button type="submit" class="btn btn-peligro">Cancelar pedido</button>
                    </form>
                @endcan
            @endif
            @if ($pedido->tieneEstado('Recibido', 'Cancelado'))
                @can('usar', 'pedidos.destroy')
                    <form method="POST" action="{{ route('pedidos.destroy', $pedido->id) }}"
                          onsubmit="return confirm('¿Enviar este pedido a la papelera? Úselo si se registró por error: deja de aparecer en el listado y se puede restaurar desde «Ver eliminados».')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-peligro">Eliminar</button>
                    </form>
                @endcan
            @endif
        </div>
    </div>

    @error('pedido')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <dl class="grid gap-x-6 gap-y-3 tarjeta sm:grid-cols-2 lg:grid-cols-4">
        <div class="sm:col-span-2">
            <dt class="text-sm text-tinta-suave">Cliente</dt>
            <dd class="font-medium">
                @if ($pedido->cliente?->trashed())
                    {{ $pedido->cliente->nombreMostrar() }}
                @else
                    <a href="{{ route('clientes.show', $pedido->cliente_id) }}" class="enlace">{{ $pedido->cliente?->nombreMostrar() }}</a>
                @endif
                · {{ $pedido->cliente?->documento() }}
            </dd>
        </div>
        <div class="sm:col-span-2">
            <dt class="text-sm text-tinta-suave">{{ $pedido->tipoEntrega?->nombre }}</dt>
            <dd class="font-medium">{{ $pedido->direccion ? $pedido->direccion->textoCompleto() : 'El cliente lo recoge' }}</dd>
        </div>
        @foreach ([
            'Teléfono' => collect($pedido->cliente?->numerosTelefono())->join(', ') ?: '—',
            'Origen' => $mostrador ? 'Entrega de una venta' : 'Encargo (paga al recibir)',
            'Pago' => $mostrador ? 'Productos ya pagados' : $pedido->metodoPago?->nombre.' al recibir',
            'Fecha' => $pedido->fecha?->format('d/m/Y H:i'),
            'Entrega estimada' => $pedido->fecha_entrega_estimada?->format('d/m/Y H:i') ?? '—',
            'Entregado' => $pedido->fecha_entrega?->format('d/m/Y H:i') ?? '—',
            'Registrado por' => $pedido->empleado?->persona?->nombreCompleto() ?: '—',
            'Última edición' => $pedido->editadoPor() ?? '—',
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-tinta-suave">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
        <div>
            <dt class="text-sm text-tinta-suave">Venta</dt>
            <dd class="font-medium">
                @if ($pedido->venta && ! $pedido->venta->trashed() && auth()->user()->can('usar', 'ventas.show'))
                    <a href="{{ route('ventas.show', $pedido->venta_id) }}" class="enlace font-mono">#{{ $pedido->venta_id }}</a>
                @elseif ($pedido->venta_id)
                    <span class="font-mono">#{{ $pedido->venta_id }}</span>
                @else
                    {{ $pedido->tieneEstado('Cancelado') ? '—' : 'Se registra al entregar' }}
                @endif
            </dd>
        </div>
        @if ($pedido->ruta)
            <div>
                <dt class="text-sm text-tinta-suave">Ruta</dt>
                <dd class="font-medium">
                    @can('usar', 'rutas.show')
                        <a href="{{ route('rutas.show', $pedido->ruta->id) }}" class="enlace font-mono">{{ $pedido->ruta->codigo }}</a>
                    @else
                        <span class="font-mono">{{ $pedido->ruta->codigo }}</span>
                    @endcan
                    · {{ $pedido->ruta->fecha?->format('d/m/Y') }}
                </dd>
            </div>
        @endif
        @if ($pedido->observacion)
            <div class="sm:col-span-2 lg:col-span-4">
                <dt class="text-sm text-tinta-suave">Observación</dt>
                <dd class="whitespace-pre-line">{{ $pedido->observacion }}</dd>
            </div>
        @endif
    </dl>

    @if ($pedido->entregas->count() > 1 || $pedido->entregas->contains(fn ($e) => $e->resultado?->nombre === 'No recibido'))
        <section class="mt-6 tarjeta">
            <h2 class="mb-3 text-lg font-medium">Viajes</h2>
            <ol class="space-y-2">
                @foreach ($pedido->entregas as $entrega)
                    <li class="flex flex-wrap items-center gap-2">
                        <span class="font-mono">{{ $entrega->ruta?->codigo }}</span>
                        <span class="text-tinta-suave">{{ $entrega->ruta?->fecha?->format('d/m/Y') }}</span>
                        @if ($entrega->resultado)
                            @include('pedidos._estado', ['estado' => $entrega->resultado])
                        @else
                            <span class="insignia bg-slate-100 text-slate-700">Pendiente</span>
                        @endif
                        @if ($entrega->observacion)<span class="text-sm">— {{ $entrega->observacion }}</span>@endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if ($domicilio && $pedido->tieneEstado('Recibido', 'Preparando', 'No recibido') && $pedido->rolPuede($usuario, 'ruta'))
            <form method="POST" action="{{ route('pedidos.ruta', $pedido->id) }}" class="tarjeta mt-6">
                @csrf
                @method('PUT')
                <label for="ruta_id" class="etiqueta">Ruta de reparto</label>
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
            <details class="tarjeta mt-3" @if ($rutas->isEmpty() || $errors->hasAny(['vehiculo_id', 'fecha'])) open @endif>
                <summary class="font-medium">Crear una ruta nueva para este pedido</summary>
                <form method="POST" action="{{ route('pedidos.ruta-nueva', $pedido->id) }}" class="mt-4 grid gap-4 sm:grid-cols-[10rem_1fr_auto] sm:items-end">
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
    @endif

    <section class="mt-6 overflow-x-auto tarjeta">
        <table class="tabla">
            <caption class="mb-2 text-left text-lg font-medium">Productos</caption>
            <thead>
                <tr>
                    <th scope="col">Código</th>
                    <th scope="col">Producto</th>
                    <th scope="col" class="text-right">Cantidad</th>
                    <th scope="col" class="text-right">Precio (L)</th>
                    <th scope="col" class="text-right">Subtotal (L)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pedido->detalles as $linea)
                    <tr>
                        <td class="font-mono">{{ $linea->producto?->codigo }}</td>
                        <td>{{ $linea->producto?->nombre }}</td>
                        <td class="text-right">{{ (float) $linea->cantidad }} {{ $linea->producto?->unidadMedida?->abreviatura }}</td>
                        <td class="text-right">{{ number_format((float) $linea->precio_unitario, 2) }}</td>
                        <td class="text-right">{{ number_format($linea->subtotal(), 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="4" class="px-3 pt-3 text-right">Productos con ISV{{ $mostrador ? ' (ya pagados)' : '' }}</td><td class="whitespace-nowrap px-3 pt-3 text-right">{{ $dinero($pedido->totalProductos()) }}</td></tr>
                <tr><td colspan="4" class="px-3 text-right">Envío</td><td class="whitespace-nowrap px-3 text-right">{{ $dinero($pedido->costo_envio) }}</td></tr>
                @unless ($pedido->tieneEstado('Cancelado'))
                    <tr><td colspan="4" class="px-3 text-right font-medium">{{ $pedido->tieneEstado('Entregado') ? 'Cobrado al entregar' : 'Por cobrar al entregar' }}</td><td class="whitespace-nowrap px-3 text-right text-lg font-semibold">{{ $dinero($pedido->totalACobrar()) }}</td></tr>
                @endunless
            </tfoot>
        </table>
    </section>

    <a href="{{ route('pedidos.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
