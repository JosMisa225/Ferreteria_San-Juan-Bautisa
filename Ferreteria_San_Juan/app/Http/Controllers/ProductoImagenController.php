<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Entrega la foto de un producto (web y API). Las fotos están en el disco
 * local privado, así que solo las ve quien tiene sesión o token y permiso;
 * tampoco hace falta «php artisan storage:link».
 */
class ProductoImagenController extends Controller
{
    public function __invoke(int $producto): StreamedResponse
    {
        $ruta = Producto::withTrashed()->findOrFail($producto)->imagen;
        abort_unless($ruta && Storage::disk('local')->exists($ruta), 404);

        // La URL lleva ?v=… y cambia con cada foto nueva: se puede guardar en caché un día.
        return Storage::disk('local')->response($ruta, null, ['Cache-Control' => 'private, max-age=86400']);
    }
}
