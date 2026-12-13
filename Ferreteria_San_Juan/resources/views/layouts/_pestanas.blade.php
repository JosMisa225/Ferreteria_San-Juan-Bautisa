{{-- Pestañas del módulo actual: sus catálogos y paneles relacionados (app/Support/Modulos.php). --}}
@php($modulo = auth()->check() ? \App\Support\Modulos::actual(auth()->user()) : null)
@if ($modulo && count($modulo['pestanas']) > 1)
    <nav aria-label="Secciones de {{ $modulo['nombre'] }}" class="no-imprimir mb-6 border-b border-linea">
        <ul class="pestanas">
            @foreach ($modulo['pestanas'] as [$prefijo, $texto, $icono])
                <li>
                    <a href="{{ route($prefijo.'.index') }}" class="pestana" @if (\App\Support\Modulos::esActual($prefijo)) aria-current="page" @endif>
                        <x-icono :nombre="$icono" class="size-4" /> {{ $texto }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
