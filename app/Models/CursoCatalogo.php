<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CursoCatalogo extends Model
{
    public const SECCION_INSTRUCTORES = 'Instructores Internos Certificados';

    public const SECCION_CAPACITACION = 'Capacitación y Adiestramiento';

    public const SECCIONES = [
        self::SECCION_INSTRUCTORES,
        self::SECCION_CAPACITACION,
    ];

    public const TIPOS = [
        'Inicial',
        'Competencia Laboral',
        'Materia de Seguridad y Medioambiente',
        'Materia de Salud',
        'Habilidades Complementarias',
        'Psicología Laboral',
    ];

    protected $table = 'catalogo_cursos';

    protected $fillable = [
        'seccion',
        'tipo',
        'instructor',
        'tema',
    ];

    public function cursosRealizados(): HasMany
    {
        return $this->hasMany(Curso::class, 'curso_catalogo_id');
    }
}
