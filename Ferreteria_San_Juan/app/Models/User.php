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
     * El acceso sigue al empleado: si su empleado está en la papelera,
     * la cuenta no puede iniciar sesión ni usar la API.
     */
    public function tieneAcceso(): bool
    {
        return Empleado::whereKey($this->empleado_id)->exists();
    }
}
