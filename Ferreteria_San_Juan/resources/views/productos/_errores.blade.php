{{-- Resumen arriba del formulario cuando el servidor rechazó los datos. --}}
@if ($errors->any())
    <div class="aviso-error flex items-start gap-2" role="alert">
        <x-icono nombre="alerta" class="mt-0.5 size-5" />
        <p>No se pudo guardar: revise {{ $errors->count() === 1 ? 'el campo marcado' : 'los '.$errors->count().' campos marcados' }} en rojo.</p>
    </div>
@endif
