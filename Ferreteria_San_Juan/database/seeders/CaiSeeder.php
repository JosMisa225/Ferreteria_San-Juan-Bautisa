<?php

namespace Database\Seeders;

use App\Models\Cai;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * CAI de PRUEBA ficticio (no es una autorización real del SAR), para poder
 * facturar en el entorno local. Idempotente: no se duplica.
 */
class CaiSeeder extends Seeder
{
    public const CODIGO = 'PRUEBA-0000-0000-0000-0000-01';

    public function run(): void
    {
        try {
            Auth::setUser(User::where('email', config('ferreteria.admin.email'))->firstOrFail());
            self::crear();
        } finally {
            Auth::forgetGuards();
        }
    }

    /** Lo crea con el actor ya autenticado (también lo usa VentasSeeder). */
    public static function crear(): void
    {
        Cai::withTrashed()->firstOrCreate(['codigo' => self::CODIGO], [
            'establecimiento' => '000',
            'punto_emision' => '001',
            'tipo_documento' => Cai::TIPO_FACTURA,
            'rango_inicial' => 1,
            'rango_final' => 5000,
            'fecha_limite_emision' => '2027-12-31',
            'activo' => true,
        ]);
    }
}
