{{--
    Perfil compacto: el avatar abre un menú con el nombre, el rol y «Cerrar sesión».
    $oscuro: true en la barra azul del celular. <details> funciona sin JavaScript;
    resources/js/menu-lateral.js lo cierra al hacer clic fuera o con Escape.
--}}
@php
    $cuenta = auth()->user()->loadMissing('rol', 'empleado.persona');
    $nombre = $cuenta->empleado?->persona?->nombreCompleto() ?: $cuenta->name;
    $iniciales = collect(preg_split('/\s+/', $nombre))->filter()->take(2)
        ->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1)))->join('');
@endphp
<details class="relative" data-desplegable>
    <summary @class([
        'flex min-h-11 list-none items-center gap-2.5 rounded-lg px-1.5 transition-colors duration-150',
        'hover:bg-white/10' => $oscuro,
        'hover:bg-slate-100' => ! $oscuro,
    ]) aria-label="Cuenta de {{ $nombre }}">
        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-marca-viva text-xs font-semibold text-white" aria-hidden="true">{{ $iniciales }}</span>
        @unless ($oscuro)
            <span class="hidden text-left leading-tight xl:block">
                <span class="block max-w-44 truncate text-sm font-medium text-tinta">{{ $nombre }}</span>
                <span class="block text-xs text-tinta-suave">{{ $cuenta->rol?->nombre }}</span>
            </span>
            <x-icono nombre="chevron-abajo" class="size-4 text-tinta-suave" />
        @endunless
    </summary>
    <div class="desplegable">
        <div class="flex items-center gap-3 px-2.5 py-2">
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-marca-viva text-sm font-semibold text-white" aria-hidden="true">{{ $iniciales }}</span>
            <div class="min-w-0">
                <p class="line-clamp-2 text-sm leading-tight font-semibold" title="{{ $nombre }}">{{ $nombre }}</p>
                <p class="truncate text-xs text-tinta-suave">{{ '@'.$cuenta->name }}</p>
            </div>
        </div>
        @if ($cuenta->rol)
            <p class="mx-2.5 mb-2 inline-flex items-center gap-1.5 rounded-md bg-marca-suave px-2 py-1 text-xs font-medium text-marca-oscura">
                <x-icono nombre="escudo" class="size-3.5" /> {{ $cuenta->rol->nombre }}
            </p>
        @endif
        <form method="POST" action="{{ route('logout') }}" class="border-t border-linea pt-1.5">
            @csrf
            <button type="submit" class="flex min-h-11 w-full items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium text-red-700 transition-colors duration-150 hover:bg-red-50 lg:min-h-10">
                <x-icono nombre="salir" /> Cerrar sesión
            </button>
        </form>
    </div>
</details>
