<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\EstadoProducto;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * 76 productos de prueba fijos (datos reproducibles, solo entorno local), en las
 * nueve categorías. Uno queda descontinuado (DESCONTINUADOS).
 * Requiere CatalogosSeeder. Crea las marcas que usan; los genéricos (arena, bloque) quedan sin marca.
 * La existencia queda en 0: solo cambia con movimientos de inventario.
 */
class ProductosSeeder extends Seeder
{
    /** código, nombre, categoría, unidad, medida, precio, existencia mínima, marca (null: genérico, como la arena) */
    private const PRODUCTOS = [
        ['HE-0001', 'Taladro percutor', 'Herramientas eléctricas', 'Unidad', '1/2 pulg', 1850.00, 2, 'Truper'],
        ['HE-0002', 'Pulidora angular', 'Herramientas eléctricas', 'Unidad', '4 1/2 pulg', 1450.00, 2, 'DeWalt'],
        ['HE-0003', 'Sierra circular', 'Herramientas eléctricas', 'Unidad', '7 1/4 pulg', 2650.00, 1, 'DeWalt'],
        ['HE-0004', 'Rotomartillo', 'Herramientas eléctricas', 'Unidad', 'SDS Plus', 3950.00, 1, 'DeWalt'],
        ['FO-0001', 'Tubo PVC', 'Fontanería', 'Unidad', '1/2 pulg x 20 pies', 95.00, 20, 'Amanco'],
        ['FO-0002', 'Codo PVC 90°', 'Fontanería', 'Unidad', '1/2 pulg', 8.50, 50, 'Amanco'],
        ['FO-0003', 'Llave de paso', 'Fontanería', 'Unidad', '1/2 pulg', 145.00, 10, 'Truper'],
        ['FO-0004', 'Pegamento para PVC', 'Fontanería', 'Unidad', '1/4 gal', 210.00, 6, 'Amanco'],
        ['CO-0001', 'Cemento gris', 'Construcción', 'Saco', '42.5 kg', 245.00, 30, 'Argos'],
        ['CO-0002', 'Arena de río', 'Construcción', 'Metro cúbico', null, 650.00, 3, null],
        ['CO-0003', 'Varilla de hierro corrugada', 'Construcción', 'Unidad', '3/8 pulg x 30 pies', 135.00, 40, null],
        ['CO-0004', 'Bloque de concreto', 'Construcción', 'Unidad', '15 x 20 x 40 cm', 18.00, 200, null],
        ['PI-0001', 'Pintura de agua blanca', 'Pintura', 'Galón', null, 380.00, 8, 'Sherwin-Williams'],
        ['PI-0002', 'Pintura de aceite negra', 'Pintura', 'Galón', null, 520.00, 5, 'Sherwin-Williams'],
        ['PI-0003', 'Brocha', 'Pintura', 'Unidad', '3 pulg', 45.00, 15, 'Truper'],
        ['PI-0004', 'Rodillo con bandeja', 'Pintura', 'Unidad', '9 pulg', 165.00, 8, null],
        ['EL-0001', 'Cable eléctrico THHN', 'Electricidad', 'Metro', 'Calibre 12', 18.50, 100, null],
        ['EL-0002', 'Tomacorriente doble', 'Electricidad', 'Unidad', '120 V', 55.00, 20, 'Eagle'],
        ['EL-0003', 'Interruptor sencillo', 'Electricidad', 'Unidad', '120 V', 42.00, 20, 'Eagle'],
        ['EL-0004', 'Bombillo LED', 'Electricidad', 'Unidad', '9 W', 38.00, 30, 'Sylvania'],
        // Ampliación del catálogo.
        ['HE-0005', 'Taladro inalámbrico', 'Herramientas eléctricas', 'Unidad', '20 V', 3450.00, 1, 'DeWalt'],
        ['HE-0006', 'Esmeril de banco', 'Herramientas eléctricas', 'Unidad', '6 pulg', 1890.00, 1, 'Truper'],
        ['HE-0007', 'Lijadora orbital', 'Herramientas eléctricas', 'Unidad', '1/4 de hoja', 1350.00, 1, 'Bosch'],
        ['HE-0008', 'Caladora', 'Herramientas eléctricas', 'Unidad', '500 W', 1580.00, 1, 'Bosch'],
        ['FO-0005', 'Tubo PVC', 'Fontanería', 'Unidad', '3/4 pulg x 20 pies', 115.00, 15, 'Amanco'],
        ['FO-0006', 'Tubo PVC para drenaje', 'Fontanería', 'Unidad', '4 pulg x 20 pies', 520.00, 6, 'Amanco'],
        ['FO-0007', 'Codo PVC 90°', 'Fontanería', 'Unidad', '3/4 pulg', 12.00, 40, 'Amanco'],
        ['FO-0008', 'Tee PVC', 'Fontanería', 'Unidad', '1/2 pulg', 10.00, 40, 'Amanco'],
        ['FO-0009', 'Llave de chorro', 'Fontanería', 'Unidad', '1/2 pulg', 135.00, 10, 'Truper'],
        ['FO-0010', 'Tanque para agua', 'Fontanería', 'Unidad', '1100 L', 3950.00, 1, 'Rotoplas'],
        ['FO-0011', 'Cinta teflón', 'Fontanería', 'Unidad', '1/2 pulg x 10 m', 15.00, 30, 'Truper'],
        ['CO-0005', 'Grava', 'Construcción', 'Metro cúbico', '1/2 pulg', 850.00, 3, null],
        ['CO-0006', 'Cal hidratada', 'Construcción', 'Saco', '25 kg', 160.00, 15, null],
        ['CO-0007', 'Varilla de hierro corrugada', 'Construcción', 'Unidad', '1/2 pulg x 30 pies', 245.00, 30, null],
        ['CO-0008', 'Lámina de zinc acanalada', 'Construcción', 'Unidad', 'Calibre 26 x 12 pies', 385.00, 20, null],
        ['CO-0009', 'Hierro liso', 'Construcción', 'Quintal', '1/4 pulg', 1450.00, 2, null],
        ['CO-0010', 'Cemento blanco', 'Construcción', 'Saco', '20 kg', 420.00, 5, 'Argos'],
        ['PI-0005', 'Pintura de agua color', 'Pintura', 'Galón', 'Azul cielo', 395.00, 6, 'Sherwin-Williams'],
        ['PI-0006', 'Sellador para paredes', 'Pintura', 'Galón', null, 350.00, 5, 'Sherwin-Williams'],
        ['PI-0007', 'Diluyente (thinner)', 'Pintura', 'Galón', null, 280.00, 5, null],
        ['PI-0008', 'Lija de agua', 'Pintura', 'Unidad', 'Grano 150', 12.00, 50, '3M'],
        ['EL-0005', 'Cable eléctrico THHN', 'Electricidad', 'Metro', 'Calibre 14', 14.00, 100, null],
        ['EL-0006', 'Caja eléctrica rectangular', 'Electricidad', 'Unidad', '2 x 4 pulg', 18.00, 30, 'Eagle'],
        ['EL-0007', 'Breaker', 'Electricidad', 'Unidad', '20 A', 185.00, 10, 'Square D'],
        ['EL-0008', 'Centro de carga', 'Electricidad', 'Unidad', '4 espacios', 650.00, 3, 'Square D'],
        ['EL-0009', 'Cinta aislante', 'Electricidad', 'Unidad', '3/4 pulg x 20 m', 35.00, 25, '3M'],
        ['EL-0010', 'Extensión eléctrica', 'Electricidad', 'Unidad', '6 m', 185.00, 8, 'Truper'],
        ['EL-0011', 'Bombillo LED', 'Electricidad', 'Unidad', '12 W', 48.00, 30, 'Sylvania'],
        ['EL-0012', 'Bombillo incandescente', 'Electricidad', 'Unidad', '60 W', 15.00, 0, 'Sylvania'],
        ['HM-0001', 'Martillo de uña', 'Herramientas manuales', 'Unidad', '16 oz', 165.00, 6, 'Truper'],
        ['HM-0002', 'Juego de destornilladores', 'Herramientas manuales', 'Unidad', '6 piezas', 285.00, 4, 'Stanley'],
        ['HM-0003', 'Llave ajustable', 'Herramientas manuales', 'Unidad', '10 pulg', 245.00, 4, 'Stanley'],
        ['HM-0004', 'Alicate universal', 'Herramientas manuales', 'Unidad', '8 pulg', 175.00, 6, 'Truper'],
        ['HM-0005', 'Cinta métrica', 'Herramientas manuales', 'Unidad', '5 m', 140.00, 8, 'Stanley'],
        ['HM-0006', 'Nivel de aluminio', 'Herramientas manuales', 'Unidad', '24 pulg', 210.00, 4, 'Truper'],
        ['HM-0007', 'Serrucho', 'Herramientas manuales', 'Unidad', '20 pulg', 230.00, 4, 'Truper'],
        ['HM-0008', 'Cuchara de albañil', 'Herramientas manuales', 'Unidad', '8 pulg', 95.00, 8, 'Truper'],
        ['TO-0001', 'Clavo corriente', 'Tornillería y fijación', 'Libra', '2 1/2 pulg', 22.00, 50, null],
        ['TO-0002', 'Clavo de acero para concreto', 'Tornillería y fijación', 'Libra', '2 pulg', 38.00, 20, null],
        ['TO-0003', 'Tornillo para tablayeso', 'Tornillería y fijación', 'Libra', '1 1/4 pulg', 65.00, 15, null],
        ['TO-0004', 'Tarugo plástico', 'Tornillería y fijación', 'Unidad', '1/4 pulg', 1.50, 200, null],
        ['TO-0005', 'Perno con tuerca', 'Tornillería y fijación', 'Unidad', '3/8 x 3 pulg', 12.00, 50, null],
        ['TO-0006', 'Alambre de amarre', 'Tornillería y fijación', 'Libra', 'Calibre 16', 28.00, 30, null],
        ['TO-0007', 'Bisagra', 'Tornillería y fijación', 'Unidad', '3 pulg', 35.00, 20, 'Truper'],
        ['TO-0008', 'Candado', 'Tornillería y fijación', 'Unidad', '40 mm', 185.00, 6, 'Yale'],
        ['JA-0001', 'Manguera', 'Jardinería', 'Unidad', '1/2 pulg x 50 pies', 420.00, 4, 'Truper'],
        ['JA-0002', 'Pala cuadrada', 'Jardinería', 'Unidad', 'Mango de madera', 260.00, 4, 'Truper'],
        ['JA-0003', 'Machete', 'Jardinería', 'Unidad', '22 pulg', 145.00, 8, 'Imacasa'],
        ['JA-0004', 'Azadón', 'Jardinería', 'Unidad', '2 1/2 lb', 210.00, 4, 'Truper'],
        ['JA-0005', 'Rastrillo', 'Jardinería', 'Unidad', '14 dientes', 175.00, 4, 'Truper'],
        ['JA-0006', 'Carretilla', 'Jardinería', 'Unidad', '5 pies cúbicos', 1650.00, 2, 'Truper'],
        ['SE-0001', 'Guantes de cuero', 'Seguridad industrial', 'Unidad', 'Talla única', 85.00, 12, 'Truper'],
        ['SE-0002', 'Lentes de seguridad', 'Seguridad industrial', 'Unidad', 'Transparentes', 75.00, 10, '3M'],
        ['SE-0003', 'Casco de seguridad', 'Seguridad industrial', 'Unidad', 'Ajustable', 180.00, 6, 'Truper'],
        ['SE-0004', 'Mascarilla N95', 'Seguridad industrial', 'Unidad', null, 45.00, 20, '3M'],
        ['SE-0005', 'Botas de hule', 'Seguridad industrial', 'Unidad', 'Talla 42', 320.00, 4, null],
    ];

    /** Ya no se surten: quedan para consulta y para el filtro de estado. */
    private const DESCONTINUADOS = ['EL-0012'];

    public function run(): void
    {
        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);

            DB::transaction(function () {
                $categorias = Categoria::pluck('id', 'nombre');
                $unidades = UnidadMedida::pluck('id', 'nombre');
                $activo = EstadoProducto::where('nombre', 'Activo')->firstOrFail()->id;
                $descontinuado = EstadoProducto::where('nombre', 'Descontinuado')->firstOrFail()->id;

                foreach (self::PRODUCTOS as [$codigo, $nombre, $categoria, $unidad, $medida, $precio, $minimo, $marca]) {
                    // withTrashed: si el código está en la papelera, no se duplica.
                    Producto::withTrashed()->firstOrCreate(['codigo' => $codigo], [
                        'nombre' => $nombre,
                        'categoria_id' => $categorias[$categoria] ?? throw new \RuntimeException("Falta la categoría {$categoria}: ejecute CatalogosSeeder."),
                        'unidad_medida_id' => $unidades[$unidad] ?? throw new \RuntimeException("Falta la unidad {$unidad}: ejecute CatalogosSeeder."),
                        'estado_producto_id' => in_array($codigo, self::DESCONTINUADOS, true) ? $descontinuado : $activo,
                        'marca_id' => $marca ? Marca::firstOrCreate(['nombre' => $marca])->id : null,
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
