<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Models\User;

class Curso extends Model
{
    use HasFactory;

    public const TIPOS = ['Curso', 'Taller', 'Curso/Taller'];

    public const CLASES = ['Docente', 'Profesional'];

    protected $fillable = [
        'departamento_id',
        'solicitud_curso_id',
        'nombre',
        'fecha_inicio',
        'fecha_termino',
        'objetivo',
        'modalidad',
        'lugar',
        'horario',
        'duracion',
        'numero_registro',
        'periodo_id',
        'tipo',
        'es_tics',
        'es_tutorias',
        'clase',
        "limite_participantes",
        "estatus",
        "estado_calificacion"
    ];


    public function cursoParticipantes()
    {
        return $this->hasMany(CursoParticipante::class, 'curso_id');
    }
    public function cursoInstructores()
    {
        return $this->hasMany(CursoInstructor::class, 'curso_id');
    }
    public function participantes()
    {
        return $this->belongsToMany(Participante::class, 'curso_participante', 'curso_id', 'participante_id');
    }
    public function instructores()
    {
        return $this->belongsToMany(Instructor::class, 'curso_instructor', 'curso_id', 'instructor_id');
    }
    public function solicitudCurso()
    {
        return $this->belongsTo(SolicitudCurso::class, 'solicitud_curso_id')->withTrashed();
    }

    public function departamento()
    {
        return $this->belongsTo(Departamento::class);
    }
    public function periodo()
    {
        return $this->belongsTo(Periodo::class);
    }
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
