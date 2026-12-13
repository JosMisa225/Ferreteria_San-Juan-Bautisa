{{--
    Ruta de navegación (breadcrumbs): Inicio › módulo › pestaña › página. Se arma sola con
    app/Support/Modulos.php y el título de la página (@section('title')); el último paso es la página actual.
--}}
@use('App\Support\Modulos')
@php
    $modulo = Modulos::actual(auth()->user());
    $titulo = trim($__env->yieldContent('title'));
    $pasos = [['Inicio', route('dashboard')]];
    if ($modulo) {
        $pasos[] = [$modulo['nombre'], route($modulo['pestanas'][0][0].'.index')];
        $pestana = collect($modulo['pestanas'])->first(fn ($p) => Modulos::esActual($p[0]));
        if ($pestana && $pestana[0] !== $modulo['pestanas'][0][0]) {
            $pasos[] = [$pestana[1], route($pestana[0].'.index')];
        }
        if (! request()->routeIs('*.index') && $titulo !== '') {
            $pasos[] = [$titulo, null];
        }
    } elseif (! request()->routeIs('dashboard') && $titulo !== '') {
        $pasos[] = [$titulo, null];
    }
@endphp
<nav aria-label="Ruta de navegación" class="min-w-0">
    <ol class="flex flex-wrap items-center gap-x-1.5 gap-y-1 text-sm text-tinta-suave">
        @foreach ($pasos as [$texto, $enlace])
            <li class="flex min-w-0 items-center gap-1.5">
                @unless ($loop->first)
                    <x-icono nombre="chevron-derecha" class="size-3.5 text-slate-400" />
                @endunless
                @if ($loop->last)
                    <span aria-current="page" class="truncate font-medium text-tinta">{{ $texto }}</span>
                @else
                    <a href="{{ $enlace }}" class="truncate rounded hover:text-marca hover:underline">{{ $texto }}</a>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
