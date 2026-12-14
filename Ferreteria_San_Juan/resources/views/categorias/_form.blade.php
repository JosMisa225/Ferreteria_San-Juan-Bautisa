@php($prefijoFijo ??= false)
<x-seccion titulo="Datos de la categoría" icono="carpeta" descripcion="Nombre y prefijo de los códigos de sus productos.">
<div class="grid max-w-2xl gap-4 sm:grid-cols-[1fr_12rem]">
    <div>
        <label for="nombre" class="etiqueta">Nombre <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="nombre" name="nombre" type="text" maxlength="100" required autofocus autocomplete="off"
               value="{{ old('nombre', $categoria->nombre) }}" placeholder="Ej. Fontanería, Pintura" class="campo"
               @error('nombre') aria-invalid="true" aria-describedby="nombre-error" @enderror>
        @error('nombre')<p id="nombre-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="prefijo" class="etiqueta">Prefijo del código @unless ($categoria->exists)<span class="font-normal text-tinta-suave">(opcional)</span>@endunless</label>
        <input id="prefijo" name="prefijo" type="text" maxlength="4" autocomplete="off" @readonly($prefijoFijo)
               value="{{ old('prefijo', $categoria->prefijo) }}" placeholder="Ej. FO" class="campo font-mono uppercase"
               aria-describedby="prefijo-ayuda" @error('prefijo') aria-invalid="true" @enderror>
        @error('prefijo')<p class="campo-error">{{ $message }}</p>@enderror
    </div>
    <p id="prefijo-ayuda" class="text-sm text-tinta-suave sm:col-span-2">
        @if ($prefijoFijo)
            El prefijo ya no cambia: hay productos con códigos {{ $categoria->prefijo }}-0001…
        @else
            Inicio del código de sus productos (FO-0001). Si lo deja vacío se toma del nombre.
        @endif
        Qué proveedores la surten se marca en cada proveedor.
    </p>
</div>
</x-seccion>
