{{--
    Aviso para reutilizar una persona o empresa ya registrada (DNI o RTN).
    Aparece cuando el servidor responde con error en confirmar_{campo};
    si ya se confirmó y hubo otro error, la confirmación se conserva.
--}}
@props(['campo', 'etiqueta' => 'Sí, es la misma persona'])
@php($nombre = "confirmar_$campo")

@error($nombre)
    <div {{ $attributes->merge(['class' => 'rounded border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900']) }} role="alert">
        <p>{{ $message }}</p>
        <label class="mt-2 flex min-h-11 items-center gap-2 font-medium">
            <input type="checkbox" name="{{ $nombre }}" value="{{ old($campo) }}">
            {{ $etiqueta }}
        </label>
    </div>
@enderror
@if (old($nombre) && old($nombre) === old($campo) && ! $errors->has($nombre))
    <input type="hidden" name="{{ $nombre }}" value="{{ old($nombre) }}">
    <p {{ $attributes->merge(['class' => 'text-sm text-tinta-suave']) }}>Se usarán los datos ya registrados con el {{ strtoupper($campo) }} {{ old($nombre) }}.</p>
@endif
