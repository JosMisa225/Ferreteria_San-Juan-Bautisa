<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Escribe un monto en palabras, como se pide en las facturas:
 * 840.65 → "Ochocientos cuarenta lempiras con 65/100".
 */
class MontoEnLetras
{
    private const HASTA_29 = [
        '', 'un', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve',
        'diez', 'once', 'doce', 'trece', 'catorce', 'quince', 'dieciséis', 'diecisiete', 'dieciocho', 'diecinueve',
        'veinte', 'veintiún', 'veintidós', 'veintitrés', 'veinticuatro', 'veinticinco', 'veintiséis', 'veintisiete', 'veintiocho', 'veintinueve',
    ];

    private const DECENAS = [3 => 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa'];

    private const CENTENAS = [
        '', 'ciento', 'doscientos', 'trescientos', 'cuatrocientos', 'quinientos',
        'seiscientos', 'setecientos', 'ochocientos', 'novecientos',
    ];

    /** Recibe el monto con dos decimales, como lo guarda la base ("840.65"). */
    public static function lempiras(string $monto): string
    {
        [$entero, $centavos] = explode('.', number_format((float) $monto, 2, '.', ''));
        $entero = (int) $entero;

        $moneda = match (true) {
            $entero === 1 => 'lempira',
            $entero >= 1_000_000 && $entero % 1_000_000 === 0 => 'de lempiras', // un millón de lempiras
            default => 'lempiras',
        };

        return Str::ucfirst(self::entero($entero)." $moneda con $centavos/100");
    }

    private static function entero(int $n): string
    {
        if ($n === 0) {
            return 'cero';
        }

        $millones = intdiv($n, 1_000_000);
        $miles = intdiv($n % 1_000_000, 1000);

        return implode(' ', array_filter([
            match ($millones) {
                0 => '',
                1 => 'un millón',
                default => self::entero($millones).' millones',
            },
            match ($miles) {
                0 => '',
                1 => 'mil',
                default => self::hasta999($miles).' mil',
            },
            self::hasta999($n % 1000),
        ]));
    }

    private static function hasta999(int $n): string
    {
        if ($n === 100) {
            return 'cien';
        }

        $resto = $n % 100;
        $palabras = $resto < 30
            ? self::HASTA_29[$resto]
            : self::DECENAS[intdiv($resto, 10)].($resto % 10 ? ' y '.self::HASTA_29[$resto % 10] : '');

        return trim(self::CENTENAS[intdiv($n, 100)].' '.$palabras);
    }
}
