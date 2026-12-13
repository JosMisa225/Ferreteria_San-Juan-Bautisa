{{--
    Base de los PDF descargables (dompdf). dompdf no entiende Tailwind ni
    flexbox: aquí se usan tablas y CSS en línea con los colores del logo.
    Recibe: $titulo, $numero, $emisor y las secciones 'datos', 'lineas', 'totales', 'pie'.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }} {{ $numero }}</title>
    <style>
        @page { margin: 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0b2545; }
        .franja { height: 5px; background: #f7770f; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        .encabezado td { vertical-align: top; }
        .empresa { font-size: 15px; font-weight: bold; }
        .titulo { font-size: 15px; font-weight: bold; text-align: right; color: #c2410c; }
        .derecha { text-align: right; }
        .suave { color: #475569; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .linea-gruesa { border-bottom: 2px solid #0b2545; padding-bottom: 10px; }
        .datos td { padding: 8px 8px 0 0; vertical-align: top; width: 50%; }
        .datos .valor { font-weight: bold; }
        .productos { margin-top: 14px; }
        .productos th.derecha { text-align: right; }
        .productos th { text-align: left; border-top: 1px solid #0b2545; border-bottom: 1px solid #0b2545; padding: 5px 6px 5px 0; }
        .productos td { border-bottom: 1px solid #cbd5e1; padding: 5px 6px 5px 0; vertical-align: top; }
        .totales td { padding: 2px 0; }
        .total-final td { border-top: 1px solid #0b2545; padding-top: 5px; font-size: 13px; font-weight: bold; }
        .pie { margin-top: 18px; border-top: 1px solid #cbd5e1; padding-top: 8px; }
        .sello { border: 3px solid #b91c1c; color: #b91c1c; text-align: center; font-size: 20px; font-weight: bold; letter-spacing: 4px; padding: 4px; margin-bottom: 12px; }
    </style>
</head>
<body>
    <div class="franja"></div>
    @yield('sello')
    <table class="encabezado linea-gruesa">
        <tr>
            <td>
                <div class="empresa">{{ $emisor['nombre'] }}</div>
                @if ($emisor['rtn'])<div>RTN {{ $emisor['rtn'] }}</div>@endif
                @if ($emisor['direccion'])<div>{{ $emisor['direccion'] }}</div>@endif
                @if ($emisor['telefono'] || $emisor['correo'])
                    <div>{{ implode(' · ', array_filter([$emisor['telefono'] ? 'Tel. '.$emisor['telefono'] : null, $emisor['correo']])) }}</div>
                @endif
            </td>
            <td class="derecha">
                <div class="titulo">{{ $titulo }}</div>
                <div class="mono" style="font-size: 12px;">{{ $numero }}</div>
                @yield('fechas')
            </td>
        </tr>
    </table>

    <table class="datos">@yield('datos')</table>

    <table class="productos">
        <thead>
            <tr>
                <th>Código</th><th>Producto</th><th class="derecha">Cantidad</th><th class="derecha">Precio</th><th class="derecha">Importe</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lineas as $linea)
                <tr>
                    <td class="mono">{{ $linea['codigo'] }}</td>
                    <td>{{ $linea['producto'] }}</td>
                    <td class="derecha">{{ (float) $linea['cantidad'] }} {{ $linea['unidad'] }}</td>
                    <td class="derecha">{{ number_format((float) $linea['precio_unitario'], 2) }}</td>
                    <td class="derecha">{{ number_format((float) $linea['subtotal'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="margin-top: 12px;">
        <tr>
            <td style="width: 55%; vertical-align: top; padding-right: 16px;">
                <div class="suave">Total en letras</div>
                <div style="font-weight: bold;">{{ $total_en_letras }}</div>
            </td>
            <td style="vertical-align: top;">
                <table class="totales">@yield('totales')</table>
            </td>
        </tr>
    </table>

    <div class="pie">@yield('pie')</div>
</body>
</html>
