<?php

namespace App\Http\Requests\Producto;

/**
 * Actualización completa (PUT): mismas reglas que al crear;
 * el código único ignora al propio producto.
 */
class UpdateProductoRequest extends StoreProductoRequest {}
