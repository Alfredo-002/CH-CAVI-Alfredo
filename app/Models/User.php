<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    public const EMAIL_ADMIN_CENTRAL = 'adminusers@cavi.com';

    public const TIPO_ADMINISTRADOR = 'Administrador';

    public const TIPO_RECURSOS_HUMANOS = 'Recursos Humanos';

    public const TIPO_CONSULTA = 'Consulta';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'usuario',
        'email',
        'password',
        'trabajador_id',
        'gerencia_id',
        'tipo_usuario_id',
        'tipos_usuario_ch',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected $table = 'users';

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
            'tipos_usuario_ch' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class);
    }

    public function gerencia(): BelongsTo
    {
        return $this->belongsTo(Gerencia::class);
    }

    public function tipoUsuario(): BelongsTo
    {
        return $this->belongsTo(TipoUsuarioCh::class, 'tipo_usuario_id');
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(UserPermission::class);
    }

    public function canAccess(string $module, string $action): bool
    {
        return app(\App\Support\AccessControl::class)->allows($this, $module, $action);
    }

    public function isCentralAdmin(): bool
    {
        return $this->tipoUsuario?->nombre === self::TIPO_ADMINISTRADOR
            && $this->gerencia?->nombre === 'Admin'
            && mb_strtolower($this->email) === self::EMAIL_ADMIN_CENTRAL;
    }

    public function canManagePermissions(): bool
    {
        return $this->isCentralAdmin();
    }
}
