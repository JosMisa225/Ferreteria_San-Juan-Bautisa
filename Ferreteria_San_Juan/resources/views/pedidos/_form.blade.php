{{-- Campos del pedido (crear y editar). Con $venta, entrega productos ya pagados en el mostrador. --}}
@php
    $aria = fn ($campo) => $errors->has($campo)
        ? new \Illuminate\Support\HtmlString('aria-invalid="true" aria-describedby="'.$campo.'-error"') : '';
    $tipoElegido = old('tipo_entrega_id', $pedido->tipo_entrega_id ?? $tiposEntrega->first()?->id);
    $direccionElegida = old('direccion_cliente_id', $pedido->direccion_cliente_id);
@endphp

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="sm:col-span-2">
        @if ($venta?->cliente_id)
            <p class="etiqueta">Cliente</p>
            <p class="flex min-h-11 items-center font-medium">{{ $venta->nombreCliente() }}</p>
            <input type="hidden" name="cliente_id" value="{{ $venta->cliente_id }}">
        @else
            <label for="cliente_id" class="etiqueta">{{ $venta ? 'Quién recibe' : 'Cliente' }} <span class="text-red-600" aria-hidden="true">*</span></label>
            <x-buscador name="cliente_id" id="cliente_id" :url="route('buscar.clientes')" :elegido="app(\App\Queries\BuscadorQuery::class)->clientePorId(old('cliente_id', $pedido->cliente_id))" :error="$errors->first('cliente_id')" requerido
                        placeholder="Busque por nombre, DNI o RTN" />
            @can('usar', 'clientes.store')
                <button type="button" data-nuevo-cliente="cliente_id" class="enlace mt-1 inline-flex min-h-11 items-center gap-1 text-sm"><x-icono nombre="mas" class="size-4!" /> Nuevo cliente</button>
            @endcan
        @endif
    </div>
    @unless ($venta)
        <div>
            <label for="metodo_pago_id" class="etiqueta">Pagará con <span class="text-red-600" aria-hidden="true">*</span></label>
            <select id="metodo_pago_id" name="metodo_pago_id" required class="campo" {{ $aria('metodo_pago_id') }}>
                @foreach ($metodos as $metodo)
                    <option value="{{ $metodo->id }}" data-efectivo="{{ $metodo->esEfectivo() ? '1' : '0' }}" @selected(old('metodo_pago_id', $pedido->metodo_pago_id) == $metodo->id)>{{ $metodo->nombre }}</option>
                @endforeach
            </select>
            @error('metodo_pago_id')<p id="metodo_pago_id-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
        <div data-solo-efectivo>
            <label for="paga_con" class="etiqueta">Paga con (L)</label>
            <input id="paga_con" name="paga_con" type="number" inputmode="decimal" step="0.01" min="0.01" placeholder="Monto exacto"
                   value="{{ old('paga_con', $pedido->paga_con) }}" class="campo text-right font-mono"
                   aria-describedby="paga_con-ayuda @error('paga_con') paga_con-error @enderror" @error('paga_con') aria-invalid="true" @enderror>
            <p id="paga_con-ayuda" class="mt-1 text-sm text-tinta-suave">Para llevar el cambio. Opcional.</p>
            @error('paga_con')<p id="paga_con-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
    @endunless
</div>

<fieldset>
    <legend class="mb-2 text-lg font-medium">Entrega</legend>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div>
            @if ($venta)
                {{-- La entrega de una venta siempre es a domicilio: si el cliente se lo lleva, no hace falta pedido. --}}
                <p class="etiqueta">Tipo</p>
                <p class="flex min-h-11 items-center font-medium">A domicilio</p>
                <input type="hidden" name="tipo_entrega_id" value="{{ $tiposEntrega->firstWhere('nombre', \App\Models\Pedido::DOMICILIO)?->id }}">
            @else
                <label for="tipo_entrega_id" class="etiqueta">Tipo <span class="text-red-600" aria-hidden="true">*</span></label>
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
                   value="{{ old('fecha_entrega_estimada', $pedido->fecha_entrega_estimada?->format('Y-m-d\TH:i')) }}" class="campo" {{ $aria('fecha_entrega_estimada') }}>
            @error('fecha_entrega_estimada')<p id="fecha_entrega_estimada-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
        <div data-solo-domicilio>
            <label for="costo_envio" class="etiqueta">Costo de envío (L)</label>
            <input id="costo_envio" name="costo_envio" type="number" step="0.01" min="0" placeholder="0.00"
                   value="{{ old('costo_envio', $pedido->costo_envio) }}" class="campo text-right" {{ $aria('costo_envio') }}>
            @error('costo_envio')<p id="costo_envio-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
        <div data-solo-domicilio class="sm:col-span-2 lg:col-span-3">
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
    </div>
</fieldset>

<fieldset>
    <legend class="mb-2 text-lg font-medium">Productos</legend>
    @error('detalles')<p class="mb-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror

    @if ($venta)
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
                        <input id="detalles-{{ $i }}-cantidad" name="detalles[{{ $i }}][cantidad]" type="number" step="0.01" min="0" max="{{ $pendientes[$i] }}"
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
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="text-left text-tinta-suave">
                    <tr>
                        <th scope="col" class="pb-1">Producto</th>
                        <th scope="col" class="w-36 pb-1 pr-2 text-right">Cantidad</th>
                        <th scope="col" class="w-28 pb-1 pr-2 text-right">Precio (L)</th>
                        <th scope="col" class="w-32 pb-1 pr-2 text-right">Subtotal</th>
                        <th scope="col" class="w-16 pb-1"><span class="sr-only">Quitar</span></th>
                    </tr>
                </thead>
                <tbody data-cuerpo-lineas>
                    @foreach ($filas as $i => $linea)
                        @include('ventas._linea', ['i' => $i, 'linea' => $linea])
                    @endforeach
                </tbody>
                <tfoot class="font-mono">
                    <tr>
                        <td colspan="3" class="pt-3 text-right font-sans">Subtotal</td>
                        <td class="pt-3 text-right" data-total-subtotal>—</td><td></td>
                    </tr>
                    <tr>
                        <td colspan="3" class="text-right font-sans">ISV ({{ $isv * 100 }} %)</td>
                        <td class="text-right" data-total-impuesto>—</td><td></td>
                    </tr>
                    <tr>
                        <td colspan="3" class="text-right font-sans font-medium">Total de productos</td>
                        <td class="text-right text-lg font-semibold" data-total aria-live="polite">—</td><td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <template data-plantilla-linea>
            @include('ventas._linea', ['i' => '__INDICE__', 'linea' => []])
        </template>

        <button type="button" data-agregar-linea class="btn btn-secundario mt-2 hidden">+ Agregar producto</button>
        <p class="mt-1 text-sm text-tinta-suave">Se usa el precio de venta vigente más ISV; el envío se cobra aparte. Las filas sin producto ni cantidad se ignoran.</p>
    @endif
</fieldset>

<div>
    <label for="observacion" class="etiqueta">Observación</label>
    <textarea id="observacion" name="observacion" rows="2" maxlength="2000" class="campo" {{ $aria('observacion') }}>{{ old('observacion', $pedido->observacion) }}</textarea>
    @error('observacion')<p id="observacion-error" class="campo-error">{{ $message }}</p>@enderror
</div>

@include('clientes._dialogo')
@include('direcciones._dialogo')
