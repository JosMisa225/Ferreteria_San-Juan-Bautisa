@extends('layouts.app')

@section('title', 'CAI '.$cai->codigo)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">CAI <span class="font-mono text-lg">{{ $cai->codigo }}</span></h1>
            <p class="mt-1 flex items-center gap-2">
                @include('cai._situacion', ['cai' => $cai])
                @if ($aviso = $cai->aviso())
                    <span class="text-sm text-amber-700">{{ $aviso }}</span>
                @endif
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('cai.edit', $cai->id) }}" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Editar</a>
            @if ($cai->situacion() === 'Inactivo')
                <form method="POST" action="{{ route('cai.activar', $cai->id) }}"
                      onsubmit="return confirm('¿Activar este CAI? El CAI activo actual se desactivará.')">
                    @csrf
                    <button type="submit" class="rounded border border-green-300 px-4 py-2 text-green-700 hover:bg-green-50">Activar</button>
                </form>
            @endif
            @unless ($cai->tieneFacturas())
                <form method="POST" action="{{ route('cai.destroy', $cai->id) }}"
                      onsubmit="return confirm('¿Enviar este CAI a la papelera?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded border border-red-300 px-4 py-2 text-red-700 hover:bg-red-50">Eliminar</button>
                </form>
            @endunless
        </div>
    </div>

    @foreach (['cai', 'activo'] as $clave)
        @error($clave)
            <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-red-800" role="alert">{{ $message }}</div>
        @enderror
    @endforeach

    <dl class="grid gap-x-6 gap-y-3 rounded bg-white p-6 shadow sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            'Establecimiento-punto-tipo' => $cai->establecimiento.'-'.$cai->punto_emision.'-'.$cai->tipo_documento,
            'Rango autorizado' => number_format($cai->rango_inicial).' a '.number_format($cai->rango_final),
            'Fecha límite de emisión' => $cai->fecha_limite_emision?->format('d/m/Y'),
            'Usados / disponibles' => number_format($cai->usados()).' / '.number_format($cai->disponibles()),
            'Último número emitido' => $cai->ultimoCorrelativo() ? $cai->numero($cai->ultimoCorrelativo()) : '—',
            'Siguiente número' => $cai->disponibles() > 0 ? $cai->numero(($cai->ultimoCorrelativo() ?? $cai->rango_inicial - 1) + 1) : '— (agotado)',
            'Registrado' => $cai->created_at?->format('d/m/Y H:i').' por usuario #'.$cai->created_by,
            'Última edición' => $cai->updated_by ? $cai->updated_at?->format('d/m/Y H:i').' por usuario #'.$cai->updated_by : '—',
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-gray-500">{{ $etiqueta }}</dt>
                <dd class="font-medium {{ str_contains($etiqueta, 'número') || str_contains($etiqueta, 'punto') ? 'font-mono' : '' }}">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="mt-6 rounded bg-white p-6 shadow">
        <h2 class="mb-2 text-lg font-medium">Últimas facturas</h2>
        @if ($facturas->isEmpty())
            <p class="text-sm text-gray-500">Este CAI todavía no tiene facturas.</p>
        @else
            <ul class="divide-y divide-gray-100 text-sm">
                @foreach ($facturas as $factura)
                    <li class="flex justify-between py-2">
                        <span class="font-mono">{{ $cai->numero($factura->correlativo) }}</span>
                        <span>{{ $factura->fecha_emision?->format('d/m/Y H:i') }}</span>
                        @if ($factura->venta)
                            <a href="{{ route('ventas.show', $factura->venta_id) }}" class="text-blue-700 hover:underline">Venta #{{ $factura->venta_id }}</a>
                        @else
                            <span class="text-gray-400">Venta #{{ $factura->venta_id }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <a href="{{ route('cai.index') }}" class="mt-6 inline-block text-blue-700 hover:underline">← Volver al listado</a>
@endsection
