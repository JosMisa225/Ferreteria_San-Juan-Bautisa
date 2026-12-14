@php
    // Proveedores elegidos: los que vuelven con error o los que ya la distribuyen.
    $idsProveedores = old('proveedores', $marca->exists ? $marca->proveedores->pluck('id')->all() : []);
    $proveedoresElegidos = \App\Models\Proveedor::with('empresa')->whereIn('id', array_filter((array) $idsProveedores))->get()
        ->sortBy('empresa.razon_social')->map(fn ($p) => ['id' => $p->id, 'texto' => $p->empresa?->razon_social])->values()->all();
@endphp
<x-seccion titulo="Datos de la marca" icono="etiqueta" descripcion="Así aparecerá en productos y búsquedas.">
<div class="max-w-md">
    <label for="nombre" class="etiqueta">Nombre <span class="text-red-600" aria-hidden="true">*</span></label>
    <input id="nombre" name="nombre" type="text" maxlength="100" required autofocus autocomplete="off"
           value="{{ old('nombre', $marca->nombre) }}" placeholder="Ej. Truper, Sherwin-Williams, 3M" class="campo"
           @error('nombre') aria-invalid="true" aria-describedby="nombre-error" @enderror>
    @error('nombre')<p id="nombre-error" class="campo-error">{{ $message }}</p>@enderror
</div>
</x-seccion>

<x-seccion titulo="¿Quién la distribuye?" icono="empresa" descripcion="Proveedores que la venden. Opcional; también se ve en la ficha de cada proveedor.">
    <label for="buscar-proveedor" class="etiqueta">Agregar proveedor</label>
    <x-seleccion-multiple name="proveedores" id="buscar-proveedor" :url="route('buscar.proveedores')" :elegidos="$proveedoresElegidos"
                          placeholder="Busque por razón social o RTN" vacio="Ningún proveedor elegido."
                          :error="$errors->first('proveedores') ?: $errors->first('proveedores.*')" />
</x-seccion>
