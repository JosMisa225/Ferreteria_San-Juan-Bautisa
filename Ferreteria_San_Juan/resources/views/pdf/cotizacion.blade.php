{{-- Cotización en PDF descargable. Mismos datos que la hoja imprimible (CotizacionImpresaQuery). --}}
@extends('pdf._documento', ['titulo' => 'Cotización', 'numero' => $codigo])
@php($lempiras = fn ($monto) => 'L '.number_format((float) $monto, 2))

@section('fechas')
    <div>Fecha: {{ $fecha->format('d/m/Y') }}</div>
    <div style="font-weight: bold;">Válida hasta: {{ $fecha_vencimiento->format('d/m/Y') }}</div>
@endsection

@section('datos')
    <tr>
        <td><div class="suave">Cliente</div><div class="valor">{{ $cliente['nombre'] ?? '—' }}</div></td>
        <td><div class="suave">{{ $cliente['tipo_documento'] ?? 'Documento' }}</div><div class="valor">{{ $cliente['documento'] ?? '—' }}</div></td>
    </tr>
    <tr>
        <td><div class="suave">Atendido por</div><div class="valor">{{ $vendedor ?? '—' }}</div></td>
        <td></td>
    </tr>
@endsection

@section('totales')
    <tr><td>Subtotal</td><td class="derecha">{{ $lempiras($subtotal) }}</td></tr>
    <tr><td>ISV {{ $tasa_isv }} %</td><td class="derecha">{{ $lempiras($impuesto) }}</td></tr>
    <tr class="total-final"><td>Total</td><td class="derecha">{{ $lempiras($total) }}</td></tr>
@endsection

@section('pie')
    @if ($observacion)<div><span class="suave">Observación:</span> {{ $observacion }}</div>@endif
    <div>Precios en lempiras, sujetos a existencia hasta la fecha de validez.</div>
    <div class="suave">Este documento no es una factura.</div>
@endsection
