{{-- Hoja de factura: sin menú, para imprimir o guardar como PDF desde el navegador. --}}
@php
    $lempiras = fn ($monto) => 'L '.number_format((float) $monto, 2);
    $faltan = array_keys(array_filter([
        'RTN' => blank($emisor['rtn']), 'dirección' => blank($emisor['direccion']), 'teléfono' => blank($emisor['telefono']), 'correo' => blank($emisor['correo']),
    ]));
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- El navegador propone este título como nombre del PDF. --}}
    <title>Factura {{ $numero }}</title>
    @vite(['resources/css/app.css'])
    <style>@page { size: letter; margin: 14mm; }</style>
</head>
<body class="min-h-screen bg-fondo text-tinta print:min-h-0 print:bg-white">
    <div class="mx-auto max-w-4xl px-4 pt-6 print:hidden">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('ventas.show', $venta_id) }}" class="enlace inline-flex min-h-11 items-center">← Volver a la venta</a>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('ventas.factura-pdf', $venta_id) }}" class="btn btn-secundario">Descargar PDF</a>
                <button type="button" onclick="window.print()" class="btn btn-primario"><x-icono nombre="documento" /> Imprimir</button>
            </div>
        </div>
        @if ($faltan)
            <p class="aviso-atencion mt-3" role="status">Faltan datos de la ferretería en la factura: {{ implode(', ', $faltan) }}. Se configuran en el archivo .env (variables NEGOCIO_).</p>
        @endif
    </div>

    <main class="relative mx-auto my-6 max-w-4xl border border-slate-200 bg-white p-5 text-sm sm:p-10 print:m-0 print:max-w-none print:border-0 print:p-0">
        @if ($anulada)
            <p class="mb-6 border-4 border-red-700 py-2 text-center text-2xl font-semibold tracking-widest text-red-700">ANULADA</p>
        @endif

        <header class="flex flex-wrap items-start justify-between gap-x-8 gap-y-4 border-b-2 border-tinta pb-5">
            <div>
                <p class="text-xl font-semibold">{{ $emisor['nombre'] }}</p>
                @if ($emisor['rtn']) <p>RTN {{ $emisor['rtn'] }}</p> @endif
                @if ($emisor['direccion']) <p>{{ $emisor['direccion'] }}</p> @endif
                @if ($emisor['telefono'] || $emisor['correo'])
                    <p>{{ implode(' · ', array_filter([$emisor['telefono'] ? 'Tel. '.$emisor['telefono'] : null, $emisor['correo']])) }}</p>
                @endif
            </div>
            <div class="sm:text-right">
                <h1 class="text-xl font-semibold">Factura</h1>
                <p class="font-mono text-base">{{ $numero }}</p>
                <p>{{ $fecha_emision->format('d/m/Y H:i') }}</p>
            </div>
        </header>

        <dl class="grid gap-x-8 gap-y-3 py-5 sm:grid-cols-2 print:grid-cols-2">
            @foreach ([
                'Cliente' => $cliente['nombre'],
                ($cliente['tipo_documento'] ?? 'RTN') => $cliente['documento'] ?? '—',
                'Pago' => $cobro,
                'Atendido por' => $vendedor ?? '—',
            ] as $etiqueta => $valor)
                <div>
                    <dt class="text-tinta-suave">{{ $etiqueta }}</dt>
                    <dd class="font-medium break-words">{{ $valor }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="overflow-x-auto print:overflow-visible">
            <table class="w-full">
                <caption class="sr-only">Productos facturados</caption>
                <thead>
                    <tr class="border-y border-tinta text-left">
                        <th scope="col" class="py-2 pr-3 font-medium">Código</th>
                        <th scope="col" class="py-2 pr-3 font-medium">Producto</th>
                        <th scope="col" class="py-2 pr-3 text-right font-medium">Cantidad</th>
                        <th scope="col" class="py-2 pr-3 text-right font-medium">Precio</th>
                        <th scope="col" class="py-2 text-right font-medium">Importe</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lineas as $linea)
                        <tr class="break-inside-avoid border-b border-slate-200 align-top">
                            <td class="py-2 pr-3 font-mono whitespace-nowrap">{{ $linea['codigo'] }}</td>
                            <td class="py-2 pr-3">{{ $linea['producto'] }}</td>
                            <td class="py-2 pr-3 text-right whitespace-nowrap">{{ (float) $linea['cantidad'] }} {{ $linea['unidad'] }}</td>
                            <td class="py-2 pr-3 text-right whitespace-nowrap">{{ number_format((float) $linea['precio_unitario'], 2) }}</td>
                            <td class="py-2 text-right whitespace-nowrap">{{ number_format((float) $linea['subtotal'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-5 grid break-inside-avoid gap-6 sm:grid-cols-2 print:grid-cols-2">
            <div>
                <p class="text-tinta-suave">Total en letras</p>
                <p class="font-medium">{{ $total_en_letras }}</p>
            </div>
            <dl>
                @foreach ([
                    'Importe exonerado' => 0,
                    'Importe exento' => 0,
                    "Importe gravado $tasa_isv %" => $subtotal,
                    "ISV $tasa_isv %" => $impuesto,
                ] as $etiqueta => $monto)
                    <div class="flex justify-between gap-4 py-0.5"><dt>{{ $etiqueta }}</dt><dd class="whitespace-nowrap">{{ $lempiras($monto) }}</dd></div>
                @endforeach
                <div class="mt-1 flex justify-between gap-4 border-t border-tinta pt-2 text-lg font-semibold"><dt>Total a pagar</dt><dd class="whitespace-nowrap">{{ $lempiras($total) }}</dd></div>
            </dl>
        </div>

        <footer class="mt-8 break-inside-avoid border-t border-linea pt-4">
            <p>CAI <span class="font-mono break-all">{{ $cai['codigo'] }}</span></p>
            <p>Rango autorizado: <span class="font-mono">{{ $cai['rango_desde'] }}</span> a <span class="font-mono">{{ $cai['rango_hasta'] }}</span></p>
            <p>Fecha límite de emisión: {{ $cai['fecha_limite_emision']->format('d/m/Y') }}</p>
            <p class="mt-3 text-tinta-suave">Original: cliente. Copia: obligado tributario emisor.</p>
            <p class="font-medium">La factura es beneficio de todos. ¡Exíjala!</p>
        </footer>
    </main>
</body>
</html>
