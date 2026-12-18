<?php

namespace App\Models;

use Database\Factories\TrabajadorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Trabajador extends Model
{
    /** @use HasFactory<TrabajadorFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'trabajadors';

    protected $fillable = [
        'nt',
        'nombre',
        'apellido_paterno',
        'apellido_materno',
        'sexo',
        'nss',
        'curp',
        'rfc',
        'fecha_nacimiento',

        'lugar_nacimiento',

        'tipo_sangre_id',
        'empresa_id',

        // Fotografía del trabajador.
        'foto_path',
    ];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
        ];
    }

    public function tipoSangre(): BelongsTo
    {
        return $this->belongsTo(TipoSangre::class);
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones uno a uno
    |--------------------------------------------------------------------------
    */

    public function informacionPersonal(): HasOne
    {
        return $this->hasOne(InformacionPersonal::class);
    }

    public function domicilio(): HasOne
    {
        return $this->hasOne(Domicilio::class);
    }

    public function usuarioCuenta(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones uno a muchos
    |--------------------------------------------------------------------------
    */

    public function contactosEmergencia(): HasMany
    {
        return $this->hasMany(ContactoEmergencia::class);
    }

    public function dependientesFamiliares(): HasMany
    {
        return $this->hasMany(DependienteFamiliar::class);
    }

    public function historialLaboral(): HasMany
    {
        return $this->hasMany(HistorialTrabajador::class);
    }

    public function contratos(): HasMany
    {
        return $this->hasMany(Contrato::class);
    }

    public function movimientosAfiliatorios(): HasMany
    {
        return $this->hasMany(MovimientoAfiliatorio::class);
    }

    public function vacaciones(): HasMany
    {
        return $this->hasMany(Vacacion::class);
    }

    public function periodosVacacionales(): HasMany
    {
        return $this->hasMany(VacacionPeriodo::class);
    }

    public function diasCuentaVacacionales(): HasMany
    {
        return $this->hasMany(VacacionDiaCuenta::class);
    }

    public function incapacidades(): HasMany
    {
        return $this->hasMany(Incapacidad::class);
    }

    public function disponibilidadLaboral(): string
    {
        if ($this->trashed()) {
            return 'No disponible';
        }

        $today = today()->toDateString();
        $historialVigente = $this->historialLaboral()
            ->whereDate('fecha_inicio', '<=', $today)
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->first();

        if ($historialVigente !== null) {
            $historialEnVigor = $historialVigente->activo
                && ($historialVigente->fecha_fin === null || $historialVigente->fecha_fin->gte(today()));

            if ($historialEnVigor) {
                return $this->incapacidades()->vigente()->exists()
                    ? 'Incapacitado'
                    : 'Disponible';
            }
        }

        return $this->historialLaboral()
            ->where('activo', true)
            ->whereDate('fecha_inicio', '>', $today)
            ->exists()
                ? 'Próximo inicio laboral'
                : 'No disponible';
    }

    public function tieneIncapacidadVigente(): bool
    {
        return $this->incapacidades()->vigente()->exists();
    }

    public function cursos(): HasMany
    {
        return $this->hasMany(Curso::class);
    }

    public function sanciones(): HasMany
    {
        return $this->hasMany(Sancion::class);
    }

    public function escolaridades(): HasMany
    {
        return $this->hasMany(Escolaridad::class);
    }

    public function evaluacionesClinicas(): HasMany
    {
        return $this->hasMany(Clinico::class);
    }

    public function evaluacionesPsicologicas(): HasMany
    {
        return $this->hasMany(Psicologia::class);
    }

    public function asignacionesEquipo(): HasMany
    {
        return $this->hasMany(EquipoAsignado::class);
    }

    public function asignacionesEpp(): HasMany
    {
        return $this->hasMany(EppAsignado::class);
    }

    public function datosEppTr(): HasOne
    {
        return $this->hasOne(DatosEppTr::class);
    }
}
