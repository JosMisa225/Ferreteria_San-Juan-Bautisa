{{--
    Menú principal: Inicio y los módulos (app/Support/Modulos.php), sin numerar. Sus catálogos aparecen como pestañas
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
        @foreach ($modulos as $modulo)
            @php($activo = collect($modulo['pestanas'])->contains(fn ($p) => \App\Support\Modulos::esActual($p[0])))
            <li>
                <a href="{{ route($modulo['pestanas'][0][0].'.index') }}" class="menu-enlace" @if ($activo) aria-current="page" @endif>
                    <x-icono :nombre="$modulo['icono']" />
                    <span class="flex-1">{{ $modulo['nombre'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>
