{{-- Campos del pedido (crear y editar). Con $venta, entrega productos ya pagados en el mostrador. --}}
@php
    $aria = fn ($campo) => $errors->has($campo)
        ? new \Illuminate\Support\HtmlString('aria-invalid="true" aria-describedby="'.$campo.'-error"') : '';
    $tipoElegido = old('tipo_entrega_id', $pedido->tipo_entrega_id ?? $tiposEntrega->first()?->id);
    $direccionElegida = old('direccion_cliente_id', $pedido->direccion_cliente_id);
@endphp

<section class="mb-5 rounded-xl border border-linea bg-superficie p-4 shadow-superficie" aria-labelledby="datos-pedido">
<h2 id="datos-pedido" class="sr-only">Cliente y entrega</h2>
<div class="grid gap-x-4 gap-y-3 md:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_repeat(3,minmax(0,1fr))]">
    <div class="md:col-span-2 xl:col-span-1">
        @if ($venta?->cliente_id)
            <p class="etiqueta">Cliente</p>
            <p class="flex min-h-11 items-center font-medium">{{ $venta->nombreCliente() }}</p>
            <input type="hidden" name="cliente_id" value="{{ $venta->cliente_id }}">
        @else
            <label for="cliente_id" class="etiqueta">{{ $venta ? 'Quién recibe' : 'Cliente' }} <span class="text-red-600" aria-hidden="true">*</span></label>
            <x-buscador name="cliente_id" id="cliente_id" :url="route('buscar.clientes')" :elegido="app(\App\Queries\BuscadorQuery::class)->clientePorId(old('cliente_id', $pedido->cliente_id))" :error="$errors->first('cliente_id')" requerido
                        placeholder="Busque por nombre, DNI o RTN" />
            @can('usar', 'clientes.store')
                <button type="button" data-nuevo-cliente="cliente_id" class="enlace inline-flex min-h-8 items-center gap-1 text-sm"><x-icono nombre="mas" class="size-4!" /> Nuevo cliente</button>
            @endcan
        @endif
    </div>
    @unless ($venta)
        <div>
            <label for="metodo_pago_id" class="etiqueta">Pagará con <span class="text-red-600" aria-hidden="true">*</span></label>
            <select id="metodo_pago_id" name="metodo_pago_id" required class="campo" {{ $aria('metodo_pago_id') }}>
                @foreach ($metodos as $metodo)
                    <option value="{{ $metodo->id }}" @selected(old('metodo_pago_id', $pedido->metodo_pago_id) == $metodo->id)>{{ $metodo->nombre }}</option>
                @endforeach
            </select>
            @error('metodo_pago_id')<p id="metodo_pago_id-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
    @endunless
        <div>
            @if ($venta)
                {{-- La entrega de una venta siempre es a domicilio: si el cliente se lo lleva, no hace falta pedido. --}}
                <p class="etiqueta">Tipo de entrega</p>
                <p class="flex min-h-11 items-center font-medium">A domicilio</p>
                <input type="hidden" name="tipo_entrega_id" value="{{ $tiposEntrega->firstWhere('nombre', \App\Models\Pedido::DOMICILIO)?->id }}">
            @else
                <label for="tipo_entrega_id" class="etiqueta">Tipo de entrega <span class="text-red-600" aria-hidden="true">*</span></label>
                <select id="tipo_entrega_id" name="tipo_entrega_id" required class="campo" {{ $aria('tipo_entrega_id') }}>
                    @foreach ($tiposEntrega as $tipo)
                        <option value="{{ $tipo->id }}" @selected($tipoElegido == $tipo->id)>{{ $tipo->nombre }}</option>
                    @endforeach
                </select>
            @endif
            @error('tipo_entrega_id')<p id="tipo_entrega_id-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="fecha_entrega_estimada" class="etiqueta">Entrega estimada <span class="text-red-600" aria-hidden="true">*</span></label>
            <input id="fecha_entrega_estimada" name="fecha_entrega_estimada" type="datetime-local" required min="{{ now()->format('Y-m-d\TH:i') }}"
                   value="{{ old('fecha_entrega_estimada', $pedido->fecha_entrega_estimada?->format('Y-m-d\TH:i') ?? ($pedido->exists ? null : now()->addHours(2)->startOfHour()->format('Y-m-d\TH:i'))) }}" class="campo" {{ $aria('fecha_entrega_estimada') }}>
            @error('fecha_entrega_estimada')<p id="fecha_entrega_estimada-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
        <div data-solo-domicilio>
            <label for="costo_envio" class="etiqueta">Costo de envío (L)</label>
            <input id="costo_envio" name="costo_envio" type="text" inputmode="decimal" data-numero placeholder="0.00"
                   value="{{ old('costo_envio', $pedido->costo_envio) }}" class="campo text-right" {{ $aria('costo_envio') }}>
            @error('costo_envio')<p id="costo_envio-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
        <div data-solo-domicilio class="md:col-span-2">
            <label for="direccion_cliente_id" class="etiqueta">Dirección de entrega <span class="text-red-600" aria-hidden="true">*</span></label>
            @php
                $clienteElegido = $venta?->cliente_id ?? old('cliente_id', $pedido->cliente_id);
                $direcciones = app(\App\Queries\BuscadorQuery::class)->direcciones(is_numeric($clienteElegido) ? (int) $clienteElegido : null);
            @endphp
            <div class="flex flex-wrap gap-2">
                <select id="direccion_cliente_id" name="direccion_cliente_id" class="campo min-w-0 flex-1" data-url="{{ route('buscar.direcciones') }}" {{ $aria('direccion_cliente_id') }}>
                    <option value="">{{ $clienteElegido ? '— Seleccione —' : 'Primero elija el cliente' }}</option>
                    @foreach ($direcciones as $direccion)
                        <option value="{{ $direccion['id'] }}" @selected($direccionElegida == $direccion['id'])>{{ $direccion['texto'] }}</option>
                    @endforeach
                </select>
                @can('usar', 'direcciones.store')
                    <button type="button" data-nueva-direccion class="btn btn-secundario" @disabled(! $clienteElegido)><x-icono nombre="mas" /> Nueva dirección</button>
                @endcan
            </div>
            @error('direccion_cliente_id')<p id="direccion_cliente_id-error" class="campo-error">{{ $message }}</p>@enderror
            <p data-sin-direcciones class="mt-1 text-sm text-amber-700 @if (! $clienteElegido || count($direcciones)) hidden @endif" aria-live="polite">
                Este cliente no tiene direcciones registradas: agregue una con «Nueva dirección».
            </p>
        </div>
    <div class="md:col-span-2 xl:col-span-1">
        <label for="observacion" class="etiqueta">Observación</label>
        <textarea id="observacion" name="observacion" rows="1" maxlength="2000" class="campo min-h-11" {{ $aria('observacion') }}>{{ old('observacion', $pedido->observacion) }}</textarea>
        @error('observacion')<p id="observacion-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
</div>
</section>

<x-espacio-comercial :titulo="$venta ? 'Productos de esta entrega' : 'Productos del pedido'">
    @unless ($venta)
        <x-slot:catalogo>@include('ventas._catalogo', ['destino' => 'pedido'])</x-slot:catalogo>
    @endunless

    @if ($venta)
        @error('detalles')<p class="mb-2 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
        @php
            $enPedido = $pedido->exists ? $pedido->detalles->pluck('cantidad', 'producto_id') : null;
        @endphp
        <p class="mb-3 text-sm text-tinta-suave">Ya están pagados. Indique cuánto va en esta entrega y deje en 0 lo que se entregará después.</p>
        <div class="space-y-3">
            @foreach ($venta->detalles->whereIn('producto_id', $pendientes->keys()) as $linea)
                @php
                    $i = $linea->producto_id;
                @endphp
                <div class="grid items-center gap-1 sm:grid-cols-[1fr_10rem] sm:gap-3">
                    <label for="detalles-{{ $i }}-cantidad">
                        <span class="font-mono text-sm">{{ $linea->producto?->codigo }}</span> · {{ $linea->producto?->nombre }}
                        <span class="text-sm text-tinta-suave">(por entregar: {{ $pendientes[$i] }} {{ $linea->producto?->unidadMedida?->abreviatura }})</span>
                    </label>
                    <div>
                        <input type="hidden" name="detalles[{{ $i }}][producto_id]" value="{{ $i }}">
                        <input id="detalles-{{ $i }}-cantidad" name="detalles[{{ $i }}][cantidad]" type="text" inputmode="decimal" data-numero
                               data-desde="0" data-hasta="{{ $pendientes[$i] }}" data-aviso-hasta="Solo faltan por entregar {{ $pendientes[$i] }}; no puede llevar más de lo pagado."
                               value="{{ old("detalles.$i.cantidad", $enPedido ? (float) ($enPedido[$i] ?? 0) : $pendientes[$i]) }}" class="campo text-right"
                               @error("detalles.$i.cantidad") aria-invalid="true" aria-describedby="detalles-{{ $i }}-error" @enderror>
                        @error("detalles.$i.cantidad")<p id="detalles-{{ $i }}-error" class="campo-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            @endforeach
        </div>
    @else
        @php
            // Una fila vacía al final para seguir agregando (las vacías se ignoran).
            // Se conservan los índices del formulario para que cada error salga en su fila.
            $filas = old('detalles', $pedido->detalles->map->only(['producto_id', 'cantidad'])->values()->all());
            $filas = is_array($filas) ? $filas : [];
            $filas[] = [];
            // Al editar, los productos que ya estaban muestran (y conservan) el precio pactado.
            $elegidos = app(\App\Queries\BuscadorQuery::class)->productosDeLineas($filas, $pedido->detalles->pluck('precio_unitario', 'producto_id'));
        @endphp
        @include('ventas._lineas', ['fila' => 'ventas._linea'])
        <p class="mt-2 text-xs text-tinta-suave">Se usa el precio de venta vigente más ISV. Las filas sin producto ni cantidad se ignoran.</p>
    @endif

    <x-slot:pie>
        @unless ($venta)
            <x-resumen-documento :isv="$isv" etiqueta-total="Total de productos">
                <x-slot:extra>
                    <div class="flex justify-between gap-4 pt-1 text-tinta-suave" data-solo-domicilio>
                        <dt>Envío (se cobra aparte)</dt><dd class="font-mono" data-envio-resumen>L 0.00</dd>
                    </div>
                </x-slot:extra>
            </x-resumen-documento>
        @else
            <p class="text-sm text-tinta-suave">Los productos ya están pagados; el envío se cobra aparte.</p>
        @endunless
        <div class="mt-4 flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primario flex-1">{{ $boton }}</button>
            <a href="{{ $cancelar }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </x-slot:pie>
</x-espacio-comercial>



@include('clientes._dialogo')
@include('direcciones._dialogo')
