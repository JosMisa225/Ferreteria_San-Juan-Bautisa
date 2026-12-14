<x-seccion titulo="Datos de la unidad" icono="balanza" descripcion="Cómo se mide y se abrevia en documentos.">
<div class="grid max-w-2xl gap-4 sm:grid-cols-[1fr_12rem]">
    <div>
        <label for="nombre" class="etiqueta">Nombre <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="nombre" name="nombre" type="text" maxlength="50" required autofocus autocomplete="off"
               value="{{ old('nombre', $unidad->nombre) }}" placeholder="Ej. Galón, Metro cúbico" class="campo"
               @error('nombre') aria-invalid="true" aria-describedby="nombre-error" @enderror>
        @error('nombre')<p id="nombre-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="abreviatura" class="etiqueta">Abreviatura <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="abreviatura" name="abreviatura" type="text" maxlength="10" required autocomplete="off"
               value="{{ old('abreviatura', $unidad->abreviatura) }}" placeholder="Ej. gal, m³" class="campo font-mono"
               aria-describedby="abreviatura-ayuda" @error('abreviatura') aria-invalid="true" @enderror>
        @error('abreviatura')<p class="campo-error">{{ $message }}</p>@enderror
    </div>
    <p id="abreviatura-ayuda" class="text-sm text-tinta-suave sm:col-span-2">
        La abreviatura acompaña a las cantidades en el inventario, las facturas y las cotizaciones (ej. 3 gal).
    </p>
</div>
</x-seccion>
