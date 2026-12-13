{{-- Factura en PDF descargable. Mismos datos que la hoja imprimible (FacturaQuery). --}}
@extends('pdf._documento', ['titulo' => 'Factura', 'numero' => $numero])
@php($lempiras = fn ($monto) => 'L '.number_format((float) $monto, 2))

@section('sello')
    @if ($anulada)<div class="sello">ANULADA</div>@endif
@endsection

@section('fechas')
    <div>{{ $fecha_emision->format('d/m/Y H:i') }}</div>
@endsection

@section('datos')
    <tr>
        <td><div class="suave">Cliente</div><div class="valor">{{ $cliente['nombre'] }}</div></td>
        <td><div class="suave">{{ $cliente['tipo_documento'] ?? 'RTN' }}</div><div class="valor">{{ $cliente['documento'] ?? '—' }}</div></td>
    </tr>
    <tr>
        <td><div class="suave">Pago</div><div class="valor">{{ $cobro }}</div></td>
        <td><div class="suave">Atendido por</div><div class="valor">{{ $vendedor ?? '—' }}</div></td>
    </tr>
@endsection

@section('totales')
    @foreach (['Importe exonerado' => 0, 'Importe exento' => 0, "Importe gravado $tasa_isv %" => $subtotal, "ISV $tasa_isv %" => $impuesto] as $etiqueta => $monto)
        <tr><td>{{ $etiqueta }}</td><td class="derecha">{{ $lempiras($monto) }}</td></tr>
    @endforeach
    <tr class="total-final"><td>Total a pagar</td><td class="derecha">{{ $lempiras($total) }}</td></tr>
@endsection

@section('pie')
    <div>CAI <span class="mono">{{ $cai['codigo'] }}</span></div>
    <div>Rango autorizado: <span class="mono">{{ $cai['rango_desde'] }}</span> a <span class="mono">{{ $cai['rango_hasta'] }}</span></div>
    <div>Fecha límite de emisión: {{ $cai['fecha_limite_emision']->format('d/m/Y') }}</div>
    <div class="suave" style="margin-top: 6px;">Original: cliente. Copia: obligado tributario emisor.</div>
    <div style="font-weight: bold;">La factura es beneficio de todos. ¡Exíjala!</div>
@endsection
