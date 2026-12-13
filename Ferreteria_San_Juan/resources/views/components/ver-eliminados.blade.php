{{-- Cambia el listado entre los registros activos y los eliminados (papelera). Va dentro del formulario de búsqueda. --}}
@props(['filtros'])
@php($eliminados = ($filtros['ver'] ?? null) === 'eliminados')

@if ($eliminados)
    <input type="hidden" name="ver" value="eliminados">
@endif
<a href="{{ request()->fullUrlWithQuery(['ver' => $eliminados ? null : 'eliminados', 'page' => null]) }}"
   class="btn btn-secundario sm:ml-auto">{{ $eliminados ? 'Volver a los activos' : 'Ver eliminados' }}</a>
@if ($eliminados)
    <p class="basis-full text-sm text-tinta-suave">Está viendo los registros eliminados. Puede restaurarlos si los necesita.</p>
@endif
