@extends('layouts.app')

@section('title', 'Método de pago '.$metodo->nombre)

@section('content')
    <x-ficha :titulo="$metodo->nombre" :icono="$metodo->esEfectivo() ? 'billete' : 'tarjeta'" :volver="route('metodos-pago.index')"
             :subtitulo="'Al cobrar pide: '.($metodo->esEfectivo() ? 'Con cuánto paga (da cambio)' : 'Número de referencia')">
        <x-slot:acciones>
            <a href="{{ route('metodos-pago.edit', $metodo->id) }}" class="btn btn-primario"><x-icono nombre="lapiz" class="size-4" /> Editar</a>
            @unless ($metodo->esEfectivo())
                <form method="POST" action="{{ route('metodos-pago.destroy', $metodo->id) }}"
                      onsubmit="return confirm('¿Enviar el método {{ $metodo->nombre }} a la papelera? Ya no aparecerá al cobrar.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-secundario text-red-700 hover:bg-red-50"><x-icono nombre="papelera" class="size-4" /> Eliminar</button>
                </form>
            @endunless
        </x-slot:acciones>
        <x-slot:cifras>
            <x-ficha-cifra etiqueta="Total cobrado" destacado mono>L {{ number_format($cobrado, 2) }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Ventas">{{ $metodo->ventas_count }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Pedidos">{{ $metodo->pedidos_count }}</x-ficha-cifra>
        </x-slot:cifras>
    </x-ficha>

    @error('metodo')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <x-ficha-seccion titulo="Últimas ventas con {{ mb_strtolower($metodo->nombre) }}" icono="venta" plano>
        @if ($ultimas->isEmpty())
            <p class="p-4 text-sm text-tinta-suave sm:px-5">Todavía no hay ventas con este método.</p>
        @else
            <ul class="divide-y divide-linea">
                @foreach ($ultimas as $venta)
                    <li>
                        <a href="{{ route('ventas.show', $venta->id) }}" class="flex min-h-11 flex-wrap items-center justify-between gap-x-3 px-4 py-2 hover:bg-superficie-2 sm:px-5">
                            <span><span class="font-mono text-sm font-medium">{{ $venta->factura?->numero() ?? 'Venta #'.$venta->id }}</span> <span class="text-sm text-tinta-suave">· {{ $venta->fecha->format('d/m/Y h:i a') }}</span></span>
                            <span class="font-mono text-sm {{ $venta->estaPagada() ? 'font-semibold' : 'text-tinta-suave line-through' }}">L {{ number_format((float) $venta->total, 2) }}@unless ($venta->estaPagada())<span class="sr-only"> (anulada)</span>@endunless</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ficha-seccion>

    <x-auditoria :modelo="$metodo" />
@endsection
