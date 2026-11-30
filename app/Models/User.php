<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    public function getConnectionName()
    {
        return config('database.default');
    }

    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;

    const ROLE_SUPER_ADMIN = 'super_admin';
    const ROLE_GERENTE = 'gerente_sucursal';
    const ROLE_BODEGUERO = 'bodeguero';
    const ROLE_VENDEDOR = 'vendedor';
    const ROLE_COMPRADOR = 'comprador';
    const ROLE_AUDITOR = 'auditor';
    const ROLE_DESPACHADOR = 'despachador';

    protected $attributes = [
        'activo' => true,
        'rol' => self::ROLE_VENDEDOR,
        'version_acceso' => 0,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'rol',
        'almacen_id',
        'activo',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
        'google_sub',
        'version_acceso',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
        'nombre_rol',
    ];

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
            'activo' => 'boolean',
            'version_acceso' => 'integer',
            'demo_acceso' => 'boolean',
        ];
    }

    public function sendPasswordResetNotification($token)
    {
        if (!$this->demo_acceso) {
            parent::sendPasswordResetNotification($token);
        }
    }

    public function almacen()
    {
        return $this->belongsTo(Almacenes::class, 'almacen_id');
    }

    public function isSuperAdmin(): bool
    {
        return $this->rol === self::ROLE_SUPER_ADMIN;
    }

    public function puedeOperarAlmacen(int $almacen): bool
    {
        return $this->isSuperAdmin() || $this->almacen_id === null || (int) $this->almacen_id === $almacen;
    }

    public function limiteAlmacen(): ?int
    {
        return $this->isSuperAdmin() || $this->almacen_id === null ? null : (int) $this->almacen_id;
    }

    public function hasRole(string|array $roles): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (is_array($roles)) {
            return in_array($this->rol, $roles);
        }

        return $this->rol === $roles;
    }

    public function getNombreRolAttribute(): string
    {
        return self::roles()[$this->rol] ?? ucfirst($this->rol);
    }

    public static function roles(): array
    {
        return [
            self::ROLE_SUPER_ADMIN => 'Super Administrador',
            self::ROLE_GERENTE => 'Gerente de Sucursal',
            self::ROLE_BODEGUERO => 'Encargado de Almacén',
            self::ROLE_VENDEDOR => 'Vendedor / Caja',
            self::ROLE_COMPRADOR => 'Adquisiciones / Compras',
            self::ROLE_AUDITOR => 'Contador / Auditor',
            self::ROLE_DESPACHADOR => 'Despachador / Logística',
        ];

    }
}
