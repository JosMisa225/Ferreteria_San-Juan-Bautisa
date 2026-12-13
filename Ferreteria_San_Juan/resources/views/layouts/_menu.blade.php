{{--
    Menú principal: solo los módulos, numerados como en el planteamiento del
    proyecto (app/Support/Modulos.php). Sus catálogos aparecen como pestañas
    dentro del módulo (layouts/_pestanas). Se usa en el lateral y en el celular.
--}}
@php($modulos = \App\Support\Modulos::visibles(auth()->user()))

<nav aria-label="Principal">
    <ul class="space-y-1">
        <li>
            <a href="{{ route('dashboard') }}" class="menu-enlace" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                <x-icono nombre="inicio" /> Inicio
            </a>
        </li>
    </ul>
    <p class="mt-5 mb-2 px-3 text-xs font-semibold tracking-[0.18em] text-slate-400 uppercase">Módulos</p>
    <ul class="space-y-1">
        @foreach ($modulos as $modulo)
            @php($activo = collect($modulo['pestanas'])->contains(fn ($p) => \App\Support\Modulos::esActual($p[0])))
            <li>
                <a href="{{ route($modulo['pestanas'][0][0].'.index') }}" class="menu-enlace" @if ($activo) aria-current="page" @endif>
                    <span class="menu-numero" aria-hidden="true">{{ $modulo['numero'] }}</span>
                    <x-icono :nombre="$modulo['icono']" />
                    <span class="flex-1">{{ $modulo['nombre'] }}</span>
                    @if (count($modulo['pestanas']) > 1)
                        <span class="text-xs text-slate-400" aria-hidden="true">{{ count($modulo['pestanas']) }}</span>
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
</nav>
