{{-- Pestañas del módulo actual: sus catálogos y paneles relacionados (app/Support/Modulos.php). --}}
@php($modulo = auth()->check() ? \App\Support\Modulos::actual(auth()->user()) : null)
@if ($modulo && count($modulo['pestanas']) > 1)
    <nav aria-label="Secciones de {{ $modulo['nombre'] }}" class="mb-6">
        <p class="mb-2 text-xs font-semibold tracking-[0.18em] text-marca uppercase">Módulo {{ $modulo['numero'] }} · {{ $modulo['nombre'] }}</p>
        <ul class="pestanas">
            @foreach ($modulo['pestanas'] as [$prefijo, $texto, $icono])
                <li>
                    <a href="{{ route($prefijo.'.index') }}" class="pestana" @if (\App\Support\Modulos::esActual($prefijo)) aria-current="page" @endif>
                        <x-icono :nombre="$icono" class="size-4 shrink-0" /> {{ $texto }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
