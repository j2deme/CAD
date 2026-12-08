<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CursoParticipante extends Model
{
    use HasFactory;

    /**
     * Tabla física histórica; se conserva para no alterar el esquema.
     */
    protected $table = 'cursos_participantes';

    protected $fillable = [
        'participante_id',
        'curso_id',
        'acreditado',
        'calificacion',
        'comentarios',
        'numero_registro'
    ];

    public function curso()
    {
        return $this->belongsTo(Curso::class, 'curso_id');
    }

    public function participante()
    {
        return $this->belongsTo(Participante::class, 'participante_id');
    }
}
