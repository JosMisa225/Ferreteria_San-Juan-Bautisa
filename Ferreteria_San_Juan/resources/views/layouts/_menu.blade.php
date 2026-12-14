{{--
    Menú principal: Inicio y los módulos (app/Support/Modulos.php), sin numerar. Las demás partes de un módulo
    (Marcas, Kardex, Rutas, Proveedores…) se despliegan debajo de él: abiertas en el módulo actual y, en los
    demás, con la flecha (resources/js/menu-lateral.js). Dentro del módulo siguen también como pestañas
    (layouts/_pestanas). Se usa en el lateral y en el celular; con el lateral contraído solo queda el icono
    y el nombre pasa a ser texto para lectores de pantalla y a mostrarse al pasar el cursor.
--}}
@php
    $modulos = \App\Support\Modulos::visibles(auth()->user());
    $lugar ??= 'menu'; // el menú se dibuja dos veces (lateral y celular): ids distintos en cada una
@endphp

<nav aria-label="Principal">
    <ul class="space-y-0.5">
        <li>
            <a href="{{ route('dashboard') }}" class="menu-enlace" title="Inicio" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                <x-icono nombre="inicio" /> <span class="compacto:lg:sr-only">Inicio</span>
            </a>
        </li>
        @foreach ($modulos as $i => $modulo)
            @php
                [$principal, $partes] = [$modulo['pestanas'][0], array_slice($modulo['pestanas'], 1)];
                $activo = collect($modulo['pestanas'])->contains(fn ($p) => \App\Support\Modulos::esActual($p[0]));
                // «page» si es la página del módulo; «true» si se está en una de sus partes.
                $actual = \App\Support\Modulos::esActual($principal[0]) ? 'page' : ($activo ? 'true' : null);
                $idPartes = "menu-{$lugar}-partes-{$i}";
            @endphp
            <li>
                <div class="flex items-center gap-1">
                    <a href="{{ route($principal[0].'.index') }}" class="menu-enlace flex-1" title="{{ $modulo['nombre'] }}" @if ($actual) aria-current="{{ $actual }}" @endif>
                        <x-icono :nombre="$modulo['icono']" />
                        <span class="flex-1 truncate compacto:lg:sr-only">{{ $modulo['nombre'] }}</span>
                    </a>
                    @if ($partes)
                        {{-- Sin JavaScript no hace falta: las partes siguen como pestañas dentro del módulo. --}}
                        <button type="button" data-menu-partes="{{ $idPartes }}" data-modulo="{{ $modulo['nombre'] }}" hidden aria-controls="{{ $idPartes }}" aria-expanded="{{ $activo ? 'true' : 'false' }}"
                                aria-label="{{ $activo ? 'Ocultar' : 'Mostrar' }} las partes de {{ $modulo['nombre'] }}" title="{{ $modulo['nombre'] }}: más opciones"
                                class="menu-flecha group compacto:lg:hidden">
                            <x-icono nombre="chevron-abajo" class="size-4 transition-transform duration-200 group-aria-expanded:rotate-180 motion-reduce:transition-none" />
                        </button>
                    @endif
                </div>
                @if ($partes)
                    <ul id="{{ $idPartes }}" class="menu-partes compacto:lg:hidden" @unless ($activo) hidden @endunless>
                        @foreach ($partes as [$prefijo, $texto, $icono])
                            <li>
                                <a href="{{ route($prefijo.'.index') }}" class="menu-parte" @if (\App\Support\Modulos::esActual($prefijo)) aria-current="page" @endif>
                                    <x-icono :nombre="$icono" class="size-4 shrink-0" /> <span class="truncate">{{ $texto }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
