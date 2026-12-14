<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Catálogo: categorías de productos (Herramientas, Fontanería...).
 * Categoria 1 → Producto 0..N
 * Categoria N:M Proveedor (categoria_proveedor): quién la surte.
 *
 * El prefijo arma el código sugerido de sus productos (HE-0001, HE-0002…).
 */
class Categoria extends ModelBase
{
    protected $table = 'categorias';

    protected $fillable = ['nombre', 'prefijo'];

    /** Letras (y números, espacios y signos comunes); al menos una letra. */
    public const REGEX = "/^(?=.*\\p{L})[\\p{L}\\p{N} .,&'()\\/-]+$/u";

    /** Dígitos del número en el código de producto: HE-0001. */
    public const DIGITOS_CODIGO = 4;

    protected static function booted(): void
    {
        parent::booted();

        // Sin prefijo escrito, se toma de las 2 primeras letras del nombre
        // (sin tildes): «Fontanería» → FO. Si ya existe, se prueba con otras letras.
        static::creating(function (Categoria $categoria) {
            $categoria->prefijo = $categoria->prefijo
                ? strtoupper($categoria->prefijo)
                : static::prefijoLibre($categoria->nombre);
        });
    }

    public static function prefijoLibre(string $nombre): string
    {
        $letras = strtoupper(preg_replace('/[^A-Za-z]/', '', Str::ascii($nombre))) ?: 'CA';
        $usados = static::withTrashed()->pluck('prefijo')->all();

        foreach (range(1, max(1, strlen($letras) - 1)) as $i) {
            $opcion = $letras[0].($letras[$i] ?? 'X');
            if (! in_array($opcion, $usados, true)) {
                return $opcion;
            }
        }
        for ($n = 2; ; $n++) {
            if (! in_array($letras[0].$n, $usados, true)) {
                return $letras[0].$n;
            }
        }
    }

    /**
     * Siguiente código libre de la categoría: el mayor número usado con su
     * prefijo + 1 (también cuenta la papelera), con 4 dígitos: HE-0005.
     */
    public function siguienteCodigo(): string
    {
        $mayor = Producto::withTrashed()->where('codigo', 'like', $this->prefijo.'-%')->pluck('codigo')
            ->map(fn ($codigo) => preg_match('/^'.preg_quote($this->prefijo, '/').'-(\d+)$/', $codigo, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;

        return $this->prefijo.'-'.str_pad((string) ($mayor + 1), self::DIGITOS_CODIGO, '0', STR_PAD_LEFT);
    }

    /** ¿El código tiene la forma de esta categoría (HE-0001)? */
    public function esCodigoPropio(?string $codigo): bool
    {
        return is_string($codigo) && preg_match('/^'.preg_quote($this->prefijo, '/').'-\d+$/', $codigo) === 1;
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'categoria_id');
    }

    public function proveedores(): BelongsToMany
    {
        return $this->belongsToMany(Proveedor::class, 'categoria_proveedor', 'categoria_id', 'proveedor_id')->withTimestamps();
    }
}
