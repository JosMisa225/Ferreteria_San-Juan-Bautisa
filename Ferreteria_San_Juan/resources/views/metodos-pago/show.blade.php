@extends('layouts.app')

@section('title', 'Método de pago '.$metodo->nombre)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-sm text-tinta-suave">Método de pago</p>
            <h1 class="titulo">{{ $metodo->nombre }}</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('metodos-pago.edit', $metodo->id) }}" class="btn btn-primario">Editar</a>
            @unless ($metodo->esEfectivo())
                <form method="POST" action="{{ route('metodos-pago.destroy', $metodo->id) }}"
                      onsubmit="return confirm('¿Enviar el método {{ $metodo->nombre }} a la papelera? Ya no aparecerá al cobrar.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-peligro">Eliminar</button>
                </form>
            @endunless
        </div>
    </div>

    @error('metodo')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <dl class="grid gap-x-6 gap-y-3 tarjeta sm:grid-cols-2 xl:grid-cols-5">
        @foreach ([
            'Al cobrar pide' => $metodo->esEfectivo() ? 'Con cuánto paga (da cambio)' : 'Número de referencia',
            'Ventas' => $metodo->ventas_count,
            'Total cobrado' => 'L '.number_format($cobrado, 2),
            'Pedidos' => $metodo->pedidos_count,
            'Registrado' => $metodo->registradoPor(),
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-tinta-suave">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="mt-6 tarjeta">
        <h2 class="mb-3 text-lg font-medium">Últimas ventas con {{ mb_strtolower($metodo->nombre) }}</h2>
        @forelse ($ultimas as $venta)
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-linea py-2 last:border-0">
                <a href="{{ route('ventas.show', $venta->id) }}" class="enlace">
                    <span class="font-mono text-sm">{{ $venta->factura?->numero() ?? 'Venta #'.$venta->id }}</span>
                    · {{ $venta->fecha->format('d/m/Y h:i a') }}
                </a>
                <span class="font-mono text-sm {{ $venta->estaPagada() ? '' : 'text-tinta-suave line-through' }}">L {{ number_format((float) $venta->total, 2) }}</span>
            </div>
        @empty
            <p class="text-tinta-suave">Todavía no hay ventas con este método.</p>
        @endforelse
    </section>

    <a href="{{ route('metodos-pago.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
