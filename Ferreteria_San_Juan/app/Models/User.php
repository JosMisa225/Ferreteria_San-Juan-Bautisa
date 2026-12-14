<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'empleado_id', 'rol_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * User no extiende ModelBase: es la tabla de autenticación.
     * Usuario → Empleado exactamente 1 (empleado_id unique: 1:1).
     */
    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }

    /** @var array<int, string> nombres ya buscados en esta petición */
    private static array $etiquetas = [];

    /**
     * Nombre legible de una cuenta para la auditoría: «Ana López (ana)».
     * Si el empleado ya no existe se muestra solo el usuario.
     */
    public static function etiqueta(?int $id): string
    {
        if ($id === null) {
            return '—';
        }

        return self::$etiquetas[$id] ??= (function () use ($id) {
            $usuario = self::with(['empleado' => fn ($q) => $q->withTrashed()->with(['persona' => fn ($p) => $p->withTrashed()])])->find($id);
            if ($usuario === null) {
                return 'usuario #'.$id;
            }
            $nombre = $usuario->empleado?->persona?->nombreCompleto();

            return $nombre ? $nombre.' ('.$usuario->name.')' : $usuario->name;
        })();
    }

    /** Usuario → Rol exactamente 1 (N:1). */
    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    public function esAdministrador(): bool
    {
        return $this->rol?->nombre === Rol::ADMINISTRADOR;
    }

    /** ¿Su rol puede usar esta ruta? Ejemplo: "ventas.anular" (ver config/permisos.php). */
    public function puedeUsar(string $ruta): bool
    {
        return $this->esAdministrador()
            || Str::is([...config('permisos.todos'), ...config('permisos.roles')[$this->rol?->nombre] ?? []], $ruta);
    }

    /**
     * El acceso sigue al empleado: si su empleado está en la papelera, la cuenta
     * no puede iniciar sesión ni usar la API. Tampoco una cuenta cuyo rol ya no
     * existe en config/permisos.php (las antiguas cuentas Repartidor).
     */
    public function tieneAcceso(): bool
    {
        return $this->rolVigente() && Empleado::whereKey($this->empleado_id)->exists();
    }

    /** ¿Su rol sigue entrando al sistema? */
    public function rolVigente(): bool
    {
        return $this->esAdministrador() || array_key_exists((string) $this->rol?->nombre, config('permisos.roles'));
    }
}
