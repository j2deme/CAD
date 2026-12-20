<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SolicitudCurso extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const ORIGEN_OTRO = 'Otro';

    public const ORIGENES = [
        'Evaluación Docente' => 'Evaluación docente',
        'Evaluación Departamental' => 'Evaluación Departamental',
        'Programas de estudio' => 'Programas de estudio (análisis en academias)',
        'Concentrado de capacitación' => 'Concentrado de capacitación',
        'Necesidades institucionales' => 'Necesidades institucionales',
        self::ORIGEN_OTRO => 'Otro',
    ];

    public const PRIORIDADES = [
        'Alta',
        'Media',
        'Baja',
    ];

    protected $table = 'solicitudes_curso';

    protected $fillable = [
        'user_id',
        'departamento_id',
        'nombre',
        'prioridad',
        'objetivo',
        'instructor_propuesto',
        'contacto_propuesto',
        'num_participantes',
        'origen',
        'origen_otro',
        'requerimientos'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function curso()
    {
        return $this->hasOne(Curso::class, 'solicitud_curso_id');
    }

    public function departamento()
    {
        return $this->belongsTo(Departamento::class, 'departamento_id');
    }
}
