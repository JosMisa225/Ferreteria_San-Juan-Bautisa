<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\EstadoProducto;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * 20 productos de prueba fijos (datos reproducibles, solo entorno local).
 * Requiere CatalogosSeeder. Sin marca (genéricos): el catálogo de marcas está vacío.
 * La existencia queda en 0: solo cambia con movimientos de inventario.
 */
class ProductosSeeder extends Seeder
{
    /** código, nombre, categoría, unidad, medida, precio, existencia mínima */
    private const PRODUCTOS = [
        ['HE-0001', 'Taladro percutor', 'Herramientas eléctricas', 'Unidad', '1/2 pulg', 1850.00, 2],
        ['HE-0002', 'Pulidora angular', 'Herramientas eléctricas', 'Unidad', '4 1/2 pulg', 1450.00, 2],
        ['HE-0003', 'Sierra circular', 'Herramientas eléctricas', 'Unidad', '7 1/4 pulg', 2650.00, 1],
        ['HE-0004', 'Rotomartillo', 'Herramientas eléctricas', 'Unidad', 'SDS Plus', 3950.00, 1],
        ['FO-0001', 'Tubo PVC', 'Fontanería', 'Unidad', '1/2 pulg x 20 pies', 95.00, 20],
        ['FO-0002', 'Codo PVC 90°', 'Fontanería', 'Unidad', '1/2 pulg', 8.50, 50],
        ['FO-0003', 'Llave de paso', 'Fontanería', 'Unidad', '1/2 pulg', 145.00, 10],
        ['FO-0004', 'Pegamento para PVC', 'Fontanería', 'Unidad', '1/4 gal', 210.00, 6],
        ['CO-0001', 'Cemento gris', 'Construcción', 'Saco', '42.5 kg', 245.00, 30],
        ['CO-0002', 'Arena de río', 'Construcción', 'Metro cúbico', null, 650.00, 3],
        ['CO-0003', 'Varilla de hierro corrugada', 'Construcción', 'Unidad', '3/8 pulg x 30 pies', 135.00, 40],
        ['CO-0004', 'Bloque de concreto', 'Construcción', 'Unidad', '15 x 20 x 40 cm', 18.00, 200],
        ['PI-0001', 'Pintura de agua blanca', 'Pintura', 'Galón', null, 380.00, 8],
        ['PI-0002', 'Pintura de aceite negra', 'Pintura', 'Galón', null, 520.00, 5],
        ['PI-0003', 'Brocha', 'Pintura', 'Unidad', '3 pulg', 45.00, 15],
        ['PI-0004', 'Rodillo con bandeja', 'Pintura', 'Unidad', '9 pulg', 165.00, 8],
        ['EL-0001', 'Cable eléctrico THHN', 'Electricidad', 'Metro', 'Calibre 12', 18.50, 100],
        ['EL-0002', 'Tomacorriente doble', 'Electricidad', 'Unidad', '120 V', 55.00, 20],
        ['EL-0003', 'Interruptor sencillo', 'Electricidad', 'Unidad', '120 V', 42.00, 20],
        ['EL-0004', 'Bombillo LED', 'Electricidad', 'Unidad', '9 W', 38.00, 30],
    ];

    public function run(): void
    {
        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);

            DB::transaction(function () {
                $categorias = Categoria::pluck('id', 'nombre');
                $unidades = UnidadMedida::pluck('id', 'nombre');
                $activo = EstadoProducto::where('nombre', 'Activo')->firstOrFail()->id;

                foreach (self::PRODUCTOS as [$codigo, $nombre, $categoria, $unidad, $medida, $precio, $minimo]) {
                    // withTrashed: si el código está en la papelera, no se duplica.
                    Producto::withTrashed()->firstOrCreate(['codigo' => $codigo], [
                        'nombre' => $nombre,
                        'categoria_id' => $categorias[$categoria] ?? throw new \RuntimeException("Falta la categoría {$categoria}: ejecute CatalogosSeeder."),
                        'unidad_medida_id' => $unidades[$unidad] ?? throw new \RuntimeException("Falta la unidad {$unidad}: ejecute CatalogosSeeder."),
                        'estado_producto_id' => $activo,
                        'medida' => $medida,
                        'precio_venta' => $precio,
                        'existencia_minima' => $minimo,
                    ]);
                }
            });
        } finally {
            Auth::forgetGuards();
        }
    }
}
