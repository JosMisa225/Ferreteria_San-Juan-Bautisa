<x-seccion titulo="Datos de la marca" icono="etiqueta" descripcion="Así aparecerá en productos y búsquedas.">
<div class="max-w-md">
    <label for="nombre" class="etiqueta">Nombre <span class="text-red-600" aria-hidden="true">*</span></label>
    <input id="nombre" name="nombre" type="text" maxlength="100" required autofocus autocomplete="off"
           value="{{ old('nombre', $marca->nombre) }}" placeholder="Ej. Truper, Sherwin-Williams, 3M" class="campo"
           @error('nombre') aria-invalid="true" aria-describedby="nombre-error" @enderror>
    @error('nombre')<p id="nombre-error" class="campo-error">{{ $message }}</p>@enderror
    <p class="mt-1 text-sm text-tinta-suave">Qué proveedores la distribuyen se marca en cada proveedor.</p>
</div>
</x-seccion>
