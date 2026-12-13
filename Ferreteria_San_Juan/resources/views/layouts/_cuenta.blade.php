{{-- Usuario con sesión y botón para salir. --}}
@php
    $cuenta = auth()->user()->loadMissing('rol', 'empleado.persona');
    $nombre = $cuenta->empleado?->persona?->nombreCompleto() ?: $cuenta->name;
    $iniciales = collect(preg_split('/\s+/', $nombre))->filter()->take(2)
        ->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1)))->join('');
@endphp
<div class="shrink-0 border-t border-white/10 p-3">
    <div class="rounded-xl bg-white/5 p-3 ring-1 ring-white/10">
        <div class="flex items-center gap-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-marca-viva text-sm font-semibold text-white ring-2 ring-white/15" aria-hidden="true">{{ $iniciales }}</span>
            <div class="min-w-0">
                <p class="line-clamp-2 leading-tight font-medium text-white" title="{{ $nombre }}">{{ $nombre }}</p>
                <p class="truncate text-xs text-slate-400">{{ '@'.$cuenta->name }}</p>
            </div>
        </div>
        @if ($cuenta->rol)
            <p class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-marca-viva/15 px-2.5 py-1 text-xs font-medium text-orange-200 ring-1 ring-marca-viva/30">
                <x-icono nombre="escudo" class="size-3.5" /> {{ $cuenta->rol->nombre }}
            </p>
        @endif
        <form method="POST" action="{{ route('logout') }}" class="mt-3">
            @csrf
            <button type="submit"
                    class="flex min-h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-white/15 px-3 text-sm font-medium text-slate-100 transition-colors duration-200 hover:border-red-400/50 hover:bg-red-500/15 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-marca-viva">
                <x-icono nombre="salir" class="size-5" /> Cerrar sesión
            </button>
        </form>
    </div>
</div>
